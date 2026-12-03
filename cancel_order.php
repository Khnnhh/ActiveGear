<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php?page=login");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

$order_code = $_POST['order_code'] ?? '';
$user_id = $_SESSION['user']['id'];

if (empty($order_code)) {
    echo "<script>alert('Mã đơn hàng không hợp lệ!'); window.history.back();</script>";
    exit;
}

// 1. Check Order Logic
$stmt = $conn->prepare("SELECT id, status FROM orders WHERE order_code = ? AND user_id = ?");
$stmt->bind_param("si", $order_code, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    echo "<script>alert('Đơn hàng không tồn tại!'); window.history.back();</script>";
    exit;
}

// Allow cancellation only if pending or confirmed
$allowed_statuses = ['pending', 'confirmed']; 

if (!in_array($order['status'], $allowed_statuses)) {
    echo "<script>alert('Đơn hàng không thể hủy ở trạng thái này!'); window.history.back();</script>";
    exit;
}

// 2. Process Cancellation
// a. Restore Stock
$items_sql = "SELECT id, product_size_id, quantity, product_name, product_size, product_color FROM order_items WHERE order_id = ?";
$stmt_items = $conn->prepare($items_sql);
$stmt_items->bind_param("i", $order['id']);
$stmt_items->execute();
$items_res = $stmt_items->get_result();

while ($item = $items_res->fetch_assoc()) {
    $qty = $item['quantity'];
    $sid = $item['product_size_id'];
    
    // 1. Thử cập nhật trực tiếp theo ID
    $stmt_restore = $conn->prepare("UPDATE product_sizes SET stock = stock + ? WHERE id = ?");
    $stmt_restore->bind_param("ii", $qty, $sid);
    $stmt_restore->execute();
    
    // 2. Fallback nếu ID không tồn tại
    if ($stmt_restore->affected_rows == 0) {
    $get_pid = $conn->query("SELECT id FROM products WHERE name = '" . $conn->real_escape_string($item['product_name']) . "' LIMIT 1")->fetch_assoc();
    if ($get_pid) {
    $pid = $get_pid['id'];
    $size = $item['product_size'];
    $color = $item['product_color'];
    
    // Handle color matching (NULL vs Empty String)
    $color_condition = "color = '$color'";
    if (empty($color)) {
    $color_condition = "(color IS NULL OR color = '')";
    } else {
    $color_condition = "color = '" . $conn->real_escape_string($color) . "'";
    }

    $size_escaped = $conn->real_escape_string($size);
    $conn->query("UPDATE product_sizes SET stock = stock + $qty WHERE product_id = $pid AND size = '$size_escaped' AND $color_condition");
    }
    }
}

// b. Update Order Status
$stmt_update = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
$stmt_update->bind_param("i", $order['id']);

if ($stmt_update->execute()) {
    header("Location: ../index.php?page=order_detail&code=$order_code&msg=cancelled_success");
} else {
    echo "Lỗi: " . $conn->error;
}
?>
