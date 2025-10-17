<?php
session_start();
require '../conn.php';

$loggedIn = isset($_SESSION['user_id']);
if (!$loggedIn) {
    header("Location: userDashboard.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];

/* ====== SEARCH & FILTER ====== */
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');

$baseSql = "SELECT o.id,
                   p.name AS product_name,
                   p.price AS price,
                   p.picture AS pic,
                   o.quantity,
                   o.status,
                   o.address,
                   o.contact_number,
                   o.create_at
            FROM user_order o
            JOIN admin_products p ON o.product_id = p.id
            WHERE o.user_id = ?";

$params = [$userId];
$types  = "i";

/* Apply filters dynamically */
if ($search !== '') {
    $baseSql .= " AND (p.name LIKE ? OR o.address LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}
if ($status !== '' && in_array($status, ['Pending', 'Shipped', 'Delivered'])) {
    $baseSql .= " AND o.status = ?";
    $params[] = $status;
    $types .= "s";
}

$baseSql .= " ORDER BY o.create_at DESC";

$stmt = $conn->prepare($baseSql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$orders = $stmt->get_result();

/* ====== UPDATE ORDER ====== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id       = (int)$_POST['id'];
    $quantity = (int)$_POST['quantity'];
    $address  = trim($_POST['address']);
    $cn       = trim($_POST['cn']);

    $stmt = $conn->prepare("UPDATE user_order SET quantity=?, address=?, contact_number=? WHERE id=? AND user_id=?");
    $stmt->bind_param("issii", $quantity, $address, $cn, $id, $userId);
    $stmt->execute();

    header("Location: ./userOrder.php?updated=1");
    exit;
}

/* ====== DELETE ORDER ====== */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM user_order WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $userId);
    $stmt->execute();

    header("Location: ./userOrder.php?deleted=1");
    exit;
}

$email = "techcenter@gmail.com";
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
*{box-sizing:border-box;font-family:Arial,sans-serif;}
body{margin:0;background:#f8f8f8;}
.navbar{display:flex;justify-content:space-between;align-items:center;padding:20px 30px;background:crimson;color:#fff;position:fixed;width:100%;top:0;z-index:100;}
.logo h1{margin:0;font-size:24px;}
.navlinks{display:flex;align-items:center;gap:15px;}
.navlinks a{color:#fff;text-decoration:none;margin:0 8px;font-weight:bold;}
.navlinks i{font-size:20px;}
#logoutBtn{background:black;color:white;border:1px solid black;padding:7px 13px;border-radius:3px;cursor:pointer;}
#logoutBtn:hover{opacity:.85;}
.orders-wrapper{padding:100px 20px;}
h2{text-align:center;color:crimson;}
.search-bar{display:flex;justify-content:center;gap:10px;margin:15px 0;flex-wrap:wrap;}
.search-bar input,
.search-bar select{padding:8px 12px;border:1px solid #ccc;border-radius:5px;font-size:15px;}
.search-bar button{background:crimson;color:white;border:none;padding:8px 16px;border-radius:5px;cursor:pointer;font-weight:bold;}
.search-bar button:hover{background:#a71d2a;}
.table-container{overflow:auto;margin-top:20px;}
table{width:100%;border-collapse:collapse;background:white;border-radius:6px;overflow:hidden;box-shadow:0 4px 10px rgba(0,0,0,0.1);}
th,td{padding:10px;text-align:left;border-bottom:1px solid #ddd;}
th{background:black;color:white;}
td img{border-radius:4px;}
.action-btn{padding:6px 10px;border:none;border-radius:3px;color:white;font-size:.9rem;cursor:pointer;}
.edit{background:#28a745;}
.delete{background:crimson;}
.action-btn:hover{opacity:.8;}
.noOrder{text-align:center;margin-top:60px;color:crimson;}
.modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.6);justify-content:center;align-items:center;z-index:2000;}
.modal{background:white;padding:25px;border-radius:8px;width:90%;max-width:400px;animation:fadeIn .3s;position:relative;}
@keyframes fadeIn{from{opacity:0;transform:scale(.95);}to{opacity:1;transform:scale(1);} }
.modal h1{text-align:center;color:crimson;margin-bottom:15px;}
.modal label{display:block;margin-bottom:5px;}
.modal input{width:100%;padding:8px;margin-bottom:10px;border:1px solid #ccc;border-radius:5px;}
.modal button{width:100%;padding:10px;background:crimson;border:none;border-radius:5px;color:white;font-weight:bold;cursor:pointer;}
.modal button:hover{background:#a71d2a;}
.close-modal{position:absolute;top:10px;right:15px;font-size:20px;cursor:pointer;color:#666;}
.alert{text-align:center;color:#555;margin-top:10px;}
.alert strong{color:crimson;}
</style>
</head>
<body>

<div class="navbar">
  <div class="logo"><h1>Ease Shop PH</h1></div>
  <div class="navlinks" id="links">
    <a href="./userDashboard.php"><i class='bx bxs-home'></i></a>
    <a href="./userAbout.php"><i class='bx bxs-checklist'></i></a>
    <a href="./userContact.php"><i class='bx bxs-phone'></i></a>
    <a href="./userNotif.php"><i class='bx bxs-bell'></i></a>
    <a href="./userOrder.php"><i class='bx bxs-cart'></i></a>
    <a href="./userCart.php"><i class='bx bxs-backpack-star'></i></a>
    <a href="./userAccount.php"><i class='bx bxs-user'></i></a>
    <form method="post" action="./logoutForm.php" style="display:inline;">
      <button id="logoutBtn">Logout</button>
    </form>
  </div>
</div>

<div class="orders-wrapper">

  <!-- Search + Filter -->
  <form method="get" class="search-bar">
    <input type="text" name="search" placeholder="Search orders..." value="<?= htmlspecialchars($search) ?>">
    <select name="status">
      <option value="">All Status</option>
      <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
      <option value="Shipped" <?= $status === 'Shipped' ? 'selected' : '' ?>>Shipped</option>
      <option value="Delivered" <?= $status === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
    </select>
    <button type="submit">Search</button>
  </form>

  <?php if ($orders && $orders->num_rows > 0): ?>
  <div class="table-container">
    <table>
      <thead>
        <tr>
          <th>Product</th>
          <th>Picture</th>
          <th>Price (₱)</th>
          <th>Quantity</th>
          <th>Status</th>
          <th>Address</th>
          <th>Contact</th>
          <th>Date</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php while($row = $orders->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['product_name']) ?></td>
          <td><img src="../<?= htmlspecialchars($row['pic']) ?>" height="45"></td>
          <td><?= htmlspecialchars($row['price']) ?></td>
          <td><?= (int)$row['quantity'] ?></td>
          <td><?= htmlspecialchars($row['status']) ?></td>
          <td><?= htmlspecialchars($row['address']) ?></td>
          <td><?= htmlspecialchars($row['contact_number']) ?></td>
          <td><?= htmlspecialchars($row['create_at']) ?></td>
          <td>
            <button class="action-btn edit"
              data-id="<?= $row['id'] ?>"
              data-quantity="<?= $row['quantity'] ?>"
              data-address="<?= htmlspecialchars($row['address']) ?>"
              data-cn="<?= htmlspecialchars($row['contact_number']) ?>">Edit</button>
            <button class="action-btn delete"
              onclick="if(confirm('Delete this order?')) location.href='?delete=<?= $row['id'] ?>'">Delete</button>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <div class="alert">
    <p>If there’s an issue with your order, please contact us at
      <strong><?= htmlspecialchars($email) ?></strong></p>
  </div>

  <?php else: ?>
    <div class="noOrder">
      <h1>No orders found.</h1>
    </div>
  <?php endif; ?>
</div>

<!-- Modal -->
<div class="modal-overlay" id="orderModal">
  <div class="modal">
    <span class="close-modal" id="closeModal">&times;</span>
    <h1>Edit Order</h1>
    <form method="post">
      <input type="hidden" name="id" id="editId">
      <label>Quantity:</label>
      <input type="number" name="quantity" id="editQty" min="1" required>
      <label>Contact Number:</label>
      <input type="text" name="cn" id="editCn" maxlength="11" required>
      <label>Delivery Address:</label>
      <input type="text" name="address" id="editAddress" required>
      <button type="submit" name="update">Update Order</button>
    </form>
  </div>
</div>

<script>
// Edit Modal
const modal = document.getElementById('orderModal');
const closeModal = document.getElementById('closeModal');

document.querySelectorAll('.edit').forEach(btn => {
  btn.addEventListener('click', () => {
    document.getElementById('editId').value = btn.dataset.id;
    document.getElementById('editQty').value = btn.dataset.quantity;
    document.getElementById('editCn').value = btn.dataset.cn;
    document.getElementById('editAddress').value = btn.dataset.address;
    modal.style.display = 'flex';
  });
});

// Close modal
closeModal.addEventListener('click', () => modal.style.display = 'none');
modal.addEventListener('click', e => {
  if (e.target === modal) modal.style.display = 'none';
});
</script>
</body>
</html>
