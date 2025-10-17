<?php
session_start();
require '../conn.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: ./adminDashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = $conn->prepare("SELECT id, password FROM admin_login WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user   = $result->fetch_assoc();

    // ✅ Plain-text password comparison
    if ($user && $password === $user['password']) {
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['username'] = $username;

        header("Location: ./adminDashboard.php");
        exit;
    } else {
        $error = 'Invalid username or password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login</title>
<link rel="icon" href="../logo.png">
<style>
    body{
        margin:0;
        font-family:Arial,sans-serif;
        background:crimson;
        display:flex;
        justify-content:center;
        align-items:center;
        height:100vh;
    }
    .login-container{
        background:white;
        color:#fff;
        padding:40px 30px;
        border-radius:8px;
        box-shadow:0 4px 10px rgba(0,0,0,0.2);
        width:320px;
        text-align:center;
    }
    h2{margin-top:0;margin-bottom:20px; color: crimson;}
    input[type="text"],
    input[type="password"]{
        width:93%;
        padding:10px;
        margin:10px 0;
        outline: none;
    }
    button{
        background:crimson;
        color:white;
        border:none;
        padding:10px 20px;
        border-radius:4px;
        cursor:pointer;
        margin-top:10px;
        width:100%;
    }
    .error{
        background:crimson;
        color:white;
        padding:6px;
        border-radius:4px;
        margin-bottom:10px;
        font-size:0.9rem;
    }
    .footer-note{
        color: crimson;
        margin-top:18px;
        font-size:0.85rem;
        opacity:0.8;
    }
</style>
</head>
<body>

<div class="login-container">
    <h2>Admin Login</h2>
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
    <div class="footer-note">
        &copy; <?= date('Y') ?> Tech Center Admin
    </div>
</div>

</body>
</html>
