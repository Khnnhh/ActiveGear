<?php
session_start();
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}

require_once '../config/db.php';

$id = $_GET['id'] ?? null;

if ($id) {
    // Lấy tên ảnh để xóa file
    $stmt = $conn->prepare("SELECT image FROM banners WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $banner = $res->fetch_assoc();
    
    // Xóa khỏi cơ sở dữ liệu
    $stmt = $conn->prepare("DELETE FROM banners WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
    // Xóa file ảnh
    if ($banner && !empty($banner['image'])) {
    $file_path = "../" . $banner['image'];
    if (file_exists($file_path)) {
    unlink($file_path);
    }
    }
    echo "<script>alert('Xóa banner thành công!'); window.location.href='banners.php';</script>";
    } else {
    echo "<script>alert('Lỗi khi xóa: " . $conn->error . "'); window.location.href='banners.php';</script>";
    }
} else {
    header('Location: banners.php');
}
?>