<?php
session_start();
require '../conn.php';

//Protect Page
if (!isset($_SESSION['admin_id'])) {
    header("Location: ./adminLogin.php");
    exit;
}

//Logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: ./adminLogin.php");
    exit;
}

//Handle Settings Update
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siteName  = trim($_POST['site_name']);
    $adminMail = trim($_POST['admin_email']);
    $theme     = trim($_POST['theme_color']);

    $stmt = $conn->prepare("UPDATE admin_settings SET site_name=?, email=?, theme_color=? WHERE id=1");
    $stmt->bind_param("sss", $siteName, $adminMail, $theme);
    if ($stmt->execute()) {
        $message = "Settings updated successfully.";
    } else {
        $message = "Error updating settings.";
    }
    $stmt->close();
}

//Fetch Current Settings
$settings = ['site_name'=>'Tech Center','email'=>'','theme_color'=>'orangered'];
$res = $conn->query("SELECT * FROM admin_settings WHERE id=1");
if ($res && $res->num_rows > 0) {
    $settings = $res->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Settings</title>
<link rel="icon" href="../logo.png">
<link href='https://cdn.boxicons.com/fonts/basic/boxicons.min.css' rel='stylesheet'>
</head>
<style>
                  *{box-sizing:border-box;}
    body{margin:0; font-family:Arial,Helvetica,sans-serif; background:#f4f4f4; min-height:100vh; display:flex;}

    /* ===== Sidebar ===== */
    .sidebar{position:fixed;top:0; left:0; bottom:0;width:240px;background:crimson;color:#fff;display:flex;flex-direction:column;padding:20px 0;transition:transform .3s ease;z-index:1000;}
    .sidebar.hidden{transform:translateX(-100%);}
    .logo{text-align:center;margin-bottom:30px;}
    .logo a{color:white;text-decoration:none;font-size:28px;font-weight:700;letter-spacing:1px;}
    .nav-links{flex:1;padding:0 10px;}
        .nav-links a{display:block;padding:12px 18px;margin-bottom:8px;color:white;text-decoration:none;border-radius:3px;transition:background .3s;}
    .nav-links a:hover,
    .nav-links a.active{background:white;color:crimson;border-left: 5px solid black;}

    /* ===== Main ===== */
.main{flex:1;margin-left:240px;padding:25px;transition:margin-left 0.3s ease;}
.main.expanded{margin-left:0;}

/* ===== Header ===== */
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;border-bottom: 2px solid crimson;padding-bottom:10px;}
.logout button{background:crimson;color:white;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;font-weight:bold;}
.logout button:hover{background:#e64500;}
@media(max-width:768px){
    .toggle-btn{display:block;}
    .sidebar{transform:translateX(-100%);}
    .main{margin-left:0;}
}
.toggle-btn{display:none;background:crimson;border:none;color:white;font-size:26px;padding:6px 12px;border-radius:4px;cursor:pointer;}

/* Settings Form */
.settings-box{background:white;padding:25px;border-radius:10px;box-shadow:0 4px 12px rgba(0,0,0,0.1);max-width:600px;}
.settings-box h3{margin-top:0;margin-bottom:20px;color:#444;}
.settings-box label{display:block;margin:12px 0 6px;font-weight:600;}
.settings-box input, .settings-box select{width:100%;padding:10px;border:1px solid #ccc;border-radius:5px;font-size:16px;}
.settings-box button{margin-top:20px;background:crimson;color:white;border:none;padding:10px 20px;border-radius:5px;font-size:16px;cursor:pointer;}
.message{margin-bottom:15px;padding:10px;background:#fd5f7fff;border:1px solid #fd5f7fff;color:white;border-radius:5px;}
</style>
<body>
<nav class="sidebar" id="sidebar">
    <div class="logo"><a href="#">Admin</a></div>
    <div class="nav-links">
        <a href="./adminDashboard.php"><i class='bx  bxs-dashboard-alt'  ></i> Dashboard</a>
        <a href="./adminProduct.php"><i class='bx  bxs-pie-chart-alt-2'  ></i> Products</a>
        <a href="./adminOrder.php"><i class='bx  bxs-cart'  ></i> Orders</a>
        <a href="./adminCustomer.php"><i class='bx  bxs-user-check'  ></i> Customers</a>
        <a href="./adminMessage.php"><i class='bx  bxs-message'  ></i> Messages</a>
        <a href="./adminSupplier.php"><i class='bx  bxs-contact-book'  ></i> Suppliers</a>
        <a href="./adminReport.php"><i class='bx  bxs-report'  ></i> Reports</a>
        <a href="./adminUser.php"><i class='bx  bxs-user'  ></i> Users</a>
        <a href="./adminSetting.php" class="active"><i class='bx  bxs-cog'  ></i> Settings</a>
    </div>
</nav>
<div class="main">
    <div class="header">
        <button class="toggle-btn" id="toggleBtn">&#9776;</button>
        <h2>Site Settings</h2>
        <form method="post" class="logout">
            <button type="submit" name="logout">Log Out</button>
        </form>
    </div>

    <div class="settings-box">
        <?php if($message): ?>
            <div class="message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="post">
            <h3>General Information</h3>
            <label for="site_name">Site Name</label>
            <input type="text" name="site_name" id="site_name"
                   value="<?= htmlspecialchars($settings['site_name']) ?>" required>

            <label for="admin_email">Admin Email</label>
            <input type="email" name="admin_email" id="admin_email"
                   value="<?= htmlspecialchars($settings['email']) ?>" required>

            <label for="theme_color">Theme Color</label>
            <select name="theme_color" id="theme_color">
                <option value="orangered" <?= $settings['theme_color']=='orangered'?'selected':'' ?>>Orange Red</option>
                <option value="blue"      <?= $settings['theme_color']=='blue'?'selected':'' ?>>Blue</option>
                <option value="green"     <?= $settings['theme_color']=='green'?'selected':'' ?>>Green</option>
            </select>

            <button type="submit">Save Settings</button>
        </form>
    </div>
</div>

<script>
document.getElementById('toggleBtn').addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('hidden');
});
</script>

</body>
</html>
