<?php
session_start();
include '../conn.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT id, password FROM user_info WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $db_pass);
        $stmt->fetch();

        if ($password === $db_pass) {
            $_SESSION['user_id'] = $id;
            $_SESSION['username'] = $username;
            echo "<script>alert('Welcome Back!'); window.location='./userDashboard.php';</script>";
            exit;
        } else {
            header("Location: ./userDashboard.php");
            $error = 'Incorrect Username or password';
        }
    } else {
        echo "<script>alert('User not found!'); window.history.back();</>";
    }

    $stmt->close();
}
?>
