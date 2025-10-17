<?php
session_start();
require '../conn.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: userDashboard.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['placeOrder'])) {
    $productId = (int)$_POST['product_id'];
    $quantity  = trim($_POST['quantity']);
    $cn = trim($_POST['cn']);
    $address   = trim($_POST['address']);

    // Fetch product info
    $stmt = $conn->prepare("SELECT name, price, stocks FROM admin_products WHERE id=?");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();

    if (!$product) {
        die("<script>alert('Product not found!');window.location='userDashboard.php';</script>");
    }

    if ($quantity > $product['stocks']) {
        die("<script>alert('Not enough stock available!');window.location='userDashboard.php';</script>");
    }

    $newStock = $product['stocks'] - $quantity;
    $conn->query("UPDATE admin_products SET stocks=$newStock WHERE id=$productId");

    $total = $product['price'] * $quantity;
    $stmt = $conn->prepare("INSERT INTO user_order (user_id, product_id, Quantity, contact_number, address, price) VALUES (?,?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiisd", $userId, $productId, $quantity, $cn, $address, $total);
    $stmt->execute();

    // Add notification
    $notif = $conn->prepare("INSERT INTO user_notifications (user_id, message) VALUES (?, ?)");
    $message = "✅ Your order for {$product['name']} (x{$quantity}) has been placed successfully!";
    $notif->bind_param("is", $userId, $message);
    $notif->execute();

    header("Location: ./userDashboard.php");
}
?>
