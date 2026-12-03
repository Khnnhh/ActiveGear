<?php
// Bắt đầu session để lấy thông tin người dùng đang đăng nhập
session_start();
// Kết nối cơ sở dữ liệu
require_once "../config/db.php";

// Thiết lập phản hồi trả về định dạng JSON (vì được gọi qua AJAX/Fetch)
header('Content-Type: application/json');

// Kiểm tra quyền: Người dùng phải đăng nhập mới được đánh giá
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Bạn cần đăng nhập để thực hiện chức năng này.']);
    exit;
}

// Chỉ chấp nhận phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ.']);
    exit;
}

// Lấy dữ liệu từ FORM gửi lên
$user_id = $_SESSION['user']['id'];
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0; // ID đơn hàng
$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0; // ID sản phẩm
$rating = isset($_POST['rating']) ? intval($_POST['rating']) : 5; // Số sao (1-5)
$comment = isset($_POST['comment']) ? trim($_POST['comment']) : ''; // Nội dung bình luận

// Kiểm tra tính hợp lệ cơ bản của dữ liệu
if ($order_id <= 0 || $product_id <= 0 || $rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
    exit;
}

// Kiểm tra xem đơn hàng có thuộc về người dùng hiện tại và đã ở trạng thái 'Hoàn thành' chưa
$check_order = "SELECT status FROM orders WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($check_order);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order_result = $stmt->get_result();

if ($order_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Đơn hàng không tồn tại.']);
    exit;
}

$order = $order_result->fetch_assoc();
if ($order['status'] !== 'completed') {
    echo json_encode(['success' => false, 'message' => 'Bạn chỉ có thể đánh giá đơn hàng đã hoàn thành.']);
    exit;
}

// Kiểm tra xem người dùng này đã đánh giá sản phẩm này trong đơn hàng này trước đó chưa (tránh đánh giá nhiều lần)
$check_review = "SELECT id FROM reviews WHERE user_id = ? AND order_id = ? AND product_id = ?";
$stmt = $conn->prepare($check_review);
$stmt->bind_param("iii", $user_id, $order_id, $product_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Bạn đã đánh giá sản phẩm này rồi.']);
    exit;
}

// Thực hiện thêm đánh giá mới vào bảng 'reviews'
$insert_sql = "INSERT INTO reviews (user_id, order_id, product_id, rating, comment) VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($insert_sql);
$stmt->bind_param("iiiis", $user_id, $order_id, $product_id, $rating, $comment);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Đánh giá của bạn đã được gửi thành công.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi lưu đánh giá: ' . $conn->error]);
}

$conn->close();
?>
