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
//Add Product
if (isset($_POST['add'])) {
    $name        = trim($_POST['name']);
    $category    = trim($_POST['category']);
    $description = trim($_POST['description']);
    $price       = trim($_POST['price']);
    $stocks      = (int)$_POST['stocks'];

    if (!empty($_FILES['file']['name'])) {
        $fileName   = basename($_FILES['file']['name']);
        $targetDir  = "../images/";
        $targetFile = $targetDir . $fileName;
        $dbPath     = "images/" . $fileName;

        if (move_uploaded_file($_FILES['file']['tmp_name'], $targetFile)) {
            $stmt = $conn->prepare(
                "INSERT INTO admin_products (picture, name, category, description, price, stocks)
                 VALUES (?,?,?,?,?,?)"
            );
            $stmt->bind_param(
                "sssssi",
                $dbPath,
                $name,
                $category,
                $description,
                $price,
                $stocks
            );
            $stmt->execute();
            header("Location: ./adminProduct.php");
            exit;
        } else {
            $uploadError = "Error uploading file.";
        }
    } else {
        $uploadError = "Please choose a file.";
    }
}
//Update Product
$editData = null;
if (isset($_POST['update'])) {
    $id          = (int)$_POST['id'];
    $name        = trim($_POST['name']);
    $category    = trim($_POST['category']);
    $description = trim($_POST['description']);
    $price       = trim($_POST['price']);
    $stocks      = (int)$_POST['stocks'];

    // Fetch old picture path first
    $old = $conn->prepare("SELECT picture FROM admin_products WHERE id=?");
    $old->bind_param("i", $id);
    $old->execute();
    $oldPic = $old->get_result()->fetch_assoc()['picture'] ?? '';
    $picturePath = $oldPic;

    // If a new file was uploaded, replace
    if (!empty($_FILES['file']['name'])) {
        $fileName   = basename($_FILES['file']['name']);
        $targetDir  = "../images/";
        $targetFile = $targetDir . $fileName;
        if (move_uploaded_file($_FILES['file']['tmp_name'], $targetFile)) {
            $picturePath = "images/" . $fileName;
        }
    }

    $stmt = $conn->prepare(
        "UPDATE admin_products
         SET picture=?, name=?, category=?, description=?, price=?, stocks=?
         WHERE id=?"
    );
    $stmt->bind_param(
        "sssssii",
        $picturePath,
        $name,
        $category,
        $description,
        $price,
        $stocks,
        $id
    );
    $stmt->execute();
    header("Location: ./adminProduct.php");
    exit;
}
//Delete Product
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM admin_products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: ./adminProduct.php");
    exit;
}
//Edit Fetch
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM admin_products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
}
//Fetch All Products
$result = $conn->query(
    "SELECT id, picture, category, name, description, price, stocks, date_added
     FROM admin_products
     ORDER BY id DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Products</title>
<link rel="icon" href="../logo.png">
<link href='https://cdn.boxicons.com/fonts/basic/boxicons.min.css' rel='stylesheet'>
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
.toggle-btn{display:none;background:crimson;border:none;color:white;font-size:26px;padding:6px 12px;border-radius:4px;cursor:pointer;}
.logout button{background:crimson;color:white;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;font-weight:bold;}
.logout button:hover{background:#e64500;}
.table-containers {overflow-x: auto;overflow-y: auto;max-height: 550px;border: 1px solid #ccc;margin: 1.2rem auto;}
table {width: 100%;border-collapse: collapse;}
th,td{padding:12px 10px;text-align:left;border-bottom:1px solid #ddd;}
th{background:#ffddb8; position: relative; width: 400px;}
.img-thumb{width:60px;height:60px;object-fit:cover;border-radius:6px;}
.action-btn{padding:6px 10px;border:none;border-radius:3px;cursor:pointer;color:white;font-size:0.9rem;}
.edit{background:#28a745;}
.delete{background:crimson;}
.action-btn:hover{opacity:0.85;}
@media(max-width:768px){
.toggle-btn{display:block;}
.sidebar{transform:translateX(-100%);}
.main{margin-left:0;}
.action-btn button{display: flex;}
}

.form-container{background:white;padding:25px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.12);margin-bottom:30px; width: 50%;}
.form-container input{width:100%;padding:12px;margin:10px 0;border:1px solid #ccc;border-radius:6px;}
.form-container button{background:crimson;color:white;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;font-weight:bold;}
</style>
</head>
<body>
<nav class="sidebar" id="sidebar">
    <div class="logo"><a href="#">Admin</a></div>
    <div class="nav-links">
        <a href="./adminDashboard.php"><i class='bx  bxs-dashboard-alt'  ></i> Dashboard</a>
        <a href="./adminProduct.php" class="active"><i class='bx  bxs-pie-chart-alt-2'  ></i> Products</a>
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
        <h2>Product Management</h2>
        <form method="post" class="logout">
            <button type="submit" name="logout">Log Out</button>
        </form>
    </div>
    <div class="form-container">
        <h3><?= $editData ? 'Edit Product #'.htmlspecialchars($editData['id']) : 'Add New Product' ?></h3>
        <?php if (!empty($uploadError)) echo "<p style='color:red;'>$uploadError</p>"; ?>
        <form method="post" enctype="multipart/form-data">
            <?php if ($editData): ?>
                <input type="hidden" name="id" value="<?= $editData['id'] ?>">
            <?php endif; ?>

            <?php if ($editData && !empty($editData['picture'])): ?>
                <div>
                    <p>Current Image:</p>
                    <img src="../<?= htmlspecialchars($editData['picture']) ?>"
                         alt="Current Image" class="img-thumb">
                </div>
            <?php endif; ?>
            
            <label>Product Picture:</label>
            <input type="file" name="file" <?= $editData ? '' : 'required' ?>>
            <label>Product Name:</label>
            <input type="text" name="name" placeholder="Product Name"
                   value="<?= htmlspecialchars($editData['name'] ?? '') ?>" required>
            <input type="text" name="category" placeholder="Category"
                   value="<?= htmlspecialchars($editData['category'] ?? '') ?>" required>
            <input type="text" name="description" placeholder="Description"
                   value="<?= htmlspecialchars($editData['description'] ?? '') ?>" required>
            <input type="text" name="price" placeholder="Price"
                   value="<?= htmlspecialchars($editData['price'] ?? '') ?>" required>
            <input type="number" name="stocks" placeholder="Stock"
                   value="<?= htmlspecialchars($editData['stocks'] ?? '') ?>" required>
            <button type="submit" name="<?= $editData ? 'update' : 'add' ?>">
                <?= $editData ? 'Update' : 'Add' ?> Product
            </button>
        </form>
    </div>
    <div class="table-containers">
        <table>
            <thead>
                <tr>
                    <th>Picture</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Price</th>
                    <th>Stocks</th>
                    <th>Date Added</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <?php if (!empty($row['picture'])): ?>
                            <img src="../<?= htmlspecialchars($row['picture']) ?>"
                                 class="img-thumb" alt="">
                        <?php else: ?>
                            No Image
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['category']) ?></td>
                    <td><?= htmlspecialchars($row['description']) ?></td>
                    <td><?= htmlspecialchars($row['price']) ?></td>
                    <td><?= htmlspecialchars($row['stocks']) ?></td>
                    <td><?= htmlspecialchars($row['date_added']) ?></td>
                    <td>
                        <button class="action-btn edit"
                            onclick="window.location.href='./adminProduct.php?edit=<?= $row['id'] ?>'">Edit</button>
                        <button class="action-btn delete"
                            onclick="if(confirm('Delete this product?')) location.href='./adminProduct.php?delete=<?= $row['id'] ?>'">Delete</button>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="8">No products found.</td></tr>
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
