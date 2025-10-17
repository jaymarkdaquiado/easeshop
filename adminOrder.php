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

//Fetch All Customer Orders
$sql = "
    SELECT o.id AS order_id,
           u.username AS customer,
           p.name AS product,
           p.picture AS pic,
           p.price,
           o.quantity,
           o.contact_number,
           o.address,
           o.status,
           o.create_at
    FROM user_order o
    JOIN user_info u       ON o.user_id = u.id
    JOIN admin_products p  ON o.product_id = p.id
    ORDER BY o.create_at DESC
";
$orders = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Customer Orders</title>
<link rel="icon" href="../logo.png">
<link href='https://cdn.boxicons.com/fonts/basic/boxicons.min.css' rel='stylesheet'>
</head>
<style>
        *{box-sizing:border-box; scrollbar-width: none;}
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
    .table-wrapper {overflow-x: auto;overflow-y: auto;max-height: 550px;border: 1px solid #ccc;margin: 1.2rem auto;}
    table {width: 100%;min-width: 500px;border-collapse: collapse;}
    th,td{padding:10px;text-align:left;border-bottom:1px solid #ddd;}
    th{background:#ffddb8;}
    td{font-size: 15px}
</style>
<body>
<nav class="sidebar" id="sidebar">
    <div class="logo"><a href="#">Admin</a></div>
    <div class="nav-links">
        <a href="./adminDashboard.php"><i class='bx  bxs-dashboard-alt'  ></i> Dashboard</a>
        <a href="./adminProduct.php"><i class='bx  bxs-pie-chart-alt-2'  ></i> Products</a>
        <a href="./adminOrder.php" class="active"><i class='bx  bxs-cart'  ></i> Orders</a>
        <a href="./adminCustomer.php"><i class='bx  bxs-user-check'  ></i> Customers</a>
        <a href="./adminMessage.php"><i class='bx  bxs-message'  ></i> Messages</a>
        <a href="./adminSupplier.php"><i class='bx  bxs-contact-book'  ></i> Suppliers</a>
        <a href="./adminReport.php"><i class='bx  bxs-report'  ></i> Reports</a>
        <a href="./adminUser.php"><i class='bx  bxs-user'  ></i> Users</a>
        <a href="./adminSetting.php"><i class='bx  bxs-cog'  ></i> Settings</a>
    </div>
</nav>
<div class="main" id="main">
    <div class="header">
        <button class="toggle-btn" id="toggleBtn">&#9776;</button>
        <h2>Customer Orders</h2>
        <form method="post" class="logout">
            <button type="submit" name="logout">Log Out</button>
        </form>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Product</th>
                    <th>Product Picture</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Contact Number</th>
                    <th>Address</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders && $orders->num_rows > 0): ?>
                    <?php foreach ($orders as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['customer']) ?></td>
                            <td><?= htmlspecialchars($row['product']) ?></td>
                            <td><?php if (!empty($row['pic'])): ?>
                            <img src="../<?= htmlspecialchars($row['pic']) ?>" height="50"
                                 class="img-thumb" alt="">
                        <?php else: ?>
                            No Image
                        <?php endif; ?></td>
                            <td><?= htmlspecialchars($row['price']) ?></td>
                            <td><?= htmlspecialchars($row['quantity']) ?></td>
                            <td><?= htmlspecialchars($row['contact_number']) ?></td>
                            <td><?= htmlspecialchars($row['address']) ?></td>
                            <td>
                                <span class="status <?= strtolower($row['status']) ?>">
                                    <?= htmlspecialchars($row['status']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($row['create_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6">No customer orders found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const toggleBtn = document.getElementById('toggleBtn');
const sidebar  = document.getElementById('sidebar');
const main     = document.getElementById('main');
toggleBtn.addEventListener('click', () => {
    sidebar.classList.toggle('hidden');
    main.classList.toggle('expanded');
});
</script>

</body>
</html>
