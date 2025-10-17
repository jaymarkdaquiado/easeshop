<?php
session_start();
require '../conn.php';

// Protect Page
if (!isset($_SESSION['admin_id'])) {
    header("Location: ./adminLogin.php");
    exit;
}

// Fetch counts
$totalusers    = $conn->query("SELECT COUNT(*) AS cnt FROM user_info")->fetch_assoc()['cnt'] ?? 0;
$totalproducts = $conn->query("SELECT COUNT(*) AS cnt FROM admin_products")->fetch_assoc()['cnt'] ?? 0;
$totalorders   = $conn->query("SELECT COUNT(*) AS cnt FROM user_order")->fetch_assoc()['cnt'] ?? 0;

// Top 5 Most Ordered Products
$sql = "SELECT p.name AS product_name, SUM(o.quantity) AS total_qty
        FROM user_order o
        JOIN admin_products p ON o.product_id = p.id
        GROUP BY p.id
        ORDER BY total_qty DESC
        LIMIT 10";
$result = $conn->query($sql);

$labels = [];
$data   = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $labels[] = $row['product_name'];
        $data[]   = (int)$row['total_qty'];
    }
}

// Logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: ./adminLogin.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link rel="icon" href="../logo.png">
<link href='https://cdn.boxicons.com/fonts/basic/boxicons.min.css' rel='stylesheet'>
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
@media(max-width:768px){
    .toggle-btn{display:block;}
    .sidebar{transform:translateX(-100%);}
    .main{margin-left:0;}
}
.toggle-btn{display:none;background:crimson;border:none;color:white;font-size:26px;padding:6px 12px;border-radius:4px;cursor:pointer;}
.stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin-bottom:30px;}
.stat-card{background:white;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.12);padding:25px 20px;text-align:center;cursor:pointer;transition:transform 0.2s ease,box-shadow 0.2s ease;}
.stat-card:hover{transform:translateY(-5px);box-shadow:0 8px 20px rgba(0,0,0,0.15);}
.stat-title{font-size:1.1rem;margin-top:12px;color:#555;font-weight:500;}
.stat-number{font-size:2.5rem;margin:0;font-weight:bold;}
.stat-users{color:#007bff;}
.stat-products{color:#28a745;}
.stat-orders{color:#ffc107;}
.chart-sections{background:white;border-radius:12px;padding:35px;box-shadow:0 4px 12px rgba(0,0,0,0.1); height: 410px; transform: translateY(auto); transform: translateX(auto);}
.chart-titles{margin:0 0 15px;font-size:20px;color:#333;font-weight:600;}
</style>
</head>
<body>
<nav class="sidebar" id="sidebar">
    <div class="logo"><a href="#">Admin</a></div>
    <div class="nav-links">
        <a href="./adminDashboard.php" class="active"><i class='bx  bxs-dashboard-alt'  ></i> Dashboard</a>
        <a href="./adminProduct.php"><i class='bx  bxs-pie-chart-alt-2'  ></i> Products</a>
        <a href="./adminOrder.php"><i class='bx  bxs-cart'  ></i> Orders</a>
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
        <h2>Tech Center Dashboard</h2>
        <form method="post" class="logout">
            <button type="submit" name="logout">Log Out</button>
        </form>
    </div>

    <div class="stats-row">
        <div class="stat-card" onclick="location.href='./adminUser.php'">
            <p class="stat-number stat-users"><?= htmlspecialchars($totalusers) ?></p>
            <div class="stat-title">Total Users</div>
        </div>
        <div class="stat-card" onclick="location.href='./adminProduct.php'">
            <p class="stat-number stat-products"><?= htmlspecialchars($totalproducts) ?></p>
            <div class="stat-title">Total Products</div>
        </div>
        <div class="stat-card" onclick="location.href='./adminOrder.php'">
            <p class="stat-number stat-orders"><?= htmlspecialchars($totalorders) ?></p>
            <div class="stat-title">Total Orders</div>
        </div>
    </div>

    <section class="chart-sections">
        <h3 class="chart-titles">Most Ordered Products</h3>
        <canvas id="topProductsChart" height="100"></canvas>
        <?php if (empty($labels)) : ?>
            <p style="text-align:center; color:#777; margin-top:20px;">No order data available yet.</p>
        <?php endif; ?>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar  = document.getElementById('sidebar');
    const main     = document.getElementById('main');

    toggleBtn.addEventListener('click', () => {
        sidebar.classList.toggle('hidden');
        main.classList.toggle('expanded');
    });

    const labels = <?= json_encode($labels) ?>;
    const data = <?= json_encode($data) ?>;

    // Only draw chart if data exists
    if (labels.length > 0 && data.length > 0) {
        const ctx = document.getElementById('topProductsChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Total Quantity Ordered',
                    data: data,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.7)',
                        'rgba(54, 162, 235, 0.7)',
                        'rgba(255, 206, 86, 0.7)',
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(153, 102, 255, 0.7)'
                    ],
                    borderColor: [
                        'rgba(255,99,132,1)',
                        'rgba(54,162,235,1)',
                        'rgba(255,206,86,1)',
                        'rgba(75,192,192,1)',
                        'rgba(153,102,255,1)'
                    ],
                    borderWidth: 1,
                    borderRadius: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    title: {
                        display: true,
                        text: 'Most Ordered Products',
                        color: '#333',
                        font: { size: 18, weight: 'bold' }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }
});
</script>
</body>
</html>
