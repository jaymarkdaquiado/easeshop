<?php
session_start();
require '../conn.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ./adminLogin.php");
    exit;
}

if (isset($_GET['delete'])) {
    $deleteId = (int) $_GET['delete'];
    $conn->query("DELETE FROM contact_messages WHERE id = $deleteId");
    header("Location: ./adminMessage.php?deleted=1");
    exit;
}

// Fetch all messages
$result = $conn->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Messages</title>
<link rel="icon" href="../logo.png">
  <link href='https://cdn.boxicons.com/fonts/basic/boxicons.min.css' rel='stylesheet'>
</head>
<style>
  *{box-sizing:border-box;}
body{margin:0;font-family:Arial,Helvetica,sans-serif;background:#f4f4f4;min-height:100vh;display:flex;}
.sidebar{position:fixed;top:0;left:0;bottom:0;width:240px;background:crimson;color:#fff;display:flex;flex-direction:column;padding:20px 0;transition:transform .3s ease;z-index:1000;}
.sidebar.hidden{transform:translateX(-100%);}
.logo{text-align:center;margin-bottom:30px;}
.logo a{color:white;text-decoration:none;font-size:28px;font-weight:700;letter-spacing:1px;}
.nav-links{flex:1;padding:0 10px;}
.nav-links a{display:block;padding:12px 18px;margin-bottom:8px;color:white;text-decoration:none;border-radius:3px;transition:background .3s;}
.nav-links a:hover,
.nav-links a.active{background:white;color:crimson;border-left:5px solid black;}
.main{flex:1;margin-left:240px;padding:25px;transition:margin-left 0.3s ease;}
.main.expanded{margin-left:0;}
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;border-bottom:2px solid crimson;padding-bottom:10px;}
.logout button{background:crimson;color:white;border:none;padding:10px 16px;border-radius:4px;cursor:pointer;font-weight:bold;}
.logout button:hover{background:crimson;transform:scale(1.03);}
.toggle-btn{display:none;background:crimson;border:none;color:white;font-size:26px;padding:6px 12px;border-radius:4px;cursor:pointer;}
@media(max-width:768px){
    .toggle-btn{display:block;}
    .sidebar{transform:translateX(-100%);}
    .main{margin-left:0;}
}
    main {
      margin:90px auto;
      background:white;
      border-radius:8px;
      padding:25px;
      box-shadow:0 2px 10px rgba(0,0,0,0.1);
    }
    table {
      width:100%;
      border-collapse:collapse;
      margin-top:15px;
    }
    th, td {
      border-bottom:1px solid #ddd;
      padding:20px 10px;
      text-align:left;
      vertical-align:top;
    }
    th {background:#e5e7eb;}
    tr:hover {background:#f1f5f9;}
    .delete-btn {
      text-decoration: none;
      background:crimson;
      color:white;
      padding:5px 10px;
      border:none;
      border-radius:4px;
      cursor:pointer;
    }
    .delete-btn:hover {opacity:0.8;}
    .alert {
      background:#d1fae5;
      color:#065f46;
      padding:10px;
      border-radius:5px;
      text-align:center;
      margin-bottom:10px;
    }
</style>
<body>
  <nav class="sidebar" id="sidebar">
    <div class="logo"><a href="#">Admin</a></div>
    <div class="nav-links">
        <a href="./adminDashboard.php"><i class='bx  bxs-dashboard-alt'  ></i> Dashboard</a>
        <a href="./adminProduct.php"><i class='bx  bxs-pie-chart-alt-2'  ></i> Products</a>
        <a href="./adminOrder.php"><i class='bx  bxs-cart'  ></i> Orders</a>
        <a href="./adminCustomer.php"><i class='bx  bxs-user-check'  ></i> Customers</a>
        <a href="./adminMessage.php" class="active"><i class='bx  bxs-message'  ></i> Messages</a>
        <a href="./adminSupplier.php"><i class='bx  bxs-contact-book'  ></i> Suppliers</a>
        <a href="./adminReport.php"><i class='bx  bxs-report'  ></i> Reports</a>
        <a href="./adminUser.php"><i class='bx  bxs-user'  ></i> Users</a>
        <a href="./adminSetting.php"><i class='bx  bxs-cog'  ></i> Settings</a>
    </div>
</nav>

<div class="main" id="main">
    <div class="header">
        <button class="toggle-btn" id="toggleBtn">&#9776;</button>
        <h2>Admin - Contact Messages</h2>
        <form method="post" class="logout">
            <button type="submit" name="logout">Log Out</button>
        </form>
    </div>
    <main>
  <?php if(isset($_GET['deleted'])): ?>
    <div class="alert">Message deleted successfully!</div>
  <?php endif; ?>

  <?php if($result->num_rows === 0): ?>
    <p>No messages found.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Subject</th>
          <th>Message</th>
          <th>Date</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php $i=1; while($row=$result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['email'])?></td>
            <td><?= htmlspecialchars($row['subject']) ?></td>
            <td><?= nl2br(htmlspecialchars($row['message'])) ?></td>
            <td><?= date('M d, Y h:i A', strtotime($row['created_at'])) ?></td>
            <td>
              <a href="?delete=<?= $row['id'] ?>" 
                 onclick="return confirm('Delete this message?')" 
                 class="delete-btn">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>

</div>
</body>
</html>