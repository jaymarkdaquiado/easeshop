<?php
session_start();
require '../conn.php';

$loggedIn = isset($_SESSION['user_id']);
if (!$loggedIn) {
    header("Location: userDashboard.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];

/* --- Fetch cart items --- 
   Make sure your table name matches your DB (cart or user_cart). */
$sql = "
    SELECT c.id AS cart_id,
           c.quantity,
           p.name,
           p.price,
           p.picture
    FROM user_cart c                 -- ← change to user_cart if that’s your table
    JOIN admin_products p ON c.product_id = p.id
    WHERE c.user_id = ?
";
if (!$stmt = $conn->prepare($sql)) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("i", $userId);
$stmt->execute();
$items = $stmt->get_result();


?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ease Shop PH</title>
<link rel="icon" href="../logo.png">
  <link href='https://cdn.boxicons.com/fonts/basic/boxicons.min.css' rel='stylesheet'>
  <style>
* {box-sizing: border-box;font-family: Arial, sans-serif;scrollbar-width: none;}
body{margin:0;background:#f8f8f8;}
.navbar{display:flex;justify-content:space-between;align-items:center;padding:20px 30px;background:crimson;color:#fff;position:fixed;width:100%;top:0;z-index:100;}
.logo h1{margin:0;font-size:24px;}
.navlinks{display:flex;align-items:center;gap:15px;}
.navlinks a{color:#fff;text-decoration:none;margin:0 8px;font-weight:bold;}
.navlinks i{font-size: 20px}
.navlinks a:hover{transform:translateY(-2px);transition:0.3;box-shadow:0 6px 15px rgba(86, 36, 36, 0.2)}
#logoutBtn{background:black;color:white;border:1px solid black;padding:7px 13px;border-radius:3px;cursor:pointer;}
#logoutBtn:hover{opacity:.85;}
.hamburger{display:none;font-size:1.8rem;background:none;border:none;color:white;cursor:pointer;}
/* Responsive Nav */
@media (max-width:768px){
  .hamburger {display:block;}
  .links{position:absolute;top:50px;right:0;background: #1d4ed8;flex-direction:column;width:150px;max-height:0;overflow:hidden;transition:max-height 0.3s ease;}
  .links.open{max-height:400px;}
  .links li{ padding: 2px;}
  .links li:hover{text-decoration: underline;}
}
    .cart-container{max-width:1000px;margin:2rem auto;padding:1rem;background:var(--card-bg,#fff);border-radius:12px;box-shadow:0 4px 10px rgba(0,0,0,.1);}
    .message{text-align: center; color: red; font-size: 2.2rem;}
    #cart{margin-top: 100px;}
    .cart-item{display:flex;align-items:center;justify-content:space-between;
        padding:1rem;border-bottom:1px solid #ccc;}
    .cart-item img{width:80px;height:80px;object-fit:cover;border-radius:8px;}
    .cart-details{flex:1;margin-left:1rem;}
    .qty-input{width:60px;text-align:center;}
    .total-row{text-align:right;font-size:1.2rem;margin-top:1rem;}
    .cart-actions button{margin-left:.5rem;}
    .remove-btn{background-color: red; color: white; padding: 5px 10px; border: none; border-radius: 3px}
    .checkout-btn{
        background:crimson;color:#fff;border:none;
        padding:.7rem 1.2rem;border-radius:6px;cursor:pointer;
    }
  </style>
</head>
<body>
<div class="navbar">
  <div class="logo"><h1>Ease Shop PH</h1></div>
  <div class="navlinks" id="links">
    <a href="./userDashboard.php"><i class='bx  bxs-home'  ></i> </a>
    <a href="./userAbout.php"><i class='bx  bxs-checklist'  ></i> </a>
    <a href="./userContact.php"><i class='bx  bxs-phone'  ></i> </a>
    <?php if ($loggedIn): ?>
      <a href="./userNotif.php"><i class='bx  bxs-bell'  ></i> </a>
      <a href="./userOrder.php"><i class='bx  bxs-cart'  ></i> </a>
      <a href="./userCart.php"><i class='bx  bxs-backpack-star'  ></i> </a>
      <a href="./userAccount.php"><i class='bx  bxs-user'  ></i> </a>
      <form method="post" action="./logoutForm.php" style="display:inline;">
        <button id="logoutBtn">Logout</button>
      </form>
    <?php else: ?>
      <button id="signinBtn">Sign In</button>
      <button id="signupBtn">Sign Up</button>
    <?php endif; ?>
  </div>
</div>

<div class="cart-container" id="cart">
  <h2 class="cart">Your Cart</h2><hr>
  <?php if ($items->num_rows === 0): ?>
      <p class="message">Your cart is empty.</p>
  <?php else: 
        $grandTotal = 0;
        while ($row = $items->fetch_assoc()):
            $price = (float) preg_replace('/[^\d.]/', '', $row['price']); // if still VARCHAR
            $qty   = (int) $row['quantity'];
            $subTotal = $price * $qty;
            $grandTotal += $subTotal;
  ?>
      <div class="cart-item" data-id="<?= (int)$row['cart_id'] ?>">
        <img src="../<?= htmlspecialchars($row['picture']) ?>" alt="">
        <div class="cart-details">
          <h4><?= htmlspecialchars($row['name']) ?></h4>
          <p>₱<?= number_format($price, 2) ?></p>
        </div>
        <input type="number" class="qty-input" value="<?= $qty ?>" min="1">
        <div class="cart-actions">
          <span class="item-total">₱<?= number_format($subTotal, 2) ?></span>
          <button class="remove-btn">Remove</button>
        </div>
      </div>
        <?php endwhile; ?>
          <div class="total-row">
            <strong>Grand Total: ₱<span id="grandTotal"><?= number_format($grandTotal, 2) ?></span></strong>
          </div>
          <div style="text-align:right;margin-top:1rem;">
            <form action="#" method="post">
              <button class="checkout-btn">Proceed to Checkout</button>
            </form>
          </div>
        <?php endif; ?>
      </div>

<script>
// Update quantity
document.querySelectorAll('.qty-input').forEach(input=>{
  input.addEventListener('change', e=>{
    const item = e.target.closest('.cart-item');
    const id = item.dataset.id;
    const qty = e.target.value;
    fetch('./userAcCart.php', {
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:'action=update&id='+encodeURIComponent(id)+'&quantity='+encodeURIComponent(qty)
    }).then(()=>location.reload());
  });
});
// Remove item
document.querySelectorAll('.remove-btn').forEach(btn=>{
  btn.addEventListener('click', e=>{
    const item = e.target.closest('.cart-item');
    const id = item.dataset.id;
    fetch('./userAcCart.php', {
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:'action=remove&id='+encodeURIComponent(id)
    }).then(()=>location.reload());
  });
});
</script>
</body>
</html>
