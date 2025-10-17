<?php
session_start();
include '../conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $fname     = trim($_POST['fname']);
    $lname     = trim($_POST['lname']);
    $birthdate = trim($_POST['birthdate']);
    $age       = trim($_POST['age']);
    $username  = trim($_POST['username']);
    $password  = trim($_POST['password']);
    $confirm   = trim($_POST['confirm_password']);

    // Check password match
    if ($password !== $confirm) {
        echo "<script>alert('Passwords do not match!'); window.history.back();</script>";
        exit;
    }

    // Check if username exists
    $check = $conn->prepare("SELECT id FROM user_info WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        echo "<script>alert('Username already taken!'); window.history.back();</script>";
        exit;
    }

    $check->close();

    // Insert user (plain text password)
    $stmt = $conn->prepare("INSERT INTO user_info (first_name, last_name, birthDate, age, username, password) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssiss", $fname, $lname, $birthdate, $age, $username, $password);

    if ($stmt->execute()) {
        $_SESSION['user_id'] = $stmt->insert_id;
        $_SESSION['username'] = $username;
        echo "<script>alert('Registration successful!'); window.location='./userDashboard.php';</script>";
    } else {
        echo "<script>alert('Registration failed!'); window.history.back();</script>";
    }

    $stmt->close();
}
?>
