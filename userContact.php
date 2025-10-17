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
                (first_name, last_name, birthDate, age, username, email, password, date_created)
                VALUES (?,?,?,?,?,?,?,NOW())");
            $stmt->bind_param("sssisss", $fname, $lname, $birth, $age, $username, $email, $password);
            $registerMessage = $stmt->execute() ? "✅ Registration successful!" : "❌ Error during registration.";
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ease Shop PH</title>
<link rel="icon" href="../logo.png">
  <link href='https://cdn.boxicons.com/fonts/basic/boxicons.min.css' rel='stylesheet'>
</head>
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
@media(max-width:768px){
  .hamburger{display:block;}
  .links{position:absolute;top:60px;right:0;background:crimson;flex-direction:column;width:160px;max-height:0;overflow:hidden;transition:max-height .3s;}
  .navlinks.open{max-height:300px;}
  .navlinks i{padding:10px;}
}
.contact-container{max-width:1000px;margin:120px auto;padding:30px;background:white;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.1);display:flex;flex-wrap:wrap;gap:40px;align-items:center;}
.contact-info{flex:1;min-width:280px;}
.contact-info h2{color:crimson;margin-bottom:10px;}
.contact-info p{margin:8px 0;font-size:15px;}
.contact-info i{color:crimson;margin-right:8px;}
.contact-form{flex:1;min-width:280px;}
.contact-form h2{margin-bottom:15px;color:crimson;}
.contact-form form{display:flex;flex-direction:column;gap:12px;}
.contact-form input, .contact-form textarea{padding:10px;border:1px solid #ccc;border-radius:5px;font-size:15px;width:100%;}
.contact-form textarea{resize:none;height:120px;}
.contact-form button{background:crimson;color:white;border:none;padding:10px;border-radius:5px;cursor:pointer;font-size:16px;transition:.3s;}
.contact-form button:hover{background:#b91c1c;}
footer{background:crimson;color:white;padding:20px;text-align:center;margin-top:50px;}
.form,.modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;justify-content:center;align-items:center;background:rgba(0,0,0,0.5);z-index:999}
.form form,.modal{background:white;padding:35px;border-radius:8px;width:470px;position:relative}
.form h1,.modal h1{text-align:center;color:#f43f5e;margin-bottom:10px}
.form input,.modal input,.modal textarea{width:100%;padding:8px;margin-bottom:10px;border:1px solid #ccc;border-radius:5px}
.form button,.modal button{width:100%;background:crimson;color:white;border:none;padding:10px;border-radius:5px;cursor:pointer}
.form span,.modal span{position:absolute;top:10px;right:15px;cursor:pointer;font-weight:bold;color:#f43f5e}
.alert{padding:10px;margin:10px auto;border-radius:5px;max-width:400px;text-align:center;font-weight:600}

@media(max-width:768px){
  .contact-container{flex-direction:column;}
}
</style>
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
<div class="contact-container">
  <div class="contact-info">
    <h2>Contact Information</h2>
    <p><i class='bx bxs-phone-call'></i> Phone: 0954 110 0428</p>
    <p><i class='bx bxs-envelope'></i> Email: techcenter@gmail.com</p>
    <p><i class='bx bxs-map'></i> Address: Valencia City, Bukidnon</p>
    <h3 style="margin-top:20px;">Follow Us</h3>
    <p>
      <a href="#" style="color:#1877f2"><i class='bx bxl-facebook-circle bx-md'></i></a>
      <a href="#" style="color:#1da1f2"><i class='bx bxl-twitter bx-md'></i></a>
      <a href="#" style="color:#e1306c"><i class='bx bxl-instagram bx-md'></i></a>
    </p>
  </div>

  <div class="contact-form">
    <h2>Send Us a Message</h2>
    <form method="post" action="sendMessage.php">
      <input type="text" name="name" placeholder="Your Name" required>
      <input type="email" name="email" placeholder="Your Email" required>
      <input type="text" name="subject" placeholder="Subject" required>
      <textarea name="message" placeholder="Your Message..." required></textarea>
      <button type="submit" name="send">Send Message</button>
    </form>
  </div>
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
    <input type="text" name="username" placeholder="Username" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <input type="password" name="confirm_password" placeholder="Confirm Password" required>
    <button type="submit" name="register">Sign Up</button>
  </form>
</div>

<footer>
  &copy; <?= date('Y') ?> Ease Shop PH. All Rights Reserved.
</footer>

<script>
  const loginForm=document.getElementById('loginform');
const registerForm=document.getElementById('registerform');
const orderModal=document.getElementById('orderModal');
const closeOrder=document.getElementById('closeOrder');

document.getElementById('signinBtn')?.addEventListener('click',()=>loginForm.style.display='flex');
document.getElementById('signupBtn')?.addEventListener('click',()=>registerForm.style.display='flex');
document.getElementById('closeLogin')?.addEventListener('click',()=>loginForm.style.display='none');
document.getElementById('closeRegister')?.addEventListener('click',()=>registerForm.style.display='none');
</script>
</body>
</html>