<?php
require_once "./config/db.php";
$order_code = $_GET['code'] ?? '';

// Lấy thông tin đơn hàng để kiểm tra phương thức và số tiền thanh toán
$order_query = $conn->prepare("SELECT total_amount, payment_method FROM orders WHERE order_code = ?");
$order_query->bind_param("s", $order_code);
$order_query->execute();
$order_result = $order_query->get_result();
$order = $order_result->fetch_assoc();

$is_vnpay = isset($_GET['payment']) && $_GET['payment'] == 'vnpay';
$is_bank_transfer = ($order && $order['payment_method'] == 'bank_transfer');

// Cấu hình VietQR
$bank_id = "BIDV"; // Ngân hàng BIDV
$account_no = "2154322969"; // Số tài khoản mới
$account_name = "CAO QUANG TAN"; // Giữ nguyên tên hoặc bạn có thể đổi
$template = "compact2";
?>

<main class="page-content active flex-1 !flex items-center justify-center py-20 bg-gray-50">
    <div class="max-w-2xl w-full bg-white p-8 rounded-3xl shadow-xl text-center border border-gray-100">
    <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6 text-green-600 animate-bounce">
    <i class="fa-solid fa-check text-4xl"></i>
    </div>

    <h1 class="text-3xl font-black uppercase italic mb-2 text-gray-800">Đặt hàng thành công!</h1>
    <p class="text-gray-500 mb-6">Mã đơn hàng: <span class="font-bold text-gray-800">#<?= htmlspecialchars($order_code) ?></span></p>

    <?php if ($is_vnpay): ?>
    <div class="bg-blue-50 text-blue-800 p-4 rounded-xl mb-6 font-semibold border border-blue-100">
    <i class="fa-solid fa-credit-card mr-2"></i> Thanh toán qua VNPAY đã được ghi nhận.
    </div>
    <?php elseif ($is_bank_transfer): 
    $amount = $order['total_amount'];
    $description = "Thanh toan don hang " . $order_code;
    // Tạo link ảnh VietQR
    $qr_url = "https://img.vietqr.io/image/{$bank_id}-{$account_no}-{$template}.png?amount={$amount}&addInfo=" . urlencode($description) . "&accountName=" . urlencode($account_name);
    ?>
    <div class="bg-blue-50 border border-blue-100 p-6 rounded-2xl mb-8">
    <h3 class="text-blue-800 font-bold uppercase mb-4">Thanh toán chuyển khoản qua VietQR</h3>
    
    <div class="flex flex-col md:flex-row gap-6 items-center justify-center">
    <!-- QR Code Image -->
    <div class="bg-white p-3 rounded-xl shadow-md border border-gray-200">
    <img src="<?= $qr_url ?>" alt="VietQR Payment" class="w-64 h-auto rounded-lg">
    </div>

    <div class="text-left space-y-2">
    <div class="flex flex-col">
    <span class="text-gray-400 uppercase text-[10px] font-bold">Ngân hàng</span>
    <span class="font-bold text-gray-800">BIDV (Ngân hàng Đầu tư và Phát triển VN)</span>
    </div>
    <div class="flex flex-col">
    <span class="text-gray-400 uppercase text-[10px] font-bold">Số tài khoản</span>
    <span class="font-bold text-gray-800 text-lg"><?= $account_no ?></span>
    </div>
    <div class="flex flex-col">
    <span class="text-gray-400 uppercase text-[10px] font-bold">Chủ tài khoản</span>
    <span class="font-bold text-gray-800"><?= $account_name ?></span>
    </div>
    <div class="flex flex-col">
    <span class="text-gray-400 uppercase text-[10px] font-bold">Số tiền</span>
    <span class="font-bold text-red-600 text-lg"><?= number_format($amount, 0, ',', '.') ?>đ</span>
    </div>
    <div class="flex flex-col">
    <span class="text-gray-400 uppercase text-[10px] font-bold">Nội dung</span>
    <span class="font-mono bg-gray-100 px-2 py-1 rounded text-gray-700"><?= $description ?></span>
    </div>
    </div>
    </div>
    
    <p class="text-xs text-blue-600 mt-4 italic font-medium">
    <i class="fa-solid fa-circle-info mr-1"></i> Vui lòng quét mã QR hoặc chuyển khoản đúng thông tin trên.
    </p>
    </div>
    <?php else: ?>
    <p class="text-gray-500 mb-8 italic">
    Cảm ơn bạn đã mua sắm tại ActiveGear. Chúng tôi sẽ liên hệ sớm nhất để xác nhận đơn hàng.
    </p>
    <?php endif; ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    <a href="index.php?page=order_detail&code=<?= htmlspecialchars($order_code) ?>" 
    class="block w-full bg-gray-800 text-white py-3 rounded-xl font-bold uppercase tracking-widest hover:bg-black transition">
    Xem chi tiết đơn hàng
    </a>
    <a href="index.php" 
    class="block w-full bg-white text-gray-600 border border-gray-200 py-3 rounded-xl font-bold uppercase tracking-widest hover:bg-gray-50 transition">
    Tiếp tục mua sắm
    </a>
    </div>
    </div>
</main>
