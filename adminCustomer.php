<?php
session_start();
require '../conn.php';

// Protect Page
if (!isset($_SESSION['admin_id'])) {
    header("Location: ./adminLogin.php");
    exit;
}

// Logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: ./adminLogin.php");
    exit;
}

// Top 10 Customers Query
$sql = "SELECT u.username AS customer,
               SUM(o.quantity) AS total_qty
        FROM user_order o
        JOIN user_info u ON o.user_id = u.id
        GROUP BY u.id, u.username
        ORDER BY total_qty DESC
        LIMIT 10";
$result = $conn->query($sql);

$labels = [];
$data   = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $labels[] = $row['customer'];
        $data[]   = (int)$row['total_qty'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Customers</title>
<link rel="icon" href="../logo.png">
<link href='https://cdn.boxicons.com/fonts/basic/boxicons.min.css' rel='stylesheet'>
<style>
*{box-sizing:border-box;}
body{margin:0;font-family:Arial,Helvetica,sans-serif;background:#f4f4f4;min-height:100vh;display:flex;}

/* ===== Sidebar ===== */
.sidebar{position:fixed;top:0;left:0;bottom:0;width:240px;background:crimson;color:#fff;
display:flex;flex-direction:column;padding:20px 0;transition:transform .3s ease;z-index:1000;}
.sidebar.hidden{transform:translateX(-100%);}
.logo{text-align:center;margin-bottom:30px;}
.logo a{color:white;text-decoration:none;font-size:28px;font-weight:700;letter-spacing:1px;}
.nav-links{flex:1;padding:0 10px;}
.nav-links a{display:block;padding:12px 18px;margin-bottom:8px;color:white;text-decoration:none;
border-radius:3px;transition:background .3s;}
.nav-links a:hover,
.nav-links a.active{background:white;color:crimson;border-left:5px solid black;}

/* ===== Main ===== */
.main{flex:1;margin-left:240px;padding:25px;transition:margin-left 0.3s ease;}
.main.expanded{margin-left:0;}

/* ===== Header ===== */
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;
border-bottom:2px solid crimson;padding-bottom:10px;}
.logout button{background:crimson;color:white;border:none;padding:8px 16px;border-radius:4px;
cursor:pointer;font-weight:bold;}
.logout button:hover{background:#e64500;}
@media(max-width:768px){
    .toggle-btn{display:block;}
    .sidebar{transform:translateX(-100%);}
    .main{margin-left:0;}
}
.toggle-btn{display:none;background:crimson;border:none;color:white;font-size:26px;
padding:6px 12px;border-radius:4px;cursor:pointer;}

/* ===== Chart Box ===== */
.chart-box {
    background: linear-gradient(145deg, #ffffff, #f8f8f8);
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
    position: relative;
    height: 570px;
}
.chart-titles {
    margin: 0 0 15px;
    font-size: 20px;
    color: crimson;
    font-weight: 700;
    text-align: center;
}
canvas {
    background: linear-gradient(135deg, rgba(220,20,60,0.1), rgba(255,255,255,0.7));
    border-radius: 10px;
    padding: 10px;
}
.no-data {
    text-align:center;
    color:#777;
    font-style:italic;
    margin-top:20px;
}
</style>
</head>
<body>
<nav class="sidebar" id="sidebar">
    <div class="logo"><a href="#">Admin</a></div>
    <div class="nav-links">
        <a href="./adminDashboard.php"><i class='bx  bxs-dashboard-alt'  ></i> Dashboard</a>
        <a href="./adminProduct.php"><i class='bx  bxs-pie-chart-alt-2'  ></i> Products</a>
        <a href="./adminOrder.php"><i class='bx  bxs-cart'  ></i> Orders</a>
        <a href="./adminCustomer.php" class="active"><i class='bx  bxs-user-check'  ></i> Customers</a>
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
        <h2>Top 10 Customers – Most Orders</h2>
        <form method="post" class="logout">
            <button type="submit" name="logout">Log Out</button>
        </form>
    </div>

    <div class="chart-box">
        <?php if (empty($labels)): ?>
            <p class="no-data">No customer order data available yet.</p>
        <?php else: ?>
            <canvas id="topCustomersChart" height="140"></canvas>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('toggleBtn');
    const main = document.getElementById('main');
    toggleBtn.addEventListener('click', () => {
        sidebar.classList.toggle('hidden');
        main.classList.toggle('expanded');
    });

    const labels = <?= json_encode($labels) ?>;
    const data = <?= json_encode($data) ?>;

    if (labels.length > 0 && data.length > 0) {
        const ctx = document.getElementById('topCustomersChart').getContext('2d');

        // Create crimson gradient like dashboard
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(220,20,60,0.9)');
        gradient.addColorStop(1, 'rgba(255,99,132,0.5)');

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Total Quantity Ordered',
                    data: data,
                    backgroundColor: gradient,
                    borderColor: 'rgba(220,20,60,1)',
                    borderWidth: 1.2,
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    title: {
                        display: true,
                        text: 'Top 10 Customers by Total Items Ordered',
                        color: '#333',
                        font: { size: 18, weight: 'bold' }
                    }
                },
                scales: {
                    x: {
                        ticks: { color: '#333', font: { size: 12 } },
                        grid: { color: 'rgba(0,0,0,0.05)' }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { color: '#333', precision: 0, font: { size: 12 } },
                        grid: { color: 'rgba(0,0,0,0.08)' }
                    }
                }
            }
        });
    }
});
</script>
</body>
</html>
