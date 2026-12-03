<?php
$page_title = 'Thông tin thương hiệu';
include 'includes/header.php';

$id = $_GET['id'] ?? null;
$brand = null;
$message = '';

if ($id) {
    $stmt = $conn->prepare("SELECT * FROM brands WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $brand = $stmt->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $discount_percent = floatval($_POST['discount_percent'] ?? 0);
    $discount_label = trim($_POST['discount_label'] ?? '');
    $discount_start_date = !empty($_POST['discount_start_date']) ? $_POST['discount_start_date'] : null;
    $discount_end_date = !empty($_POST['discount_end_date']) ? $_POST['discount_end_date'] : null;
    $status = isset($_POST['status']) ? intval($_POST['status']) : 1;
    
    $logo_path = $brand['image'] ?? '';
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['logo']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $new_name = "brand_" . time() . "_" . uniqid() . "." . $ext;
            $target_dir = "../upload/";
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
            $dest = $target_dir . $new_name;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $dest)) {
                $logo_path = "upload/" . $new_name;
            }
        }
    }
    
    if ($discount_percent < 0 || $discount_percent > 100) {
        $message = "Phần trăm giảm giá phải từ 0-100!";
    } else {
        if (!empty($name)) {
            if ($id) {
                // Update
                $stmt = $conn->prepare("UPDATE brands SET name = ?, discount_percent = ?, discount_label = ?, discount_start_date = ?, discount_end_date = ?, image = ?, status = ? WHERE id = ?");
                $stmt->bind_param("sdssssii", $name, $discount_percent, $discount_label, $discount_start_date, $discount_end_date, $logo_path, $status, $id);
                if ($stmt->execute()) {
                    echo "<script>alert('Cập nhật thành công!'); window.location.href='brands.php';</script>";
                } else {
                    $message = "Lỗi: " . $conn->error;
                }
            } else {
                // Insert
                $stmt = $conn->prepare("INSERT INTO brands (name, discount_percent, discount_label, discount_start_date, discount_end_date, image, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sdssssi", $name, $discount_percent, $discount_label, $discount_start_date, $discount_end_date, $logo_path, $status);
                if ($stmt->execute()) {
                    echo "<script>alert('Thêm mới thành công!'); window.location.href='brands.php';</script>";
                } else {
                    $message = "Lỗi: " . $conn->error;
                }
            }
        } else {
            $message = "Vui lòng nhập tên thương hiệu!";
        }
    }
}
?>

<div class="mb-5">
    <a href="brands.php"
        class="inline-flex items-center px-4 py-2 border border-slate-300 bg-white text-slate-700 rounded-lg font-semibold text-sm hover:bg-slate-50 transition-all gap-2">
        <i class="fa-solid fa-arrow-left"></i> Quay lại
    </a>
</div>

<div class="bg-white p-5 rounded-xl border border-slate-200 mb-5 shadow-sm max-w-[800px] mx-auto transition-all">
    <?php if ($message): ?>
    <div class="bg-red-100 text-red-700 px-3 py-2 rounded-lg mb-5 text-center text-sm font-semibold italic">
        <?= $message ?>
    </div>
    <?php endif; ?>

    <h2 class="mb-5 text-2xl font-bold text-slate-900 leading-tight">
        <?= $id ? 'Cập nhật thương hiệu' : 'Thêm thương hiệu mới' ?>
    </h2>

    <form method="POST" enctype="multipart/form-data">
        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700 text-sm">Tên thương hiệu</label>
            <input type="text" name="name"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                value="<?= htmlspecialchars($brand['name'] ?? '') ?>" required>
        </div>

        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700 text-sm">Logo thương hiệu</label>
            <?php if (!empty($brand['image'])): ?>
            <div class="mb-3">
                <img src="../<?= htmlspecialchars($brand['image']) ?>"
                    class="h-16 w-auto rounded-lg border border-slate-200 object-contain p-1 bg-slate-50">
            </div>
            <?php endif; ?>
            <input type="file" name="logo"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                accept="image/*">
        </div>

        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700 text-sm">Trạng thái đối tác</label>
            <div class="flex gap-5">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="status" value="1" <?= ($brand['status'] ?? 1) == 1 ? 'checked' : '' ?>>
                    <span
                        class="inline-block px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest bg-emerald-100 text-emerald-700">Đang
                        hoạt động</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="status" value="0"
                        <?= (isset($brand['status']) && $brand['status'] == 0) ? 'checked' : '' ?>>
                    <span
                        class="inline-block px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest bg-red-100 text-red-700">Ngừng
                        hợp tác</span>
                </label>
            </div>
        </div>

        <div class="mt-8 border-t border-slate-100 pt-5">
            <h3 class="font-bold text-slate-900 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-gift text-red-600"></i> Ưu đãi tài trợ từ thương hiệu
            </h3>

            <div class="mb-5">
                <label class="block mb-2 font-semibold text-slate-700 text-sm">Phần trăm giảm (%)</label>
                <input type="number" name="discount_percent"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                    value="<?= $brand['discount_percent'] ?? 0 ?>" min="0" max="100" step="0.01">
            </div>

            <div class="mb-5">
                <label class="block mb-2 font-semibold text-slate-700 text-sm">Nhãn khuyến mãi</label>
                <input type="text" name="discount_label"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                    value="<?= htmlspecialchars($brand['discount_label'] ?? '') ?>" placeholder="VD: Outlet Sale">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                <div>
                    <label class="block mb-2 font-semibold text-slate-700 text-sm">Ngày bắt đầu</label>
                    <input type="datetime-local" name="discount_start_date"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                        value="<?= !empty($brand['discount_start_date']) ? date('Y-m-d\TH:i', strtotime($brand['discount_start_date'])) : '' ?>">
                </div>
                <div>
                    <label class="block mb-2 font-semibold text-slate-700 text-sm">Ngày kết thúc</label>
                    <input type="datetime-local" name="discount_end_date"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                        value="<?= !empty($brand['discount_end_date']) ? date('Y-m-d\TH:i', strtotime($brand['discount_end_date'])) : '' ?>">
                </div>
            </div>
        </div>

        <div class="text-right mt-8">
            <button type="submit"
                class="inline-flex items-center px-6 py-3 bg-red-600 text-white rounded-lg font-bold text-sm hover:bg-red-700 transition-all gap-2 shadow-lg shadow-red-600/30">
                <i class="fa-solid fa-save"></i> <?= $id ? 'Lưu thay đổi' : 'Thêm thương hiệu' ?>
            </button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>