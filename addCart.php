<?php
session_start();
require '../conn.php'; // Adjust path if needed

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ./userDashboard.php");
    exit;
}

$userId     = (int)$_SESSION['user_id'];
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
$quantity   = isset($_GET['quantity']) ? (int)$_GET['quantity'] : 1;

// Validate inputs
if ($product_id <= 0 || $quantity <= 0) {
    header("Location: ./userDashboard.php?error=invalid");
    exit;
}

// Check if product exists and has stock
$stmt = $conn->prepare("SELECT name, price, stocks FROM admin_products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    header("Location: ./userDashboard.php?error=notfound");
    exit;
}

if ($product['stocks'] < $quantity) {
    die("<script>alert('This Item is out of stock');window.location='userDashboard.php';</script>");
}

// Check if product is already in user's cart
$stmt = $conn->prepare("SELECT id, quantity FROM user_cart WHERE user_id = ? AND product_id = ?");
$stmt->bind_param("ii", $userId, $product_id);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
die("<script>alert('Add to Cart Sucessfully!');window.location='userDashboard.php';</script>");

if ($existing) {
    // Update quantity
    $newQty = $existing['quantity'] + $quantity;
    $stmt = $conn->prepare("UPDATE user_cart SET quantity = ? WHERE id = ?");
    $stmt->bind_param("ii", $newQty, $existing['id']);
    $stmt->execute();
} else {
    // Insert new cart entry
    $stmt = $conn->prepare("
        INSERT INTO user_cart (user_id, product_id, quantity, added_at)
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->bind_param("iii", $userId, $product_id, $quantity);
    $stmt->execute();
}

// Optional: Redirect back with a success message
header("Location: ./userDasboard.php?added=success");
exit;
?>
