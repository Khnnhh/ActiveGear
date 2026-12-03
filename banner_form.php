<?php
$page_title = 'Thông tin Banner';
include 'includes/header.php';

$id = $_GET['id'] ?? null;
$banner = null;
$message = '';
$error = '';

if ($id) {
    $stmt = $conn->prepare("SELECT * FROM banners WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $banner = $stmt->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $link = trim($_POST['link'] ?? '');
    $display_order = intval($_POST['display_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($title)) {
        $error = "Vui lòng nhập tiêu đề banner!";
    } else {
        $image_path = $banner['image'] ?? '';
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $filename = $_FILES['image']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_name = "banner_" . time() . "_" . uniqid() . "." . $ext;
                $upload_dir = "../upload/";
                if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
                
                $dest = $upload_dir . $new_name;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $image_path = "upload/" . $new_name;
                } else {
                    $error = "Lỗi khi upload ảnh!";
                }
            } else {
                $error = "Định dạng ảnh không hợp lệ (chỉ chấp nhận JPG, PNG, GIF, WEBP)!";
            }
        }
        
        if (empty($image_path) && !$id) {
            $error = "Vui lòng chọn ảnh cho banner!";
        }
        
        if (empty($error)) {
            if ($id) {
                $stmt = $conn->prepare("UPDATE banners SET title = ?, link = ?, image = ?, display_order = ?, is_active = ? WHERE id = ?");
                $stmt->bind_param("sssiii", $title, $link, $image_path, $display_order, $is_active, $id);
                if ($stmt->execute()) {
                    echo "<script>alert('Cập nhật thành công!'); window.location.href='banners.php';</script>";
                    exit;
                } else {
                    $error = "Lỗi Database: " . $conn->error;
                }
            } else {
                $stmt = $conn->prepare("INSERT INTO banners (title, link, image, display_order, is_active) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssii", $title, $link, $image_path, $display_order, $is_active);
                if ($stmt->execute()) {
                    echo "<script>alert('Thêm mới thành công!'); window.location.href='banners.php';</script>";
                    exit;
                } else {
                    $error = "Lỗi Database: " . $conn->error;
                }
            }
        }
    }
}
?>

<div class="mb-5">
    <a href="banners.php" class="inline-flex items-center px-4 py-2 border border-slate-300 bg-white text-slate-700 rounded-lg font-semibold text-sm hover:bg-slate-50 transition-all gap-2">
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
        <?= $id ? 'Cập nhật Banner' : 'Thêm Banner mới' ?>
    </h2>

    <form method="POST" enctype="multipart/form-data">
        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700 text-sm">Tiêu đề Banner <span class="text-red-500">*</span></label>
            <input type="text" name="title" class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all" value="<?= htmlspecialchars($banner['title'] ?? '') ?>" required placeholder="Nhập tiêu đề banner">
        </div>

        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700 text-sm">Link liên kết (Tùy chọn)</label>
            <input type="text" name="link" class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all" value="<?= htmlspecialchars($banner['link'] ?? '') ?>" placeholder="Nhập đường dẫn khi click vào banner (VD: /products.php)">
        </div>

        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700 text-sm">Hình ảnh <span class="text-red-500">*</span></label>
            <?php if (!empty($banner['image'])): ?>
            <div class="mb-3">
                <img src="../<?= htmlspecialchars($banner['image']) ?>" class="max-w-full h-32 rounded-lg border border-slate-200 object-contain bg-slate-50 p-1">
            </div>
            <?php endif; ?>
            <input type="file" name="image" class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all" accept="image/*" <?= !$id ? 'required' : '' ?>>
            <small class="text-slate-400 block mt-1">Khuyến nghị kích thước: 1200x400px</small>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
            <div>
                <label class="block mb-2 font-semibold text-slate-700 text-sm">Thứ tự hiển thị</label>
                <input type="number" name="display_order" class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all" value="<?= $banner['display_order'] ?? 0 ?>">
            </div>

            <div>
                <label class="block mb-2 font-semibold text-slate-700 text-sm">Trạng thái</label>
                <div class="mt-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" <?= (!isset($banner) || $banner['is_active']) ? 'checked' : '' ?> class="w-5 h-5 accent-red-600">
                        <span class="font-semibold text-slate-700 text-sm">Hiển thị banner này</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="text-right mt-8">
            <button type="submit" class="inline-flex items-center px-6 py-3 bg-red-600 text-white rounded-lg font-bold text-sm hover:bg-red-700 transition-all gap-2 shadow-lg shadow-red-600/30">
                <i class="fa-solid fa-save"></i> <?= $id ? 'Lưu thay đổi' : 'Tạo mới' ?>
            </button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>