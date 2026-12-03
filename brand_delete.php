<?php
require_once '../config/db.php';

$id = $_GET['id'] ?? null;

if ($id) {
    // Soft delete: update status to 0
    $stmt = $conn->prepare("UPDATE brands SET status = 0 WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
    header("Location: brands.php");
    } else {
    echo "Lỗi khi cập nhật trạng thái: " . $conn->error;
    }
} else {
    header("Location: brands.php");
}
?>