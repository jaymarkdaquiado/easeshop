<?php
require '../conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['supplier_id'] ?? '');
    $name = trim($_POST['supplier_name']);
    $email = trim($_POST['email']);
    $contact = trim($_POST['contact']);
    $address = trim($_POST['address']);

    if ($id) {
        $stmt = $conn->prepare("UPDATE admin_suppliers SET name=?, email=?, contact=?, address=? WHERE id=?");
        $stmt->bind_param("ssssi", $name, $email, $contact, $address, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO admin_suppliers (name, email, contact, address, date_added) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssss", $name, $email, $contact, $address);
    }

    $stmt->execute();
    header("Location: ./adminSupplier.php");
    exit;
}
?>
