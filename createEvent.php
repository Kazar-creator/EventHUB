<?php
require_once 'DbConnector.php';
session_start();

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$role = $_SESSION['role'];
if ($role !== 'admin' && $role !== 'superadmin') { header('Location: index.php'); exit; }

if (!isset($_SESSION['signature'])) {
    $_SESSION['signature'] = bin2hex(random_bytes(16));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['token']) || $_POST['token'] !== $_SESSION['signature']) {
        header('Location: error.php'); exit;
    }

    $title       = trim($_POST['title']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $location    = trim($_POST['location']    ?? '');
    $eventDate   = trim($_POST['event_date']  ?? '');
    $maxSeats    = (int)($_POST['max_seats']  ?? 0);

    if ($title     === '') $errors[] = 'Il titolo è obbligatorio.';
    if ($eventDate === '') $errors[] = 'La data è obbligatoria.';

    if (empty($errors)) {
        date_default_timezone_set('Europe/Rome');
        $createdBy = $_SESSION['user_id'];
        $now       = date('Y-m-d H:i:s');

        $db   = new DbConnector('localhost', 'root', 'root', 'event_manager');
        $stmt = $db->prepare("INSERT INTO events (title, description, location, event_date, max_seats, created_by, created_at)
                              VALUES (:title, :desc, :loc, :date, :seats, :by, :now)");
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':desc',  $description);
        $stmt->bindParam(':loc',   $location);
        $stmt->bindParam(':date',  $eventDate);
        $stmt->bindParam(':seats', $maxSeats, PDO::PARAM_INT);
        $stmt->bindParam(':by',    $createdBy, PDO::PARAM_INT);
        $stmt->bindParam(':now',   $now);
        $stmt->execute();

        header('Location: index.php'); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nuovo Evento - EventHub</title>
    <link rel="stylesheet" href="stylemain.css">
</head>
<body>
<header class="topbar">
    <span class="brand">🎟️ EventHub</span>
    <nav class="topbar-right">
        <a class="btn-nav" href="index.php">← Torna alla bacheca</a>
        <a class="btn-logout" href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">
    <h2 class="page-title">Crea nuovo evento</h2>

    <?php foreach ($errors as $e): ?>
        <p class="alert-error"><?php echo htmlspecialchars($e); ?></p>
    <?php endforeach; ?>

    <div class="form-card">
        <form method="post" action="createEvent.php">
            <input type="hidden" name="token" value="<?php echo $_SESSION['signature']; ?>">

            <div class="field">
                <label>Titolo *</label>
                <input class="input" type="text" name="title" maxlength="150" required value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
            </div>
            <div class="field">
                <label>Descrizione</label>
                <textarea class="input textarea" name="description" rows="4"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>
            <div class="field">
                <label>Luogo</label>
                <input class="input" type="text" name="location" maxlength="200" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>">
            </div>
            <div class="field">
                <label>Data e ora *</label>
                <input class="input" type="datetime-local" name="event_date" required value="<?php echo htmlspecialchars($_POST['event_date'] ?? ''); ?>">
            </div>
            <div class="field">
                <label>Posti massimi (0 = illimitati)</label>
                <input class="input" type="number" name="max_seats" min="0" value="<?php echo (int)($_POST['max_seats'] ?? 0); ?>">
            </div>

            <button class="btn-primary" type="submit">Crea evento</button>
        </form>
    </div>
</main>
</body>
</html>
