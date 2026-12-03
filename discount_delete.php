<?php
require_once '../config/db.php';

$id = $_GET['id'] ?? null;

if ($id) {
    $stmt = $conn->prepare("UPDATE discounts SET active = 0 WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        session_start();
        $_SESSION['success_message'] = "Mã giảm giá #$id đã được chuyển sang trạng thái ngừng dùng.";
        header("Location: discounts.php");
    } else {
        echo "Lỗi khi cập nhật: " . $conn->error;
    }
} else {
    header("Location: discounts.php");
}
?>