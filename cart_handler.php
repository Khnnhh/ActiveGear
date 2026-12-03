<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php?page=login");
    exit();
}

$user_id = $_SESSION['user']['id'];
$product_size_id = 0;
$quantity = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['product_size_id'])) {
        $product_size_id = intval($_POST['product_size_id']);
    }
    if (isset($_POST['quantity'])) {
        $quantity = intval($_POST['quantity']);
    }
} elseif (isset($_GET['size_id'])) {
    $product_size_id = intval($_GET['size_id']);
}

if ($product_size_id <= 0) {
    header("Location: ../index.php?page=home&error=Chưa chọn kích thước sản phẩm");
    exit();
}

// Kiểm tra size có tồn tại không
$check_size = $conn->query("SELECT id, product_id, stock FROM product_sizes WHERE id = $product_size_id");
if (!$check_size || $check_size->num_rows === 0) {
    header("Location: ../index.php?page=home&error=Sản phẩm không tồn tại");
    exit();
}
$size_row = $check_size->fetch_assoc();

// Kiểm tra sản phẩm có trong giỏ hàng chưa
$check_cart = "SELECT id, quantity FROM cart_items WHERE user_id = $user_id AND product_size_id = $product_size_id";
$check_res = $conn->query($check_cart);

if ($check_res && $check_res->num_rows > 0) {
    $row = $check_res->fetch_assoc();
    $new_qty = $row['quantity'] + $quantity;

    // Kiểm tra tồn kho
    if ($new_qty > $size_row['stock']) {
        $new_qty = $size_row['stock'];
    }

    $update_sql = "UPDATE cart_items SET quantity = $new_qty WHERE id = {$row['id']}";
    if ($conn->query($update_sql)) {
        // Trừ tồn kho
        $conn->query("UPDATE product_sizes SET stock = stock - $quantity WHERE id = $product_size_id");
    }
} else {
    // Kiểm tra tồn kho
    if ($quantity > $size_row['stock']) {
        $quantity = $size_row['stock'];
    }

    if ($quantity > 0) {
        $insert_sql = "INSERT INTO cart_items (user_id, product_size_id, quantity) 
                       VALUES ($user_id, $product_size_id, $quantity)";
        if ($conn->query($insert_sql)) {
            // Trừ tồn kho
            $conn->query("UPDATE product_sizes SET stock = stock - $quantity WHERE id = $product_size_id");
        }
    }
}

// Cập nhật lại số lượng hiển thị giỏ hàng
$count_sql = "SELECT SUM(quantity) AS total FROM cart_items WHERE user_id = $user_id";
$count_res = $conn->query($count_sql);
$count_row = $count_res->fetch_assoc();
$_SESSION['cart_count'] = (int)$count_row['total'];

if (isset($_POST['ajax'])) {
    // Lấy tồn kho mới nhất để gửi về client
    $new_stock_res = $conn->query("SELECT stock FROM product_sizes WHERE id = $product_size_id");
    $new_stock = 0;
    if ($new_stock_res && $row_s = $new_stock_res->fetch_assoc()) {
        $new_stock = (int)$row_s['stock'];
    }

    echo json_encode([
        'success' => true,
        'message' => 'Đã thêm vào giỏ hàng',
        'cart_count' => $_SESSION['cart_count'],
        'new_stock' => $new_stock
    ]);
    exit();
}

header("Location: ../index.php?page=cart");
exit();
?>