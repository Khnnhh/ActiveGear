<?php
$page_title = 'Cài đặt giảm giá sản phẩm';
include 'includes/header.php';

$id = $_GET['id'] ?? null;
$product = null;
$message = '';
$error = '';

if (!$id) {
    die("ID sản phẩm không hợp lệ!");
}

// Lấy thông tin sản phẩm
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    die("Sản phẩm không tồn tại!");
}

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $discount_percent = floatval($_POST['discount_percent']);
    $discount_label = trim($_POST['discount_label']);
    $discount_start_date = !empty($_POST['discount_start_date']) ? $_POST['discount_start_date'] : null;
    $discount_end_date = !empty($_POST['discount_end_date']) ? $_POST['discount_end_date'] : null;
    
    // Kiểm tra dữ liệu đầu vào
    if ($discount_percent < 0 || $discount_percent > 100) {
        $error = "Phần trăm giảm giá phải từ 0 đến 100!";
    } elseif ($discount_start_date && $discount_end_date && strtotime($discount_start_date) > strtotime($discount_end_date)) {
        $error = "Ngày bắt đầu phải trước ngày kết thúc!";
    } else {
        // Cập nhật
        $stmt = $conn->prepare("UPDATE products SET discount_percent = ?, discount_label = ?, discount_start_date = ?, discount_end_date = ? WHERE id = ?");
        $stmt->bind_param("dsssi", $discount_percent, $discount_label, $discount_start_date, $discount_end_date, $id);
        
        if ($stmt->execute()) {
            echo "<script>alert('Cập nhật giảm giá thành công!'); window.location.href='product_discounts.php';</script>";
            exit;
        } else {
            $error = "Có lỗi xảy ra: " . $conn->error;
        }
    }
}

// Tính giá gốc sản phẩm
$original_price = $product['price'];
?>

<div class="mb-5">
    <a href="product_discounts.php" class="inline-flex items-center px-4 py-2 border border-slate-300 bg-white text-slate-700 rounded-lg font-semibold text-sm hover:bg-slate-50 transition-all gap-2">
        <i class="fa-solid fa-arrow-left"></i> Quay lại
    </a>
</div>

<div class="bg-white p-5 rounded-xl border border-slate-200 mb-5 shadow-sm max-w-[800px] mx-auto transition-all">
    <?php if ($error): ?>
    <div class="inline-block px-3 py-1 rounded-full text-[12px] font-bold uppercase tracking-widest bg-red-100 text-red-700 mb-5 w-full text-center">
        <?= $error ?>
    </div>
    <?php endif; ?>

    <h2 class="mb-5 text-2xl font-bold text-slate-900 leading-tight">
        <i class="fa-solid fa-percent text-red-600"></i> Cài đặt giảm giá
    </h2>

    <!-- Thông tin sản phẩm -->
    <div class="bg-slate-50 p-5 rounded-xl mb-8 flex gap-5 items-center border border-slate-100">
        <?php if (!empty($product['image'])): ?>
        <img src="../<?= htmlspecialchars($product['image']) ?>" class="w-24 h-24 object-cover rounded-lg border border-white shadow-sm">
        <?php endif; ?>
        <div class="flex-1">
            <h3 class="m-0 text-lg font-bold text-slate-900 leading-tight mb-2"><?= htmlspecialchars($product['name']) ?></h3>
            <div class="text-xs text-slate-400 font-bold mb-2">ID: #<?= $product['id'] ?></div>
            <div class="text-lg font-black text-red-600">
                Giá hiện tại: <?= number_format($original_price, 0, ',', '.') ?>₫
            </div>
        </div>
    </div>

    <form method="POST" id="discountForm">
        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700 text-sm">
                <i class="fa-solid fa-percent mr-1"></i> Phần trăm giảm giá (%)
            </label>
            <input type="number" name="discount_percent" id="discount_percent" class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all font-bold"
                value="<?= $product['discount_percent'] ?>" min="0" max="100" step="0.01" required>
            <small class="text-slate-400 mt-1 block italic text-xs">Nhập 0 để tắt giảm giá</small>
        </div>

        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700 text-sm">
                <i class="fa-solid fa-tag mr-1"></i> Nhãn giảm giá (Tùy chọn)
            </label>
            <input type="text" name="discount_label" class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                value="<?= htmlspecialchars($product['discount_label'] ?? '') ?>"
                placeholder="VD: Tết 2026, Black Friday, Giảm giá mùa hè...">
            <small class="text-slate-400 mt-1 block italic text-xs">Nhãn này sẽ hiển thị trên sản phẩm</small>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
            <div>
                <label class="block mb-2 font-semibold text-slate-700 text-sm">
                    <i class="fa-solid fa-calendar-check mr-1"></i> Ngày bắt đầu (Tùy chọn)
                </label>
                <input type="datetime-local" name="discount_start_date" class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                    value="<?= $product['discount_start_date'] ? date('Y-m-d\TH:i', strtotime($product['discount_start_date'])) : '' ?>">
                <small class="text-slate-400 mt-1 block italic text-xs">Để trống nếu áp dụng ngay</small>
            </div>

            <div>
                <label class="block mb-2 font-semibold text-slate-700 text-sm">
                    <i class="fa-solid fa-calendar-xmark mr-1"></i> Ngày kết thúc (Tùy chọn)
                </label>
                <input type="datetime-local" name="discount_end_date" class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                    value="<?= $product['discount_end_date'] ? date('Y-m-d\TH:i', strtotime($product['discount_end_date'])) : '' ?>">
                <small class="text-slate-400 mt-1 block italic text-xs">Để trống nếu không giới hạn</small>
            </div>
        </div>

        <div class="flex gap-3 justify-end mt-8">
            <a href="product_discounts.php" class="inline-flex items-center px-4 py-2 border border-slate-300 bg-white text-slate-700 rounded-lg font-semibold text-sm hover:bg-slate-50 transition-all gap-2">
                <i class="fa-solid fa-times"></i> Hủy
            </a>
            <button type="submit" class="inline-flex items-center px-6 py-3 bg-red-600 text-white rounded-lg font-bold text-sm hover:bg-red-700 transition-all gap-2 shadow-lg shadow-red-600/30">
                <i class="fa-solid fa-save"></i> Lưu cài đặt
            </button>
        </div>
    </form>
</div>


<?php include 'includes/footer.php'; ?>