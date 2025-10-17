<?php
session_start();
require '../conn.php';

$loggedIn = isset($_SESSION['admin_id']);
if (!$loggedIn) {
    header("Location: adminLogin.php");
    exit;
}
/* ===== SEARCH & SORT ===== */
$search = trim($_GET['search'] ?? '');
$sort   = trim($_GET['sort'] ?? 'latest');

$orderBy = ($sort === 'oldest') ? 'ASC' : 'DESC';

if ($search !== '') {
    $stmt = $conn->prepare("SELECT * FROM admin_suppliers 
                            WHERE name LIKE CONCAT('%', ?, '%') 
                               OR email LIKE CONCAT('%', ?, '%') 
                               OR contact LIKE CONCAT('%', ?, '%')
                            ORDER BY date_added $orderBy");
    $stmt->bind_param("sss", $search, $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM admin_suppliers ORDER BY date_added $orderBy");
}

if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $conn->query("DELETE FROM admin_suppliers WHERE id = $id");
  header("Location: adminSupplier.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Suppliers</title>
<link rel="icon" href="../logo.png">
<link href='https://cdn.boxicons.com/fonts/basic/boxicons.min.css' rel='stylesheet'>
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

/* ===== SEARCH ===== */
.search-bar {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 15px;
}
.search-bar input {
  padding: 7px;
  width: 220px;
  border-radius: 4px;
  border: 1px solid #ccc;
}
.search-bar button {
  background: crimson;
  border: none;
  color: white;
  padding: 7px 12px;
  border-radius: 4px;
  margin-left: 5px;
  cursor: pointer;
}

  .addBtn {
    background: crimson; color: white; border: none;
    padding: 10px 18px; border-radius: 5px;
    cursor: pointer; font-weight: 600;
  }
  .addBtn:hover { background: #a50023; }

  table {
    width: 100%; border-collapse: collapse; text-align: left;
  }
  th, td {
    padding: 12px 10px; border-bottom: 1px solid #ddd;
  }
  th { background: #ffe1e1;color: #b91c1c;}
  tr:hover { background: #fdf2f2; }

  .action-btn {
    border: none; padding: 6px 12px; margin: 0 3px;
    border-radius: 4px; cursor: pointer; font-size: 14px;
  }
  .edit { background: #007bff; color: white; }
  .delete { background: crimson; color: white; }

  /* MODAL */
  .modal {
    display: none; position: fixed; top: 0; left: 0;
    width: 100%; height: 100%; background: rgba(0,0,0,0.4);
    justify-content: center; align-items: center;
  }
  .modal-content {
    background: white; padding: 25px; border-radius: 8px;
    width: 400px; box-shadow: 0 2px 10px rgba(0,0,0,0.2);
  }
  .modal-content h3 { margin-top: 0; }
  .modal-content input, textarea {
    width: 100%; padding: 8px; margin: 8px 0;
    border: 1px solid #ccc; border-radius: 5px;
  }
  .closeBtn {
    float: right; font-size: 20px; cursor: pointer; color: crimson;
  }
  .saveBtn {
    background: crimson; border: none; padding: 10px 15px;
    color: white; border-radius: 5px; cursor: pointer;
  }
  .saveBtn:hover { background: #a50023; }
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
        <a href="./adminSupplier.php" class="active"><i class='bx  bxs-contact-book'  ></i> Suppliers</a>
        <a href="./adminReport.php"><i class='bx  bxs-report'  ></i> Reports</a>
        <a href="./adminUser.php"><i class='bx  bxs-user'  ></i> Users</a>
        <a href="./adminSetting.php"><i class='bx  bxs-cog'  ></i> Settings</a>
    </div>
</nav>
<div class="main">
    <div class="header">
        <button class="toggle-btn" id="toggleBtn">&#9776;</button>
        <h2>Manage Suppliers</h2>
        <form method="post" class="logout">
            <button type="submit" name="logout">Log Out</button>
        </form>
    </div>
  <div class="container">
  <div class="header">
    <button class="addBtn" id="addSupplierBtn"><i class='bx bx-plus'></i> Add Supplier</button>
  </div>
  <form method="GET" class="search-bar">
    <input type="text" name="search" placeholder="Search supplier, email or contact" value="<?= htmlspecialchars($search) ?>">
    <select name="sort">
      <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Newest First</option>
      <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
    </select>
    <button type="submit"><i class='bx bx-search'></i> Search</button>
    <a href="adminSupplier.php" style="text-decoration:none;">
      <button type="button" style="background:#555;"><i class='bx bx-refresh'></i> Reset</button>
    </a>
  </form>

  <table>
    <thead>
      <tr>
        <th>Supplier Name</th>
        <th>Email</th>
        <th>Contact</th>
        <th>Address</th>
        <th>Date Added</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= htmlspecialchars($row['contact']) ?></td>
            <td><?= htmlspecialchars($row['address']) ?></td>
            <td><?= htmlspecialchars($row['date_added']) ?></td>
            <td>
              <button class="action-btn edit" onclick="openEditModal(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>', '<?= addslashes($row['email']) ?>', '<?= addslashes($row['contact']) ?>', '<?= addslashes($row['address']) ?>')">Edit</button>
              <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this supplier?')">
                <button type="button" class="action-btn delete">Delete</button>
              </a>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="7" style="text-align:center;">No suppliers found</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
</div>

<!-- ADD/EDIT MODAL -->
<div class="modal" id="supplierModal">
  <div class="modal-content">
    <span class="closeBtn" id="closeModal">&times;</span>
    <h3 id="modalTitle">Add Supplier</h3>
    <form method="POST" action="./save.php" id="supplierForm">
      <input type="hidden" name="supplier_id" id="supplierId">
      <input type="text" name="supplier_name" id="supplierName" placeholder="Supplier Name" required>
      <input type="email" name="email" id="email" placeholder="Email" required>
      <input type="text" name="contact" id="contact" placeholder="Contact Number" required>
      <textarea name="address" id="address" placeholder="Address" required></textarea>
      <button type="submit" class="saveBtn">Save</button>
    </form>
  </div>
</div>

<script>
const modal = document.getElementById('supplierModal');
const addBtn = document.getElementById('addSupplierBtn');
const closeModal = document.getElementById('closeModal');
const modalTitle = document.getElementById('modalTitle');
const supplierForm = document.getElementById('supplierForm');

addBtn.onclick = () => {
  modal.style.display = 'flex';
  modalTitle.textContent = "Add Supplier";
  supplierForm.reset();
  document.getElementById('supplierId').value = "";
};

closeModal.onclick = () => modal.style.display = 'none';
window.onclick = e => { if (e.target === modal) modal.style.display = 'none'; };

function openEditModal(id, name, email, contact, address) {
  modal.style.display = 'flex';
  modalTitle.textContent = "Edit Supplier";
  document.getElementById('supplierId').value = id;
  document.getElementById('supplierName').value = name;
  document.getElementById('email').value = email;
  document.getElementById('contact').value = contact;
  document.getElementById('address').value = address;
}
</script>

</body>
</html>
