<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}

// Lấy ID 
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    // Chuyển trạng thái sang ngừng bán (status = 0)
    $sql = "UPDATE products SET status = 0 WHERE id = $id";

    if ($conn->query($sql)) {
        if ($conn->affected_rows > 0) {
            $_SESSION['success_message'] = "Sản phẩm #$id đã được chuyển sang ngừng bán.";
        }
        else {
            $_SESSION['error_message'] = "Không tìm thấy sản phẩm hoặc sản phẩm đã ngừng bán rồi.";
        }
    }
    else {
        $_SESSION['error_message'] = "Lỗi hệ thống: " . $conn->error;
    }
}
else {
    $_SESSION['error_message'] = "ID sản phẩm không hợp lệ.";
}

header("Location: products.php");
exit();
?>