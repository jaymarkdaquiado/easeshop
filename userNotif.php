<?php
session_start();
require '../conn.php';

$loggedIn = isset($_SESSION['user_id']);
if (!$loggedIn) {
    header("Location: userDashboard.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];

/* ==========================================
   DELETE SINGLE OR ALL NOTIFICATIONS
========================================== */
if (isset($_GET['delete_id'])) {
    $deleteId = (int)$_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM user_notifications WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $deleteId, $userId);
    $stmt->execute();
    header("Location: userNotif.php");
    exit;
}

if (isset($_GET['delete_all'])) {
    $stmt = $conn->prepare("DELETE FROM user_notifications WHERE user_id=?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    header("Location: userNotif.php");
    exit;
}

/* ==========================================
   FETCH NOTIFICATIONS
========================================== */
$stmt = $conn->prepare("SELECT * FROM user_notifications WHERE user_id=? ORDER BY created_at DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$notifications = $stmt->get_result();

// Mark as read
$conn->query("UPDATE user_notifications SET is_read=1 WHERE user_id=$userId");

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
  body {background: #f8f8f8;margin: 0;}
.navbar{display:flex;justify-content:space-between;align-items:center;padding:20px 30px;background:crimson;color:#fff;position:fixed;width:100%;top:0;z-index:100;}
.logo h1{margin:0;font-size:24px;}
.navlinks{display:flex;align-items:center;gap:15px;}
.navlinks a{color:#fff;text-decoration:none;margin:0 8px;font-weight:bold;}
.navlinks i{font-size: 20px}
.navlinks a:hover{transform:translateY(-2px);transition:0.3;box-shadow:0 6px 15px rgba(86, 36, 36, 0.2)}
#logoutBtn{background:black;color:white;border:1px solid black;padding:7px 13px;border-radius:3px;cursor:pointer;}
#logoutBtn:hover{opacity:.85;}
.hamburger{display:none;font-size:1.8rem;background:none;border:none;color:white;cursor:pointer;}
@media (max-width:768px){
  .hamburger {display:block;}
  .links{position:absolute;top:50px;right:0;background: #1d4ed8;flex-direction:column;width:150px;max-height:0;overflow:hidden;transition:max-height 0.3s ease;}
  .links.open{max-height:400px;}
  .links li{ padding: 2px;}
  .links li:hover{text-decoration: underline;}
}
#content{padding-top: 30px; margin-top: 100px;}
.container {max-width: 800px;margin: 50px auto;padding: 20px;background:#fff;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);}
h2 { text-align:center; margin-bottom:20px; }
/* Notification styling */
.container{max-width:600px;margin:100px auto;background:white;padding:20px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.1);}
.notification{padding:12px;border-left:5px solid black;margin:10px 0;background:#e9f2ff;border-radius:3px;position:relative;}
.time{font-size:12px;color:#555;}
.delete-btn{position:absolute;top:8px;right:10px;background:transparent;border:none;color:#c00;cursor:pointer;font-size:18px;}
.delete-btn:hover{color:black;}
.delete-all{background:black;color:white;border:none;padding:8px 12px;border-radius:4px;cursor:pointer;margin-bottom:10px;}
.delete-all:hover{opacity:.9;}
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
  <h2>My Notifications</h2>

  <?php if($notifications->num_rows === 0): ?>
    <p>No notifications yet.</p>
  <?php else: ?>
    <form method="get">
      <button type="submit" name="delete_all" value="1" class="delete-all">🗑️ Delete All</button>
    </form>
    <?php while($n = $notifications->fetch_assoc()): ?>
      <div class="notification">
        <form method="get" style="display:inline;">
          <input type="hidden" name="delete_id" value="<?= $n['id'] ?>">
          <button type="submit" class="delete-btn" title="Delete">&times;</button>
        </form>
        <?= htmlspecialchars($n['message']) ?><br>
        <span class="time"><?= date('M d, Y H:i', strtotime($n['created_at'])) ?></span>
      </div>
    <?php endwhile; ?>
  <?php endif; ?>
</div>

<script>
// Optional: Auto-hide alerts
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(msg => {
        msg.style.transition = "opacity 1s";
        msg.style.opacity = 0;
        setTimeout(()=>msg.remove(),1000);
    });
}, 4000);
</script>

</body>
</html>
