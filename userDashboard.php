<?php
session_start();
require '../conn.php'; // Adjust path

$loggedIn = isset($_SESSION['user_id']);
$userId   = $loggedIn ? (int)$_SESSION['user_id'] : 0;

/* LOGIN HANDLER */
$loginError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['user'] ?? '');
    $password = trim($_POST['pass'] ?? '');

    $stmt = $conn->prepare("SELECT id, password FROM user_info WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user   = $result->fetch_assoc();

    if ($user && $password === $user['password']) {
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $username;
        header("Location: ./userDashboard.php");
        exit;
    } else {
        $loginError = '⚠️ Invalid username or password.';
    }
}

/* REGISTRATION HANDLER */
$registerMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $fname   = trim($_POST['fname']);
    $lname   = trim($_POST['lname']);
    $birth   = trim($_POST['birthdate']);
    $age     = (int)($_POST['age'] ?? 0);
    $cn = trim($_POST['cn']);
    $username= trim($_POST['username']);
    $email   = trim($_POST['email']);
    $password= trim($_POST['password']);
    $confirm = trim($_POST['confirm_password']);

    if ($password !== $confirm) {
        $registerMessage = "⚠️ Passwords do not match!";
    } else {
        $stmt = $conn->prepare("SELECT id FROM user_info WHERE username=? OR email=?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $registerMessage = "⚠️ Username or Email already exists!";
        } else {
            $stmt->close();
            $stmt = $conn->prepare("INSERT INTO user_info 
                (first_name, last_name, birthDate, age, contact_number, username, email, password, date_created)
                VALUES (?,?,?,?,?,?,?,?,NOW())");
            $stmt->bind_param("sssiisss", $fname, $lname, $birth, $age, $cn, $username, $email, $password);
            $registerMessage = $stmt->execute() ? "✅ Registration successful!" : "❌ Error during registration.";
        }
    }
}

/* PRODUCT SEARCH */
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $stmt = $conn->prepare("SELECT * FROM admin_products WHERE name LIKE CONCAT('%', ?, '%')");
    $stmt->bind_param("s", $search);
    $stmt->execute();
    $rows = $stmt->get_result();
} else {
    $rows = $conn->query("SELECT * FROM admin_products");
}

/* SITE SETTINGS */
$result   = $conn->query("SELECT * FROM admin_settings LIMIT 1");
$settings = $result->fetch_assoc();
$email    = $settings['email'] ?? 'techcenter@gmail.com';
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
*{box-sizing:border-box;font-family:'Poppins',sans-serif;scrollbar-width:none}
body{margin:0;background:#f7f8fc}
.navbar{display:flex;justify-content:space-between;align-items:center;padding:20px 30px;background:crimson;color:#fff;position:fixed;width:100%;top:0;z-index:100;}
.logo h1{margin:0;font-size:24px;}
.navlinks{display:flex;align-items:center;gap:15px;}
.navlinks a{color:#fff;text-decoration:none;margin:0 8px;font-weight:bold;}
.navlinks i{font-size: 20px; margin-top: 1px;}
.navlinks a:hover{transform:translateY(-2px);transition:0.3;box-shadow:0 6px 15px rgba(86, 36, 36, 0.2)}
#logoutBtn{background:black;color:white;border:1px solid black;padding:7px 13px;border-radius:3px;cursor:pointer;}
#logoutBtn:hover{opacity:.85;}
.hamburger{display:none;font-size:1.8rem;background:none;border:none;color:white;cursor:pointer;}
#signinBtn{background:black;color:white;border:none;border-radius:4px;padding:7px 15px;font-weight:600;cursor:pointer;transition:0.3s}
#signupBtn{background:white;color:black;border:none;border-radius:4px;padding:7px 15px;font-weight:600;cursor:pointer;transition:0.3s}
.searchlinks{ display: flex; background-color: white; padding: 2px; border-radius: 3px; align-items: center; 
  input{outline: none; border: none; background-color: white; font-size: 15px;} 
  button{background-color: transparent; color: crimson; border: none;} 
}
@media(max-width:768px){
  .hamburger{display:block;}
  .links{position:absolute;top:60px;right:0;background:crimson;flex-direction:column;width:160px;max-height:0;overflow:hidden;transition:max-height .3s;}
  .navlinks.open{max-height:300px;}
  .navlinks i{padding:10px;}
}
.products{display:flex;flex-wrap:wrap;justify-content:center;padding:100px 20px 20px;gap:20px}
.product{background:white;border-radius:8px;box-shadow:0 4px 10px rgba(0,0,0,0.1);width:430px;padding:15px;text-align:center;transition:0.3s}
.product:hover{transform:translateY(-5px);box-shadow:0 6px 15px rgba(238, 15, 15, 0.2)}
.product img{width:100%;border-radius:8px}
.prodbtn button{padding:8px 15px;margin:5px;border:none;border-radius:4px;cursor:pointer;transition:0.3s}
.prodbtn button:hover{transform:scale(1.05)}
.buyBtn{background:crimson;color:white}
.cartBtn{background:black;color:white}
.stock{color:#f43f5e;font-weight:600}
footer{background:crimson;color:white;padding:2rem 1rem;margin-top:2rem}
.footer{display:flex;flex-wrap:wrap;gap:2rem;max-width:1200px;margin:auto}
.footerLinks h5{margin-bottom:.5rem}
.footLinks{list-style:none;padding:0}
.footLinks li{margin:.3rem 0}
.copy{text-align:center;margin-top:1rem;font-size:.85rem;color:#cbd5e1}
.form,.modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;justify-content:center;align-items:center;background:rgba(0,0,0,0.5);z-index:999}
.form form,.modal{background:white;padding:35px;border-radius:8px;width:470px;position:relative}
.form h1,.modal h1{text-align:center;color:#f43f5e;margin-bottom:10px}
.form input,.modal input,.modal textarea{width:100%;padding:8px;margin-bottom:10px;border:1px solid #ccc;border-radius:5px}
.form button,.modal button{width:100%;background:crimson;color:white;border:none;padding:10px;border-radius:5px;cursor:pointer}
.form span,.modal span{position:absolute;top:10px;right:15px;cursor:pointer;font-weight:bold;color:#f43f5e}
.alert{padding:10px;margin:10px auto;border-radius:5px;max-width:400px;text-align:center;font-weight:600}
/* ===== FEATURED SLIDER ===== */
.featured-section {
  padding-top: 90px;
  text-align: center;
}
.featured-title {
  font-size: 1.8rem;
  color: crimson;
  margin-bottom: 10px;
  font-weight: 700;
}
.slider-container {
  position: relative;
  width: 100%;
  max-width: 450px;
  margin: 0 auto 40px;
  overflow: hidden;
  border-radius: 12px;
  box-shadow: 0 6px 15px rgba(0,0,0,0.15);
  background: white;
}
.slider {
  display: flex;
  transition: transform 0.8s ease-in-out;
}
.slide {
  min-width: 100%;
  display: flex;
  justify-content: center;
  align-items: center;
}
.product-slide {
  padding: 15px;
}
.product-slide img {
  width: 100%;
  border-radius: 8px;
}
.product-slide h3 {
  margin: 8px 0 5px;
}
.product-slide p {
  font-weight: 600;
  color: #333;
}
.product-slide button {
  background: crimson;
  color: white;
  border: none;
  padding: 8px 15px;
  border-radius: 5px;
  cursor: pointer;
}
.product-slide button:hover {
  opacity: 0.9;
}

</style>
</head>
<body>

<div class="navbar">
  <div class="logo"><h1>Ease Shop PH</h1></div>
  <div class="navlinks" id="links">
    <form method="get" class="searchlinks">
      <input type="search" name="search" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
      <button type="submit"><i class='bx  bx-search'  ></i> </button>
    </form>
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

<!-- FEATURED PRODUCTS SLIDER -->
<div class="featured-section">
  <h2 class="featured-title">Featured Products</h2>
  <div class="slider-container">
    <div class="slider">
      <?php
      // Fetch 5 featured/random products
      $featured = $conn->query("SELECT * FROM admin_products ORDER BY RAND() LIMIT 5");
      while ($f = $featured->fetch_assoc()):
      ?>
        <div class="slide">
          <div class="product-slide">
            <img src="../<?= htmlspecialchars($f['picture']) ?>" alt="<?= htmlspecialchars($f['name']) ?>">
            <h3><?= htmlspecialchars($f['name']) ?></h3>
            <span>Description: <?= htmlspecialchars($f['description'])?></span>
            <p>₱<?= htmlspecialchars($f['price']) ?></p>
            <button class="buyBtn" data-id="<?= (int)$f['id'] ?>" data-name="<?= htmlspecialchars($f['name']) ?>" data-price="<?= htmlspecialchars($f['price']) ?>">Buy Now</button>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  </div>
</div>




<div class="products">
<?php while ($row = $rows->fetch_assoc()): ?>
  <div class="product">
    <img src="../<?= htmlspecialchars($row['picture']) ?>" alt="<?= htmlspecialchars($row['name']) ?>" height="250">
    <h3><?= htmlspecialchars($row['name']) ?></h3>
    <p>₱<?= htmlspecialchars($row['price']) ?></p>
    <p class="stock">Stock: <?= (int)$row['stocks'] ?></p>
    <div class="prodbtn">
      <button class="buyBtn" data-id="<?= (int)$row['id'] ?>" data-name="<?= htmlspecialchars($row['name']) ?>" data-price="<?= htmlspecialchars($row['price']) ?>">Buy Now</button>
      <button class="cartBtn" data-id="<?= (int)$row['id'] ?>">Add to Cart</button>
    </div>
  </div>
<?php endwhile; ?>
</div>

<!-- LOGIN MODAL -->
<div class="form" id="loginform">
  <form method="post">
    <span id="closeLogin">×</span>
    <h1>Sign In</h1>
    <?php if ($loginError): ?><div class="alert" style="background:#fee2e2;color:#b91c1c;"><?= $loginError ?></div><?php endif; ?>
    <input type="text" name="user" placeholder="Username" required>
    <input type="password" name="pass" placeholder="Password" required>
    <button type="submit" name="login">Login</button>
  </form>
</div>

<!-- REGISTER MODAL -->
<div class="form" id="registerform">
  <form method="post">
    <span id="closeRegister">×</span>
    <h1>Register</h1>
    <?php if ($registerMessage): ?><div class="alert" style="background:#e0f2fe;color:#075985;"><?= $registerMessage ?></div><?php endif; ?>
    <input type="text" name="fname" placeholder="First Name" required>
    <input type="text" name="lname" placeholder="Last Name" required>
    <input type="date" name="birthdate" required>
    <input type="number" name="age" placeholder="Age">
    <input type="email" name="email" placeholder="Email" required>
    <input type="email" name="cn" placeholder="Contact Number" required>
    <input type="text" name="username" placeholder="Username" required>
    <input type="password" name="password" placeholder="Password" required>
    <input type="password" name="confirm_password" placeholder="Confirm Password" required>
    <button type="submit" name="register">Sign Up</button>
  </form>
</div>

<!-- BUY NOW MODAL -->
<div class="modal-overlay" id="orderModal">
  <div class="modal">
    <span id="closeOrder">×</span>
    <h1>Buy Now</h1>
    <form method="post" action="placeOrder.php">
      <input type="hidden" name="product_id" id="modalProductId">
      <input type="text" id="modalProductName" readonly>
      <input type="number" name="quantity" id="modalQuantity" placeholder="Quantity" min="1" required>
      <input type="number" name="cn" placeholder="Contact Number" required>
      <textarea name="address" placeholder="Delivery Address" required></textarea>
      <button type="submit" name="placeOrder">Confirm Purchase</button>
    </form>
  </div>
</div>

<footer>
  <div class="footer">
    <div class="footerLinks">
      <h5>Contact</h5>
      <ul class="footLinks">
        <li>📞 09541100428</li>
        <li>📧 <?= htmlspecialchars($email) ?></li>
        <li>📍 Valencia City, Bukidnon</li>
      </ul>
    </div>
  </div>
  <div class="copy">&copy; <?= date('Y') ?> Ease Shop PH. All Rights Reserved.</div>
</footer>

<script>

const loggedIn = <?= json_encode($loggedIn) ?>;
const loginForm=document.getElementById('loginform');
const registerForm=document.getElementById('registerform');
const orderModal=document.getElementById('orderModal');
const closeOrder=document.getElementById('closeOrder');

const fSlider = document.querySelector('.slider');
const fSlides = document.querySelectorAll('.slide');
let fCurrent = 0;

document.getElementById('signinBtn')?.addEventListener('click',()=>loginForm.style.display='flex');
document.getElementById('signupBtn')?.addEventListener('click',()=>registerForm.style.display='flex');
document.getElementById('closeLogin')?.addEventListener('click',()=>loginForm.style.display='none');
document.getElementById('closeRegister')?.addEventListener('click',()=>registerForm.style.display='none');
closeOrder?.addEventListener('click',()=>orderModal.style.display='none');

// ===== FEATURED PRODUCTS SLIDER (auto-slide every 5s) ====

if (fSlider && fSlides.length > 1) {
  setInterval(() => {
    fCurrent = (fCurrent + 1) % fSlides.length;
    fSlider.style.transform = `translateX(-${fCurrent * 100}%)`;
  }, 5000); // switch every 5 seconds
}

window.addEventListener('click',e=>{
  if(e.target===loginForm)loginForm.style.display='none';
  if(e.target===registerForm)registerForm.style.display='none';
  if(e.target===orderModal)orderModal.style.display='none';
});

// BUY NOW BUTTON
document.querySelectorAll('.buyBtn').forEach(btn=>{
  btn.addEventListener('click',()=>{
    if(!loggedIn){
      loginForm.style.display='flex';
    }else{
      document.getElementById('modalProductId').value=btn.dataset.id;
      document.getElementById('modalProductName').value=btn.dataset.name+' - ₱'+btn.dataset.price;
      orderModal.style.display='flex';
    }
  });
});

// ADD TO CART BUTTON
document.querySelectorAll('.cartBtn').forEach(btn=>{
  btn.addEventListener('click',()=>{
    if(!loggedIn){
      loginForm.style.display='flex';
    }else{
      // redirect or submit to cart page (backend handles this)
      location.href=`./addCart.php?product_id=${btn.dataset.id}&quantity=1`;
    }
  });
});
</script>
</body>
</html>
