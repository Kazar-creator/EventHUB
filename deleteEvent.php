<?php
require_once 'DbConnector.php';
session_start();

if (!isset($_SESSION['user_id']))            { header('Location: login.php'); exit; }
if ($_SESSION['role'] !== 'superadmin')      { header('Location: index.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST')   { header('Location: index.php'); exit; }

if (!isset($_POST['token']) || $_POST['token'] !== $_SESSION['signature']) {
    header('Location: index.php'); exit;
}

$eventId = (int)($_POST['event_id'] ?? 0);
if ($eventId === 0) { header('Location: index.php'); exit; }

// Soft-delete (mantiene i dati storici)
$db   = new DbConnector('localhost', 'root', 'root', 'event_manager');
$stmt = $db->prepare("UPDATE events SET deleted = 1 WHERE id = :id");
$stmt->bindParam(':id', $eventId, PDO::PARAM_INT);
$stmt->execute();

header('Location: index.php');
exit;
