<?php
require_once 'DbConnector.php';
session_start();

if (!isset($_SESSION['user_id']))          { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

if (!isset($_POST['token']) || $_POST['token'] !== $_SESSION['signature']) {
    header('Location: index.php'); exit;
}

$userId  = (int)$_SESSION['user_id'];
$eventId = (int)($_POST['event_id'] ?? 0);

if ($eventId === 0) { header('Location: index.php'); exit; }

$db = new DbConnector('localhost', 'root', 'root', 'event_manager');

// Controlla che l'evento esista e non sia passato
$evStmt = $db->prepare("SELECT max_seats FROM events WHERE id = :id AND deleted = 0 AND event_date > NOW()");
$evStmt->bindParam(':id', $eventId, PDO::PARAM_INT);
$evStmt->execute();
$event = $evStmt->fetch(PDO::FETCH_ASSOC);

if (!$event) { header('Location: index.php'); exit; }

// Controlla posti disponibili
if ($event['max_seats'] > 0) {
    $cntStmt = $db->prepare("SELECT COUNT(*) AS cnt FROM registrations WHERE event_id = :eid");
    $cntStmt->bindParam(':eid', $eventId, PDO::PARAM_INT);
    $cntStmt->execute();
    $cnt = (int)$cntStmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    if ($cnt >= $event['max_seats']) { header('Location: index.php'); exit; }
}

// Inserisci iscrizione (IGNORE se già iscritto)
$insStmt = $db->prepare("INSERT IGNORE INTO registrations (user_id, event_id) VALUES (:uid, :eid)");
$insStmt->bindParam(':uid', $userId,  PDO::PARAM_INT);
$insStmt->bindParam(':eid', $eventId, PDO::PARAM_INT);
$insStmt->execute();

header('Location: index.php');
exit;
