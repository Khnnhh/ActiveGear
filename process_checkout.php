<?php
// Bắt đầu hoặc tiếp tục session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Kết nối cơ sở dữ liệu
require_once "../config/db.php";

// Kiểm tra quyền: Người dùng phải đăng nhập và phương thức gửi phải là POST mới được xử lý
if (!isset($_SESSION['user']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// --- BƯỚC 1: LẤY VÀ LÀM SẠCH DỮ LIỆU TỪ FORM (Sanitize) ---
$full_name = trim($_POST['full_name']);
$email = trim($_POST['email']);
$phone = trim($_POST['phone']);
$address = trim($_POST['address']);
$note = trim($_POST['note']);
$payment_method = $_POST['payment_method'] ?? 'cod'; // Mặc định là COD nếu không chọn

// Kiểm tra các thông tin bắt buộc
if (empty($full_name) || empty($phone) || empty($address)) {
    echo "<script>alert('Vui lòng điền đầy đủ thông tin giao hàng!'); window.history.back();</script>";
    exit;
}

// --- BƯỚC 2: TÍNH TOÁN LẠI TỔNG TIỀN TỪ GIỎ HÀNG (Security Check) ---
// Việc tính lại ở Server giúp ngăn chặn các hành vi can thiệp giá từ Front-end
$cart_sql = "SELECT ci.product_size_id, ci.quantity, p.name, p.price, ps.size, ps.color,
    p.discount_percent, p.discount_start_date, p.discount_end_date
    FROM cart_items ci
    JOIN product_sizes ps ON ci.product_size_id = ps.id
    JOIN products p ON ps.product_id = p.id
    WHERE ci.user_id = $user_id";
$cart_result = $conn->query($cart_sql);

if (!$cart_result || $cart_result->num_rows == 0) {
    echo "<script>alert('Giỏ hàng trống!'); window.location.href='../index.php?page=cart';</script>";
    exit;
}

$total_amount = 0;
$order_items_data = [];

while ($row = $cart_result->fetch_assoc()) {
    $unit_price = $row['price'];
    
    // Áp dụng giảm giá sản phẩm (Saled Price)
    $d_percent = $row['discount_percent'] ?? 0;
    $now = time();
    $d_start_valid = empty($row['discount_start_date']) || strtotime($row['discount_start_date']) <= $now;
    $d_end_valid = empty($row['discount_end_date']) || strtotime($row['discount_end_date']) >= $now;
    
    if ($d_percent > 0 && $d_start_valid && $d_end_valid) {
    $unit_price = $row['price'] * (1 - $d_percent / 100);
    }

    $subtotal = $unit_price * $row['quantity'];
    $total_amount += $subtotal;
    
    // Lưu tạm thông tin sản phẩm để chèn vào bảng Chi tiết đơn hàng sau này
    $order_items_data[] = [
    'product_size_id' => $row['product_size_id'],
    'product_name' => $row['name'],
    'product_size' => $row['size'],
    'product_color' => $row['color'],
    'quantity' => $row['quantity'],
    'price_at_purchase' => $unit_price
    ];
}

// --- KIỂM TRA MÃ GIẢM GIÁ (VOUCHER) ---
$discount_id = $_SESSION['discount_id'] ?? null;
$discount_val = 0;

if ($discount_id) {
    // 1. Kiểm tra mã tồn tại & hoạt động
    $stmt_d = $conn->prepare("SELECT * FROM discounts WHERE id = ? AND active = 1");
    $stmt_d->bind_param("i", $discount_id);
    $stmt_d->execute();
    $d_row = $stmt_d->get_result()->fetch_assoc();

    if (!$d_row) {
        unset($_SESSION['discount_id'], $_SESSION['discount_code'], $_SESSION['discount_percent'], $_SESSION['discount_fixed'], $_SESSION['max_discount_amount']);
        echo "<script>alert('Mã giảm giá không hợp lệ!'); window.location.href='../index.php?page=cart';</script>";
        exit;
    }

    // 2. Kiểm tra điều kiện thời gian & lượt dùng
    $now_str = date('Y-m-d H:i:s');
    $is_started = empty($d_row['start_date']) || $d_row['start_date'] <= $now_str;
    $is_ended = !empty($d_row['end_date']) && $d_row['end_date'] < $now_str;

    $usage_check_res = $conn->query("SELECT COUNT(*) as count FROM discount_usages WHERE discount_id = $discount_id");
    $current_usage = $usage_check_res->fetch_assoc()['count'];
    $limit_reached = !empty($d_row['usage_limit']) && $current_usage >= $d_row['usage_limit'];

    $user_usage_check = $conn->query("SELECT id FROM discount_usages WHERE discount_id = $discount_id AND user_id = $user_id");

    // 3. Kiểm tra quyền sử dụng theo ĐỐI TƯỢNG (Target Audience) - BẢO MẬT CUỐI
    $is_authorized = false;
    $t_audience = $d_row['target_audience'];

    if ($t_audience === 'all') {
        $is_authorized = true;
    } elseif ($t_audience === 'new') {
        $u_check = $conn->query("SELECT created_at FROM users WHERE id = $user_id")->fetch_assoc();
        if ($u_check && strtotime($u_check['created_at']) >= strtotime('-7 days')) {
            $is_authorized = true;
        }
    } elseif ($t_audience === 'loyal') {
        $o_check = $conn->query("SELECT COUNT(*) as cnt FROM orders WHERE user_id = $user_id AND status = 'completed'")->fetch_assoc();
        if ($o_check && $o_check['cnt'] >= 3) {
            $is_authorized = true;
        }
    }

    if (!$is_started || $is_ended || $limit_reached || ($user_usage_check && $user_usage_check->num_rows > 0) || $total_amount < $d_row['min_order_value'] || !$is_authorized) {
        unset($_SESSION['discount_id'], $_SESSION['discount_code'], $_SESSION['discount_percent'], $_SESSION['discount_fixed'], $_SESSION['max_discount_amount']);
        echo "<script>alert('Điều kiện áp dụng mã giảm giá không còn thỏa mãn!'); window.location.href='../index.php?page=cart';</script>";
        exit;
    }

    // 3. Tính toán giá trị giảm
    if ($d_row['discount_type'] === 'percent') {
        $discount_val = ($total_amount * $d_row['amount']) / 100;
        if ($d_row['max_discount_amount'] > 0 && $discount_val > $d_row['max_discount_amount']) {
            $discount_val = $d_row['max_discount_amount'];
        }
    } else {
        $discount_val = $d_row['amount'];
    }
}

// Tổng tiền cuối cùng sau khi trừ Voucher
$final_total = max(0, $total_amount - $discount_val);

// --- BƯỚC 3: TẠO ĐƠN HÀNG MỚI (INSERT INTO orders) ---
$today = date('dmY');
$order_search = "ORD-$today-%";
$query_check = $conn->prepare("SELECT order_code FROM orders WHERE order_code LIKE ? ORDER BY id DESC LIMIT 1");
$query_check->bind_param("s", $order_search);
$query_check->execute();
$res_check = $query_check->get_result();

$next_number = 1;
if ($res_check && $res_check->num_rows > 0) {
    $last_code = $res_check->fetch_assoc()['order_code'];
    $parts = explode('-', $last_code);
    if (count($parts) === 3) {
    $next_number = (int)$parts[2] + 1;
    }
}
$order_code = "ORD-$today-" . str_pad($next_number, 4, '0', STR_PAD_LEFT);
$status = 'pending'; // Trạng thái mặc định là 'Chờ xử lý'

$stmt = $conn->prepare("INSERT INTO orders (order_code, user_id, total_amount, status, full_name, email, phone, address, note, payment_method, order_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
$stmt->bind_param("sissssssss", $order_code, $user_id, $final_total, $status, $full_name, $email, $phone, $address, $note, $payment_method);

if ($stmt->execute()) {
    $order_id = $conn->insert_id;

    // Lưu lại lịch sử sử dụng mã giảm giá
    if ($discount_id) {
        $conn->query("INSERT INTO discount_usages (discount_id, order_id, user_id) VALUES ($discount_id, $order_id, $user_id)");
    }
    
    // --- BƯỚC 4: LƯU CHI TIẾT SẢN PHẨM ---
    $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_size_id, product_name, product_size, product_color, quantity, price_at_purchase) VALUES (?, ?, ?, ?, ?, ?, ?)");

    foreach ($order_items_data as $item) {
        // Lưu từng sản phẩm vào bảng order_items
        $stmt_item->bind_param("iisssid", $order_id, $item['product_size_id'], $item['product_name'], $item['product_size'], $item['product_color'], $item['quantity'], $item['price_at_purchase']);
        $stmt_item->execute();
    }
    
    // --- BƯỚC 5: DỌN DẸP GIỎ HÀNG VÀ SESSION ---
    $conn->query("DELETE FROM cart_items WHERE user_id = $user_id");
    unset($_SESSION['discount_id'], $_SESSION['discount_code'], $_SESSION['discount_percent'], $_SESSION['discount_fixed'], $_SESSION['max_discount_amount']);

    // --- BƯỚC 6: CHUYỂN HƯỚNG ĐẾN TRANG THÀNH CÔNG ---
    header("Location: ../index.php?page=order_success&code=$order_code");
    
} else {
    echo "Lỗi hệ thống khi tạo đơn hàng: " . $conn->error;
}
?>
