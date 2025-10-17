<?php
session_start();
require '../conn.php';

// 1️⃣ Protect Page
if (!isset($_SESSION['admin_id'])) {
    header("Location: ./adminLogin.php");
    exit;
}

// 2️⃣ Logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: ./adminLogin.php");
    exit;
}

// 3️⃣ Date Filters
$start = $_GET['start'] ?? date('Y-m-01');  // default = 1st of this month
$end   = $_GET['end']   ?? date('Y-m-d');   // default = today
$startDate = date('Y-m-d 00:00:00', strtotime($start));
$endDate   = date('Y-m-d 23:59:59', strtotime($end));

// 4️⃣ Handle CSV Export
if (isset($_GET['action']) && $_GET['action'] === 'export') {
    $filename = "Sales_Report_{$start}_to_{$end}.csv";

    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    $output = fopen('php://output', 'w');

    fputcsv($output, ['Report Summary']);
    fputcsv($output, []);
    fputcsv($output, ['Metric', 'Value']);

    // Total Sales
    $stmt = $conn->prepare("SELECT SUM(price) AS total_sales FROM user_order WHERE create_at BETWEEN ? AND ?");
    $stmt->bind_param('ss', $startDate, $endDate);
    $stmt->execute();
    $totalSales = $stmt->get_result()->fetch_assoc()['total_sales'] ?? 0;
    $stmt->close();

    // Total Orders
    $stmt = $conn->prepare("SELECT COUNT(*) AS total_orders FROM user_order WHERE create_at BETWEEN ? AND ?");
    $stmt->bind_param('ss', $startDate, $endDate);
    $stmt->execute();
    $totalOrders = $stmt->get_result()->fetch_assoc()['total_orders'] ?? 0;
    $stmt->close();

    // Unique Customers
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT user_id) AS total_customers FROM user_order WHERE create_at BETWEEN ? AND ?");
    $stmt->bind_param('ss', $startDate, $endDate);
    $stmt->execute();
    $totalCustomers = $stmt->get_result()->fetch_assoc()['total_customers'] ?? 0;
    $stmt->close();

    // Write summary
    fputcsv($output, ['Total Sales (₱)', number_format($totalSales, 2)]);
    fputcsv($output, ['Total Orders', $totalOrders]);
    fputcsv($output, ['Unique Customers', $totalCustomers]);
    fputcsv($output, []);

    // Top Products
    fputcsv($output, ['Top Selling Products']);
    fputcsv($output, ['Product Name', 'Quantity Sold']);

    $sql = "SELECT p.name AS name, SUM(o.quantity) AS qty_sold
            FROM user_order o
            JOIN admin_products p ON o.product_id = p.id
            WHERE o.create_at BETWEEN ? AND ?
            GROUP BY p.id
            ORDER BY qty_sold DESC
            LIMIT 10";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ss', $startDate, $endDate);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [$row['name'], $row['qty_sold']]);
        }
    } else {
        fputcsv($output, ['No products found', '']);
    }

    fclose($output);
    exit;
}

// 5️⃣ Display Report Dashboard (Normal Page View)
$stmt = $conn->prepare("SELECT SUM(price) AS total_sales FROM user_order WHERE create_at BETWEEN ? AND ?");
$stmt->bind_param('ss', $startDate, $endDate);
$stmt->execute();
$totalSales = $stmt->get_result()->fetch_assoc()['total_sales'] ?? 0;
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) AS total_orders FROM user_order WHERE create_at BETWEEN ? AND ?");
$stmt->bind_param('ss', $startDate, $endDate);
$stmt->execute();
$totalOrders = $stmt->get_result()->fetch_assoc()['total_orders'] ?? 0;
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(DISTINCT user_id) AS total_customers FROM user_order WHERE create_at BETWEEN ? AND ?");
$stmt->bind_param('ss', $startDate, $endDate);
$stmt->execute();
$totalCustomers = $stmt->get_result()->fetch_assoc()['total_customers'] ?? 0;
$stmt->close();

$sql = "SELECT p.name AS name, SUM(o.quantity) AS qty_sold
        FROM user_order o
        JOIN admin_products p ON o.product_id = p.id
        WHERE o.create_at BETWEEN ? AND ?
        GROUP BY p.id
        ORDER BY qty_sold DESC
        LIMIT 5";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ss', $startDate, $endDate);
$stmt->execute();
$topProducts = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Reports</title>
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
.logout button{background:crimson;color:white;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;font-weight:bold;}
@media(max-width:768px){.toggle-btn{display:block;}.sidebar{transform:translateX(-100%);}.main{margin-left:0;}}
.toggle-btn{display:none;background:crimson;border:none;color:white;font-size:26px;padding:6px 12px;border-radius:4px;cursor:pointer;}
.report-filters{display:flex;gap:1rem;align-items:center;margin-bottom:1rem;flex-wrap:wrap;}
.report-filters input[type=date]{padding:.4rem .6rem;}
.report-filters button{padding:.4rem .8rem;border:none;background:crimson;color:white;border-radius:4px;cursor:pointer;}
.metrics{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:2rem;}
.metric-card{background:white;border-radius:12px;box-shadow:0 4px 12px rgba(192,21,21,0.12);padding:25px 20px;text-align:center;cursor:pointer;transition:transform 0.2s ease,box-shadow 0.2s ease;}
.metric-card:hover{transform:translateY(-5px);}
.metric-card h3{margin:.3rem 0;font-size:1.5rem;color:#2c3e50;}
.metric-card span{color:#555;}
.top-products table{width:100%;border-collapse:collapse;background:white;border-radius:10px;overflow:hidden;box-shadow:0 4px 10px rgba(0,0,0,0.1);}
.top-products th,.top-products td{padding:.6rem 0.8rem;border-bottom:1px solid #ddd;text-align:left;}
.top-products th{background:crimson;color:white;}
.export-btn{background:#007bff;color:#fff;padding:.5rem 1rem;border:none;border-radius:5px;cursor:pointer}
</style>
</head>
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
        <a href="./adminReport.php" class="active"><i class='bx  bxs-report'  ></i> Reports</a>
        <a href="./adminUser.php"><i class='bx  bxs-user'  ></i> Users</a>
        <a href="./adminSetting.php"><i class='bx  bxs-cog'  ></i> Settings</a>
    </div>
</nav>

<div class="main" id="main">
  <div class="header">
    <button class="toggle-btn" id="toggleBtn">&#9776;</button>
    <h2>Reports</h2>
    <form method="post" class="logout">
        <button type="submit" name="logout">Log Out</button>
    </form>
  </div>

  <div class="content">
    <!-- Filters -->
    <form class="report-filters" method="get">
      <label>Start:
        <input type="date" name="start" value="<?= htmlspecialchars($start) ?>">
      </label>
      <label>End:
        <input type="date" name="end" value="<?= htmlspecialchars($end) ?>">
      </label>
      <button type="submit">Filter</button>
      <button type="button" class="export-btn" id="exportCsv">Export CSV</button>
    </form>

    <!-- Metrics -->
    <div class="metrics">
      <div class="metric-card"><span>Total Sales</span><h3>₱<?= number_format($totalSales, 2) ?></h3></div>
      <div class="metric-card"><span>Total Orders</span><h3><?= (int)$totalOrders ?></h3></div>
      <div class="metric-card"><span>Unique Customers</span><h3><?= (int)$totalCustomers ?></h3></div>
    </div>

    <!-- Top Products -->
    <div class="top-products">
      <h3>Top Selling Products</h3>
      <table>
        <thead><tr><th>Product</th><th>Quantity Sold</th></tr></thead>
        <tbody>
          <?php if ($topProducts->num_rows > 0): ?>
            <?php while($row = $topProducts->fetch_assoc()): ?>
              <tr>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= (int)$row['qty_sold'] ?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
              <tr><td colspan="2" style="text-align:center;color:#777;">No sales data for this period.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
document.getElementById('toggleBtn').addEventListener('click',()=>{
  document.getElementById('sidebar').classList.toggle('hidden');
  document.getElementById('main').classList.toggle('expanded');
});
document.getElementById('exportCsv').addEventListener('click',()=>{
  const params = new URLSearchParams(window.location.search);
  params.set('action','export');
  window.location.href = 'export.php?' + params.toString();
});
</script>
</body>
</html>
