<?php
session_start();
require '../conn.php';      // adjust path if needed

/* --- Redirect if not logged in --- */
if (!isset($_SESSION['user_id'])) {
    header('Location: userDashboard.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

/* --- Fetch Cart Items --- */
$stmt = $conn->prepare("
    SELECT c.id AS cart_id,
           p.name,
           p.price,
           p.picture,
           c.quantity
    FROM user_cart c
    JOIN admin_products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
$grandTotal = 0;
while ($row = $result->fetch_assoc()) {
    $row['sub_total'] = (float)$row['price'] * (int)$row['quantity'];
    $grandTotal += $row['sub_total'];
    $items[] = $row;
}
$stmt->close();

/* --- Place Order on POST --- */
$orderNumber = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $items) {
    $conn->begin_transaction();
    try {
        // insert into orders table
        $stmt = $conn->prepare("INSERT INTO user_order (user_id,total_amount,order_date) VALUES (?,?,NOW())");
        $stmt->bind_param('id', $userId, $grandTotal);
        $stmt->execute();
        $orderId = $stmt->insert_id;
        $stmt->close();

        // insert order_items
        $stmt = $conn->prepare("INSERT INTO user_order (order_id,product_id,quantity,price) VALUES (?,?,?,?)");
        foreach ($items as $it) {
            $stmt->bind_param('iiid', $orderId, $it['cart_id'], $it['quantity'], $it['price']);
            $stmt->execute();
        }
        $stmt->close();

        // clear user cart
        $del = $conn->prepare("DELETE FROM user_cart WHERE user_id=?");
        $del->bind_param('i', $userId);
        $del->execute();
        $del->close();

        $conn->commit();
        $orderNumber = $orderId;
    } catch (Exception $e) {
        $conn->rollback();
        $errorMsg = "Checkout failed: ".$e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout - Online Shopping Tech Center</title>
<link rel="icon" href="../logo.png">
<link rel="stylesheet" href="./user.css">
<style>
/* ==== Checkout styling ==== */
.checkout-confirm {
    max-width: 600px;
    margin: 6rem auto 4rem;
    padding: 2.5rem 2rem;
    background: #fff;
    border-radius: 1rem;
    box-shadow: 0 4px 15px rgba(0,0,0,0.12);
    text-align: center;
}
.checkout-confirm h2 {
    font-size: 1.9rem;
    margin-bottom: 1rem;
    color: #333;
    font-weight: 700;
}
.checkout-confirm p {font-size:1.1rem;margin:.5rem 0 1rem;color:#555;}
.checkout-confirm strong {color:#e74c3c;}
.checkout-confirm .btn {
    display:inline-block;margin-top:1.5rem;
    padding:0.75rem 1.8rem;background:#3498db;color:#fff;
    font-size:1rem;border-radius:0.5rem;text-decoration:none;
    transition:background 0.3s ease;
}
.checkout-confirm .btn:hover {background:#2176b5;}
</style>
</head>
<body>

<!-- ===== NAVBAR (same as user dashboard) ===== -->
<nav class="navbar">
  <div class="nav-container">
    <div class="logo">
      <img src="../logo.png" alt="Logo" class="logo-img">
      <a href="userDashboard.php" class="brand">Online Shopping Tech Center</a>
    </div>
    <button class="hamburger" id="hamburger">☰</button>
    <ul class="links" id="navLinks">
      <li><a href="userDashboard.php">Home</a></li>
      <li><a href="userCart.php">Cart</a></li>
      <li><a href="userOrder.php">Orders</a></li>
      <li><a href="sales.php">Sales</a></li>
      <li><a href="userNotif.php">Notifications</a></li>
      <li><a href="userAccount.php">Account</a></li>
      <li>
        <form method="post" action="logoutForm.php" style="display:inline;">
          <button type="submit">Logout</button>
        </form>
      </li>
    </ul>
  </div>
</nav>

<?php if ($orderNumber): ?>
    <!-- Success message -->
    <div class="checkout-confirm">
        <h2>Thank you for your purchase!</h2>
        <p>Your order number is <strong>#<?= htmlspecialchars($orderNumber) ?></strong>.</p>
        <p>Total paid: <strong>₱<?= number_format($grandTotal,2) ?></strong></p>
        <a href="userOrder.php" class="btn">View My Orders</a>
    </div>
<?php else: ?>
    <!-- Show cart items to confirm -->
    <div class="checkout-confirm">
        <h2>Checkout Summary</h2>
        <?php if (empty($items)): ?>
            <p>Your cart is empty.</p>
            <a href="userDashboard.php" class="btn">Continue Shopping</a>
        <?php else: ?>
            <?php foreach ($items as $it): ?>
                <div style="margin:1rem 0;border-bottom:1px solid #eee;padding-bottom:0.5rem;">
                    <img src="../images/<?= htmlspecialchars($it['picture']) ?>" alt=""
                         style="width:80px;height:80px;object-fit:cover;border-radius:8px;">
                    <div><?= htmlspecialchars($it['name']) ?> × <?= (int)$it['quantity'] ?>
                         – ₱<?= number_format($it['sub_total'],2) ?></div>
                </div>
            <?php endforeach; ?>
            <p><strong>Grand Total: ₱<?= number_format($grandTotal,2) ?></strong></p>
            <form method="post">
                <button class="btn" type="submit">Confirm & Place Order</button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
const hamburger = document.getElementById('hamburger');
const navLinks = document.getElementById('navLinks');
hamburger.addEventListener('click', ()=>navLinks.classList.toggle('open'));
</script>

</body>
</html>
