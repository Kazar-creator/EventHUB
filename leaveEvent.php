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

$db   = new DbConnector('localhost', 'root', 'root', 'event_manager');
$stmt = $db->prepare("DELETE FROM registrations WHERE user_id = :uid AND event_id = :eid");
$stmt->bindParam(':uid', $userId,  PDO::PARAM_INT);
$stmt->bindParam(':eid', $eventId, PDO::PARAM_INT);
$stmt->execute();

header('Location: index.php');
exit;
