<?php
// Kết nối database
require_once "../config/db.php";

// Đảm bảo session được khởi tạo
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Chỉ xử lý yêu cầu gửi qua phương thức POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kiểm tra quyền: Người dùng phải đăng nhập mới được cập nhật giỏ hàng
    if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
    }

    $user_id = $_SESSION['user']['id'];
    $product_size_id = intval($_POST['product_size_id']); // ID cụ thể của Size sản phẩm
    $quantity = intval($_POST['quantity']); // Số lượng mới khách hàng mong muốn

    if ($quantity > 0) {
        // --- BUỚC 1: LẤY SỐ LƯỢNG CŨ VÀ KIỂM TRA TỒN KHO ---
        // Lấy số lượng hiện tại trong giỏ hàng
        $cart_check = $conn->query("SELECT quantity FROM cart_items WHERE user_id = $user_id AND product_size_id = $product_size_id");
        $old_qty = 0;
        if ($cart_check && $row_cart = $cart_check->fetch_assoc()) {
            $old_qty = $row_cart['quantity'];
        }

        $stock_stmt = $conn->prepare("SELECT stock FROM product_sizes WHERE id = ?");
        $stock_stmt->bind_param("i", $product_size_id);
        $stock_stmt->execute();
        $stock_res = $stock_stmt->get_result()->fetch_assoc();
        $db_stock = $stock_res['stock'] ?? 0;

        $delta = $quantity - $old_qty;

        // Nếu tăng số lượng, kiểm tra xem kho còn đủ không
        if ($delta > 0 && $delta > $db_stock) {
            echo json_encode([
                'success' => false, 
                'message' => 'Số lượng vượt quá tồn kho hiện có (Còn lại: ' . ($db_stock) . ')'
            ]);
            exit;
        }

        // Cập nhật số lượng mới vào cơ sở dữ liệu
        $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_size_id = ?");
        $stmt->bind_param("iii", $quantity, $user_id, $product_size_id);
        
        if ($stmt->execute()) {
            // Cập nhật tồn kho dựa trên delta
            // Nếu delta > 0: trừ bớt stock. Nếu delta < 0: cộng thêm stock.
            $conn->query("UPDATE product_sizes SET stock = stock - $delta WHERE id = $product_size_id");
        }
    }

    // --- BƯỚC 2: TÍNH TOÁN LẠI TỔNG TIỀN (TOÀN BỘ GIỎ HÀNG) ---
    $sql = "SELECT ci.quantity, p.price, p.discount_percent, p.discount_start_date, p.discount_end_date 
    FROM cart_items ci
    JOIN product_sizes ps ON ci.product_size_id = ps.id
    JOIN products p ON ps.product_id = p.id
    WHERE ci.user_id = $user_id";
    
    $result = $conn->query($sql);
    $total = 0;
    
    while ($row = $result->fetch_assoc()) {
    $price = $row['price'];
    // Áp dụng giảm giá sản phẩm nếu có và còn hiệu lực
    $d_percent = $row['discount_percent'] ?? 0;
    $now = time();
    $valid = ($d_percent > 0) &&
    (empty($row['discount_start_date']) || strtotime($row['discount_start_date']) <= $now) &&
    (empty($row['discount_end_date']) || strtotime($row['discount_end_date']) >= $now);
    
    if ($valid) {
    $price = $price * (1 - $d_percent/100);
    }
    
    $total += $price * $row['quantity'];
    }

    // --- BƯỚC 3: TÍNH TOÀN LẠI THÀNH TIỀN CHO RIÊNG MỤC VỪA CẬP NHẬT (SUBTOTAL) ---
    $item_subtotal = 0;
    $sql_item = "SELECT ci.quantity, p.price, p.discount_percent, p.discount_start_date, p.discount_end_date 
    FROM cart_items ci
    JOIN product_sizes ps ON ci.product_size_id = ps.id
    JOIN products p ON ps.product_id = p.id
    WHERE ci.user_id = $user_id AND ci.product_size_id = $product_size_id";
    $res_item = $conn->query($sql_item);
    if ($row_item = $res_item->fetch_assoc()) {
    $price = $row_item['price'];
    $d_percent = $row_item['discount_percent'] ?? 0;
    $now = time();
    $valid = ($d_percent > 0) &&
    (empty($row_item['discount_start_date']) || strtotime($row_item['discount_start_date']) <= $now) &&
    (empty($row_item['discount_end_date']) || strtotime($row_item['discount_end_date']) >= $now);
    
    if ($valid) {
    $price = $price * (1 - $d_percent/100);
    }
    $item_subtotal = $price * $row_item['quantity'];
    }
    
    // --- BƯỚC 4: ÁP DỤNG MÃ GIẢM GIÁ (COUPON) NẾU ĐANG CÓ TRONG SESSION ---
    $discount_value = 0;
    if (isset($_SESSION['discount_percent']) && $_SESSION['discount_percent'] > 0) {
    $discount_value = ($total * $_SESSION['discount_percent']) / 100;
    } elseif (isset($_SESSION['discount_fixed']) && $_SESSION['discount_fixed'] > 0) {
    $discount_value = $_SESSION['discount_fixed'];
    }
    $final_total = max(0, $total - $discount_value);

    // Trả về kết quả dạng JSON để Front-end hiển thị cập nhật mượt mà (không cần load lại trang)
    echo json_encode([
    'success' => true,
    'subtotal' => number_format($item_subtotal, 0, ',', '.'),
    'total' => number_format($final_total, 0, ',', '.')
    ]);
}
?>
