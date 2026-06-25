<?php
require_once 'DbConnector.php';
session_start();

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$role = $_SESSION['role'];
if ($role !== 'admin' && $role !== 'superadmin') { header('Location: index.php'); exit; }

// Recupera event_id e token da GET (primo caricamento) o POST (salvataggio)
$eventId = (int)(($_POST['event_id'] ?? $_GET['id']      ?? 0));
$token   =       ($_POST['token']    ?? $_GET['token']   ?? '');

if ($token !== $_SESSION['signature'] || $eventId === 0) {
    header('Location: index.php'); exit;
}

$db     = new DbConnector('localhost', 'root', 'root', 'event_manager');
$errors = [];

// ── Salvataggio ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'])) {
    $title       = trim($_POST['title']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $location    = trim($_POST['location']    ?? '');
    $eventDate   = trim($_POST['event_date']  ?? '');
    $maxSeats    = (int)($_POST['max_seats']  ?? 0);

    if ($title     === '') $errors[] = 'Il titolo è obbligatorio.';
    if ($eventDate === '') $errors[] = 'La data è obbligatoria.';

    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE events SET title=:title, description=:desc, location=:loc,
                               event_date=:date, max_seats=:seats WHERE id=:id");
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':desc',  $description);
        $stmt->bindParam(':loc',   $location);
        $stmt->bindParam(':date',  $eventDate);
        $stmt->bindParam(':seats', $maxSeats, PDO::PARAM_INT);
        $stmt->bindParam(':id',    $eventId,  PDO::PARAM_INT);
        $stmt->execute();
        header('Location: index.php'); exit;
    }
}

// ── Carica dati evento ───────────────────────────────────────
$stmt = $db->prepare("SELECT * FROM events WHERE id = :id AND deleted = 0");
$stmt->bindParam(':id', $eventId, PDO::PARAM_INT);
$stmt->execute();
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) { header('Location: index.php'); exit; }

// Formato per datetime-local
$eventDateFormatted = date('Y-m-d\TH:i', strtotime($event['event_date']));
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modifica Evento - EventHub</title>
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
    <h2 class="page-title">Modifica evento</h2>

    <?php foreach ($errors as $e): ?>
        <p class="alert-error"><?php echo htmlspecialchars($e); ?></p>
    <?php endforeach; ?>

    <div class="form-card">
        <form method="post" action="editEvent.php">
            <input type="hidden" name="token"    value="<?php echo $_SESSION['signature']; ?>">
            <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">

            <div class="field">
                <label>Titolo *</label>
                <input class="input" type="text" name="title" maxlength="150" required
                       value="<?php echo htmlspecialchars($_POST['title'] ?? $event['title']); ?>">
            </div>
            <div class="field">
                <label>Descrizione</label>
                <textarea class="input textarea" name="description" rows="4"><?php
                    echo htmlspecialchars($_POST['description'] ?? $event['description']);
                ?></textarea>
            </div>
            <div class="field">
                <label>Luogo</label>
                <input class="input" type="text" name="location" maxlength="200"
                       value="<?php echo htmlspecialchars($_POST['location'] ?? $event['location']); ?>">
            </div>
            <div class="field">
                <label>Data e ora *</label>
                <input class="input" type="datetime-local" name="event_date" required
                       value="<?php echo htmlspecialchars($_POST['event_date'] ?? $eventDateFormatted); ?>">
            </div>
            <div class="field">
                <label>Posti massimi (0 = illimitati)</label>
                <input class="input" type="number" name="max_seats" min="0"
                       value="<?php echo (int)($_POST['max_seats'] ?? $event['max_seats']); ?>">
            </div>

            <button class="btn-primary" type="submit">Salva modifiche</button>
        </form>
    </div>
</main>
</body>
</html>
