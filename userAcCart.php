<?php
session_start();
require '../conn.php';
if (!isset($_SESSION['user_id'])) exit;

$uid = (int)$_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);

if ($action === 'update') {
    $qty = max(1, (int)$_POST['quantity']);
    $stmt = $conn->prepare("UPDATE user_cart SET quantity=? WHERE id=? AND user_id=?");
    $stmt->bind_param("iii", $qty, $id, $uid);
    $stmt->execute();
}
if ($action === 'remove') {
    $stmt = $conn->prepare("DELETE FROM user_cart WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();
}

header("Location: ./userDashboard.php");