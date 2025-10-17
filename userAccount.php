<?php
session_start();
require '../conn.php';

$loggedIn = isset($_SESSION['user_id']);
if (!$loggedIn) {
    header("Location: userDashboard.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM user_info WHERE id=?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$message = "";

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
  $fn        = trim($_POST['fn']);
  $ln        = trim($_POST['ln']);
  $bd        = trim($_POST['bd']);
  $age       = trim($_POST['age']);
  $email     = trim($_POST['email']);
  $telnumber = trim($_POST['telnumber']);
  $username  = trim($_POST['username']);
  $password  = trim($_POST['password']);
  $confirm   = trim($_POST['confirm']);

  // Check password match
  if ($password !== $confirm) {
    $message = "Passwords do not match!";
  } else {
    $picturePath = $user['photo'];

    // If a new image uploaded
    /*if (!empty($_FILES['file']['name'])) {
      $allowed = ['jpg', 'jpeg', 'png', 'gif'];
      $fileExt = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
      $fileSize = $_FILES['file']['size'];

      if (in_array($fileExt, $allowed) && $fileSize < 2 * 1024 * 1024) {
        $fileName = uniqid("user_", true) . "." . $fileExt;
        $targetDir = "../images/";
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES['file']['tmp_name'], $targetFile)) {
          // Delete old image if exists
          if (!empty($user['photo']) && file_exists("../" . $user['photo'])) {
            unlink("../" . $user['photo']);
          }
          $picturePath = "images/" . $fileName;
        }
      } else {
        $message = "Invalid file type or too large. Please upload a JPG/PNG under 2MB.";
      }
    }*/
    if (!empty($_FILES['file']['name'])) {
      $fileName   = basename($_FILES['file']['name']);
      $targetDir  = "../userImages/";
      $targetFile = $targetDir . $fileName;

      if (move_uploaded_file($_FILES['file']['tmp_name'], $targetFile)) {
          $picturePath = "userImages/" . $fileName;
        }
    }

    // Update data
    if (!$message) {
      $stmt = $conn->prepare("UPDATE user_info 
        SET photo=?, first_name=?, last_name=?, birthDate=?, age=?, email=?, contact_number=?, username=?, password=? 
        WHERE id=?");
      $stmt->bind_param("sssssssssi", $picturePath, $fn, $ln, $bd, $age, $email, $telnumber, $username, $password, $userId);

      if ($stmt->execute()) {
        $message = "✅ Profile updated successfully!";
        // refresh user data
        $stmt = $conn->prepare("SELECT * FROM user_info WHERE id=?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
      } else {
        $message = "❌ Error updating profile.";
      }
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
<style>
*{box-sizing:border-box;font-family:Arial,sans-serif; scrollbar-width: none;}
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
@media(max-width:768px){
  .hamburger{display:block;}
  .links{position:absolute;top:60px;right:0;background:crimson;flex-direction:column;width:160px;max-height:0;overflow:hidden;transition:max-height .3s;}
  .links.open{max-height:300px;}
  .links a{padding:10px;}
}

.container{display:flex;justify-content:center;align-items:center;padding:120px 20px;}
.account{
  width:100%;max-width:650px;background:white;padding:25px 30px;border-radius:10px;
  box-shadow:0 2px 15px rgba(0,0,0,0.1);
}
h2{text-align:center;color:crimson;margin-bottom:20px;}
label{font-weight:bold;margin-top:10px;display:block;}
input{width:100%;padding:10px;margin-top:5px;border:2px solid #ccc;border-radius:3px; outline: none;}
input:focus{border: 2px solid crimson}
.account button{
  width:100%;padding:10px;background:crimson;border:none;border-radius:5px;color:white;font-weight:bold;
  cursor:pointer;transition:.3s;margin-top: 10px;
}
.account button:hover{background:#a71d2a;}
.img-thumb{
  display:block;margin:10px auto;border-radius:50%;border:3px solid crimson;width:150px;height:150px;object-fit:cover;
}
.alert{text-align:center;background:#ffdddd;color:crimson;padding:10px;border-radius:5px;margin-bottom:15px;}
.success{background:#d4edda;color:#155724;}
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

<div class="container">
  <form method="post" class="account" enctype="multipart/form-data">
    <h2>My Account</h2>
    <?php if($message): ?>
      <div class="alert <?= str_contains($message, '✅') ? 'success' : '' ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <img src="../<?= htmlspecialchars($user['photo'] ?? 'images/default.png') ?>" class="img-thumb" alt="Profile Picture">
    <input type="file" name="file" accept="image/*">

    <label>First Name:</label>
    <input type="text" name="fn" value="<?= htmlspecialchars($user['first_name']) ?>" required>

    <label>Last Name:</label>
    <input type="text" name="ln" value="<?= htmlspecialchars($user['last_name']) ?>" required>

    <label>Birth Date:</label>
    <input type="date" name="bd" value="<?= htmlspecialchars($user['birthDate']) ?>" required>

    <label>Age:</label>
    <input type="number" name="age" value="<?= htmlspecialchars($user['age']) ?>" required>

    <label>Email:</label>
    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

    <label>Contact Number:</label>
    <input type="text" name="telnumber" maxlength="11" value="<?= htmlspecialchars($user['contact_number']) ?>" required>

    <label>Username:</label>
    <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>

    <label>Password:</label>
    <input type="password" name="password" value="<?= htmlspecialchars($user['password']) ?>" required>

    <label>Confirm Password:</label>
    <input type="password" name="confirm" value="<?= htmlspecialchars($user['password']) ?>" required>

    <button type="submit" name="update">Update Profile</button>
  </form>
</div>

<script>
const hamburger = document.getElementById('hamburger');
const links = document.getElementById('links');
hamburger.addEventListener('click',()=>links.classList.toggle('open'));
</script>

</body>
</html>
