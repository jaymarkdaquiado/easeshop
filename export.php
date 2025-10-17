<?php
session_start();
require '../conn.php';

// ✅ Admin authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: ./adminLogin.php");
    exit;
}

// ✅ Date range from GET
$start = $_GET['start'] ?? date('Y-m-01');
$end   = $_GET['end']   ?? date('Y-m-d');

$startDate = date('Y-m-d 00:00:00', strtotime($start));
$endDate   = date('Y-m-d 23:59:59', strtotime($end));

// ✅ File name
$filename = "Sales_Report_{$start}_to_{$end}.csv";

// ✅ Send headers to download CSV
header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=\"$filename\"");

// ✅ Open output
$output = fopen('php://output', 'w');

// ✅ Write header row
fputcsv($output, ['Report Summary']);
fputcsv($output, []);
fputcsv($output, ['Metric', 'Value']);

// ------------------- Summary Data ------------------- //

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

// ✅ Write summary data
fputcsv($output, ['Total Sales (₱)', number_format($totalSales, 2)]);
fputcsv($output, ['Total Orders', $totalOrders]);
fputcsv($output, ['Unique Customers', $totalCustomers]);
fputcsv($output, []);

// ------------------- Top Products ------------------- //
fputcsv($output, ['Top Selling Products']);
fputcsv($output, ['Product Name', 'Quantity Sold']);

$sql = "SELECT p.name AS name, SUM(o.Quantity) AS qty_sold
        FROM user_order o
        JOIN admin_products p ON o.product_id = p.id
        WHERE o.create_at BETWEEN ? AND ?
        GROUP BY p.id
        ORDER BY qty_sold DESC
        LIMIT 5";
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
$stmt->close();

// ------------------- End ------------------- //
fclose($output);
exit;
?>
