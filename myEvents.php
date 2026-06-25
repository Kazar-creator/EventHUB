<?php
require_once 'DbConnector.php';
session_start();

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

date_default_timezone_set('Europe/Rome');

$userId      = (int)$_SESSION['user_id'];
$currentRole = $_SESSION['role'];
$username    = $_SESSION['username'];

$db   = new DbConnector('localhost', 'root', 'root', 'event_manager');
$stmt = $db->prepare("
    SELECT e.*, u.username AS creator,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id) AS registered_count
    FROM events e
    JOIN registrations reg ON reg.event_id = e.id
    JOIN users u ON e.created_by = u.id
    WHERE reg.user_id = :uid AND e.deleted = 0
    ORDER BY e.event_date ASC
");
$stmt->bindParam(':uid', $userId, PDO::PARAM_INT);
$stmt->execute();
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>I miei eventi – EventHub</title>
    <link rel="stylesheet" href="stylemain.css">
</head>
<body>
<header class="topbar">
    <span class="brand">🎟️ EventHub</span>
    <nav class="topbar-right">
        <span class="role-badge"><?php echo htmlspecialchars($currentRole); ?></span>
        <span class="username-badge"><?php echo htmlspecialchars($username); ?></span>
        <a class="btn-nav" href="index.php">Tutti gli eventi</a>
        <a class="btn-logout" href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">
    <h2 class="page-title">🎫 I miei eventi</h2>

    <?php if (empty($events)): ?>
        <p class="empty">Non sei ancora iscritto a nessun evento. <a href="index.php">Sfoglia gli eventi</a>.</p>
    <?php endif; ?>

    <div class="events-grid">
    <?php foreach ($events as $ev):
        $isPast = strtotime($ev['event_date']) < time();
    ?>
        <div class="event-card <?php echo $isPast ? 'past' : ''; ?>">
            <div class="event-header">
                <h3 class="event-title"><?php echo htmlspecialchars($ev['title']); ?></h3>
                <?php if ($isPast): ?>
                    <span class="badge badge-past">Concluso</span>
                <?php else: ?>
                    <span class="badge badge-joined">Iscritto ✓</span>
                <?php endif; ?>
            </div>

            <?php if ($ev['description']): ?>
                <p class="event-desc"><?php echo nl2br(htmlspecialchars($ev['description'])); ?></p>
            <?php endif; ?>

            <ul class="event-meta">
                <li>📍 <?php echo htmlspecialchars($ev['location'] ?: '–'); ?></li>
                <li>🗓️ <?php echo date('d/m/Y H:i', strtotime($ev['event_date'])); ?></li>
                <li>👥 <?php echo $ev['registered_count']; ?>
                    <?php echo $ev['max_seats'] > 0 ? '/ ' . $ev['max_seats'] . ' posti' : 'iscritti'; ?>
                </li>
            </ul>

            <?php if (!$isPast): ?>
            <div class="event-actions">
                <form method="post" action="leaveEvent.php" onsubmit="return confirm('Disiscriverti da questo evento?')">
                    <input type="hidden" name="token"    value="<?php echo $_SESSION['signature']; ?>">
                    <input type="hidden" name="event_id" value="<?php echo $ev['id']; ?>">
                    <button class="btn-leave" type="submit">Disiscrivi</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    </div>
</main>
</body>
</html>
