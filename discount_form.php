<?php
$page_title = 'Thông tin khuyến mãi';
include 'includes/header.php';

$id = $_GET['id'] ?? null;
$discount = null;
$message = '';

if ($id) {
    $stmt = $conn->prepare("SELECT * FROM discounts WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $discount = $stmt->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code']);
    $description = trim($_POST['description']);
    $discount_type = $_POST['discount_type'];
    $amount = floatval($_POST['amount']);
    $active = isset($_POST['active']) ? 1 : 0;
    
    // New fields
    // Chuyển đổi định dạng từ datetime-local (có chữ T) sang định dạng chuẩn MySQL (có khoảng trắng)
    $start_date = !empty($_POST['start_date']) ? str_replace('T', ' ', $_POST['start_date']) : null;
    $end_date = !empty($_POST['end_date']) ? str_replace('T', ' ', $_POST['end_date']) : null;
    $min_order_value = floatval($_POST['min_order_value'] ?? 0);
    $usage_limit = !empty($_POST['usage_limit']) ? intval($_POST['usage_limit']) : null;
    $max_discount_amount = !empty($_POST['max_discount_amount']) ? floatval($_POST['max_discount_amount']) : null;
    $target_audience = $_POST['target_audience'] ?? 'all'; 
    
    if (!empty($code) && $amount > 0) {
        // Ràng buộc giá trị phần trăm 0-100
        if ($discount_type === 'percent' && $amount > 100) {
            $message = "Giá trị phần trăm giảm tối đa là 100%!";
        } else {
            // Kiểm tra xem mã code đã tồn tại chưa (trừ chính nó nếu là đang sửa)
            $check_sql = "SELECT id FROM discounts WHERE code = ?";
            $check_params = [$code];
            if ($id) {
                $check_sql .= " AND id != ?";
                $check_params[] = $id;
            }
            $stmt_check = $conn->prepare($check_sql);
            $stmt_check->bind_param(str_repeat("s", count($check_params)), ...$check_params);
            $stmt_check->execute();
            $res_check = $stmt_check->get_result();

            if ($res_check && $res_check->num_rows > 0) {
                $message = "Mã giảm giá này đã tồn tại, vui lòng chọn mã khác!";
            } else {
                if ($id) {
                    $stmt = $conn->prepare("UPDATE discounts SET code = ?, description = ?, discount_type = ?, amount = ?, active = ?, target_audience = ?, start_date = ?, end_date = ?, min_order_value = ?, usage_limit = ?, max_discount_amount = ? WHERE id = ?");
                    // Sử dụng "sssssssssssi" - 11 tham số string/decimal và 1 tham số ID (int)
                    $stmt->bind_param("sssssssssssi", $code, $description, $discount_type, $amount, $active, $target_audience, $start_date, $end_date, $min_order_value, $usage_limit, $max_discount_amount, $id);
                    if ($stmt->execute()) {
                        echo "<script>alert('Cập nhật thành công!'); window.location.href='discounts.php';</script>";
                    }
                } else {
                    $stmt = $conn->prepare("INSERT INTO discounts (code, description, discount_type, amount, active, target_audience, start_date, end_date, min_order_value, usage_limit, max_discount_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    // Sử dụng "sssssssssss" - 11 tham số
                    $stmt->bind_param("sssssssssss", $code, $description, $discount_type, $amount, $active, $target_audience, $start_date, $end_date, $min_order_value, $usage_limit, $max_discount_amount);
                    if ($stmt->execute()) {
                        echo "<script>alert('Thêm mới thành công!'); window.location.href='discounts.php';</script>";
                    }
                }
            }
        }
    } else {
        $message = "Vui lòng nhập mã code và giá trị hợp lệ!";
    }
}
?>

<div class="mb-5">
    <a href="discounts.php"
        class="inline-flex items-center px-4 py-2 border border-slate-300 bg-white text-slate-700 rounded-lg font-semibold text-sm hover:bg-slate-50 transition-all gap-2">
        <i class="fa-solid fa-arrow-left"></i> Quay lại
    </a>
</div>

<div class="bg-white p-5 rounded-xl border border-slate-200 mb-5 shadow-sm max-w-[600px] mx-auto transition-all">
    <?php if ($message): ?>
    <div
        class="inline-block px-3 py-1 rounded-full text-[12px] font-bold uppercase tracking-widest bg-red-100 text-red-700 mb-5 w-full text-center">
        <?= $message ?>
    </div>
    <?php endif; ?>

    <h2 class="mb-5 text-2xl font-bold text-slate-900 leading-tight">
        <?= $id ? 'Cập nhật khuyến mãi' : 'Thêm mã giảm giá mới' ?>
    </h2>

    <form method="POST">
        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700 text-sm">Mã Code (Ví dụ: SALE50)</label>
            <input type="text" name="code"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all font-bold uppercase tracking-widest"
                value="<?= htmlspecialchars($discount['code'] ?? '') ?>" required>
        </div>

        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700 text-sm">Mô tả ngắn</label>
            <input type="text" name="description"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                value="<?= htmlspecialchars($discount['description'] ?? '') ?>" placeholder="Giảm giá mùa hè...">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
            <div>
                <label class="block mb-2 font-semibold text-slate-700 text-sm">Loại giảm giá</label>
                <select id="discount_type" name="discount_type"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all font-semibold">
                    <option value="percent" <?= ($discount['discount_type'] ?? '') == 'percent' ? 'selected' : '' ?>>
                        Phần trăm (%)</option>
                    <option value="fixed" <?= ($discount['discount_type'] ?? '') == 'fixed' ? 'selected' : '' ?>>Số tiền
                        cố định (VNĐ)</option>
                </select>
            </div>

            <div>
                <label class="block mb-2 font-semibold text-slate-700 text-sm">Giá trị giảm</label>
                <input id="amount" type="number" name="amount"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all font-bold"
                    value="<?= $discount['amount'] ?? '' ?>" required min="0" step="0.01">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
            <div>
                <label class="block mb-2 font-semibold text-slate-700 text-sm">Ngày bắt đầu</label>
                <input type="datetime-local" name="start_date"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all font-medium"
                    value="<?= (!empty($discount['start_date']) && $discount['start_date'] != '0000-00-00 00:00:00') ? date('Y-m-d\TH:i', strtotime($discount['start_date'])) : '' ?>">
            </div>

            <div>
                <label class="block mb-2 font-semibold text-slate-700 text-sm">Ngày kết thúc</label>
                <input type="datetime-local" name="end_date"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all font-medium"
                    value="<?= (!empty($discount['end_date']) && $discount['end_date'] != '0000-00-00 00:00:00') ? date('Y-m-d\TH:i', strtotime($discount['end_date'])) : '' ?>">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-5">
            <div>
                <label class="block mb-2 font-semibold text-slate-700 text-sm">Đơn hàng tối thiểu (VNĐ)</label>
                <input type="number" name="min_order_value"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all font-bold"
                    value="<?= $discount['min_order_value'] ?? 0 ?>" min="0">
            </div>

            <div>
                <label class="block mb-2 font-semibold text-slate-700 text-sm">Số lượt dùng tối đa</label>
                <input type="number" name="usage_limit"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                    value="<?= $discount['usage_limit'] ?? '' ?>" placeholder="Bỏ trống nếu không giới hạn">
            </div>

            <div>
                <label class="block mb-2 font-semibold text-slate-700 text-sm">Giảm tối đa (VNĐ)</label>
                <input type="number" name="max_discount_amount"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                    value="<?= $discount['max_discount_amount'] ?? '' ?>" placeholder="Chỉ áp dụng cho loại %">
            </div>
        </div>

        <!-- Target Audience Selection -->
        <div class="mb-8">
            <label
                class="block mb-4 font-black text-slate-700 text-sm uppercase tracking-widest italic flex items-center gap-2">
                <i class="fa-solid fa-users text-red-600"></i> Đối tượng nhận Voucher
            </label>
            <div class="grid grid-cols-3 gap-4">
                <label class="group cursor-pointer relative">
                    <input type="radio" name="target_audience" value="all" class="peer hidden"
                        <?= ($discount['target_audience'] ?? 'all') == 'all' ? 'checked' : '' ?>>
                    <div
                        class="p-4 border-2 border-slate-100 rounded-2xl bg-white peer-checked:border-red-500 peer-checked:bg-red-50/30 transition-all hover:border-slate-300">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-globe text-slate-400 group-peer-checked:text-red-600"></i>
                            <div>
                                <h4 class="font-black text-slate-900 text-sm uppercase italic tracking-tighter">Tất cả
                                </h4>
                                <p class="text-[9px] text-slate-400 font-bold uppercase">Toàn bộ khách hàng</p>
                            </div>
                        </div>
                    </div>
                </label>

                <label class="group cursor-pointer relative">
                    <input type="radio" name="target_audience" value="new" class="peer hidden"
                        <?= ($discount['target_audience'] ?? '') == 'new' ? 'checked' : '' ?>>
                    <div
                        class="p-4 border-2 border-slate-100 rounded-2xl bg-white peer-checked:border-red-500 peer-checked:bg-red-50/30 transition-all hover:border-slate-300">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-user-plus text-slate-400"></i>
                            <div>
                                <h4 class="font-black text-slate-900 text-sm uppercase italic tracking-tighter">Mới</h4>
                                <p class="text-[9px] text-slate-400 font-bold uppercase">Đăng ký trong 7 ngày</p>
                            </div>
                        </div>
                    </div>
                </label>

                <label class="group cursor-pointer relative">
                    <input type="radio" name="target_audience" value="loyal" class="peer hidden"
                        <?= ($discount['target_audience'] ?? '') == 'loyal' ? 'checked' : '' ?>>
                    <div
                        class="p-4 border-2 border-slate-100 rounded-2xl bg-white peer-checked:border-red-500 peer-checked:bg-red-50/30 transition-all hover:border-slate-300">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-crown text-slate-400"></i>
                            <div>
                                <h4 class="font-black text-slate-900 text-sm uppercase italic tracking-tighter">Thân
                                    thiết</h4>
                                <p class="text-[9px] text-slate-400 font-bold uppercase">>= 3 đơn hoàn tất</p>
                            </div>
                        </div>
                    </div>
                </label>
            </div>
        </div>

        <div class="mb-5">
            <label class="inline-flex items-center gap-2 cursor-pointer mt-2">
                <input type="checkbox" id="active" name="active" value="1"
                    <?= ($discount['active'] ?? 1) ? 'checked' : '' ?> class="w-5 h-5 accent-emerald-600">
                <span class="font-bold text-slate-700 text-sm italic uppercase tracking-widest">Kích hoạt mã này</span>
            </label>
        </div>

        <div class="text-right mt-8">
            <button type="submit"
                class="inline-flex items-center px-6 py-3 bg-red-600 text-white rounded-lg font-bold text-sm hover:bg-red-700 transition-all gap-2 shadow-lg shadow-red-600/30">
                <i class="fa-solid fa-save"></i> <?= $id ? 'Lưu thay đổi' : 'Tạo mới' ?>
            </button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>