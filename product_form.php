<?php
$page_title = 'Thông tin sản phẩm';
include 'includes/header.php';

$id = $_GET['id'] ?? null;
$product = null;
$product_sizes = [];
$message = '';
$error = '';

// Lấy danh sách danh mục để hiển thị trong select box
$categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");

// Lấy danh sách thương hiệu để hiển thị trong select box
$brands = $conn->query("SELECT * FROM brands ORDER BY name ASC");

if ($id) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    if (!$product) {
        die("Sản phẩm không tồn tại!");
    }
    
    // Lấy danh sách size và màu của sản phẩm
    $stmt_sizes = $conn->prepare("SELECT id, product_id, size, stock as qty, color FROM product_sizes WHERE product_id = ? ORDER BY id ASC");
    $stmt_sizes->bind_param("i", $id);
    $stmt_sizes->execute();
    $result_sizes = $stmt_sizes->get_result();
    while ($row = $result_sizes->fetch_assoc()) {
        $product_sizes[] = $row;
    }
    // Lấy danh sách ảnh bổ sung của sản phẩm
    $product_gallery = [];
    $stmt_gallery = $conn->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY display_order ASC");
    $stmt_gallery->bind_param("i", $id);
    $stmt_gallery->execute();
    $result_gallery = $stmt_gallery->get_result();
    while ($row = $result_gallery->fetch_assoc()) {
        $product_gallery[] = $row;
    }
}

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $brand_id = intval($_POST['brand_id']);
    $status = isset($_POST['status']) ? intval($_POST['status']) : 1;
    $image_path = $product['image'] ?? ''; 
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $target_dir = "../upload/";

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
        $new_filename = uniqid() . '.' . $extension;
        $target_file = $target_dir . $new_filename;
        
        if (in_array(strtolower($extension), $allowed)) {
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $image_path = "upload/" . $new_filename;
            } else {
                $error = "Có lỗi xảy ra khi tải ảnh lên.";
            }
        } else {
            $error = "Chỉ cho phép file ảnh (JPG, JPEG, PNG, GIF, WEBP).";
        }
    }

    if (empty($error)) {
        $conn->begin_transaction();
        try {
            if ($id) {
                $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, category_id = ?, brand_id = ?, image = ?, status = ? WHERE id = ?");
                $stmt->bind_param("ssdiisii", $name, $description, $price, $category_id, $brand_id, $image_path, $status, $id);
                $stmt->execute();
                $product_id = $id;
            } else {
                $stmt = $conn->prepare("INSERT INTO products (name, description, price, category_id, brand_id, image, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssdiisi", $name, $description, $price, $category_id, $brand_id, $image_path, $status);
                $stmt->execute();
                $product_id = $conn->insert_id;
            }
            
            if (isset($_POST['sizes']) && is_array($_POST['sizes'])) {
                $kept_ids = [];
                $stmt_size = $conn->prepare("INSERT INTO product_sizes (product_id, size, stock, color) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE stock = VALUES(stock)");
                
                foreach ($_POST['sizes'] as $size_data) {
                    $size = trim($size_data['size']);
                    $qty = intval($size_data['qty']);
                    $color = trim($size_data['color'] ?? '');
                    if (empty($size)) $size = 'Mặc định';
                    
                    if ($qty >= 0) {
                        $stmt_size->bind_param("isis", $product_id, $size, $qty, $color);
                        $stmt_size->execute();
                        $check_id = $conn->query("SELECT id FROM product_sizes WHERE product_id = $product_id AND size = '$size' AND color = '$color'")->fetch_assoc();
                        if ($check_id) $kept_ids[] = $check_id['id'];
                    }
                }
                
                if (!empty($kept_ids)) {
                    $ids_str = implode(',', $kept_ids);
                    $conn->query("DELETE FROM product_sizes WHERE product_id = $product_id AND id NOT IN ($ids_str)");
                } else if ($id) {
                    $conn->query("DELETE FROM product_sizes WHERE product_id = $product_id");
                }
            }
            
            if (isset($_FILES['gallery']) && !empty($_FILES['gallery']['name'][0])) {
                $stmt_img = $conn->prepare("INSERT INTO product_images (product_id, image_path, display_order) VALUES (?, ?, ?)");
                foreach ($_FILES['gallery']['name'] as $key => $name_gallery) {
                    if ($_FILES['gallery']['error'][$key] == 0) {
                        $ext = strtolower(pathinfo($name_gallery, PATHINFO_EXTENSION));
                        if (in_array($ext, $allowed)) {
                            $new_name = uniqid() . '_gallery.' . $ext;
                            if (move_uploaded_file($_FILES['gallery']['tmp_name'][$key], $target_dir . $new_name)) {
                                $gallery_path = "upload/" . $new_name;
                                $stmt_img->bind_param("isi", $product_id, $gallery_path, $key);
                                $stmt_img->execute();
                            }
                        }
                    }
                }
            }

            if (isset($_POST['delete_gallery']) && is_array($_POST['delete_gallery'])) {
                $stmt_del_img = $conn->prepare("DELETE FROM product_images WHERE id = ? AND product_id = ?");
                foreach ($_POST['delete_gallery'] as $img_id) {
                    $img_id = intval($img_id);
                    $img_res = $conn->query("SELECT image_path FROM product_images WHERE id = $img_id");
                    if ($img_data = $img_res->fetch_assoc()) {
                        $file_to_del = "../" . $img_data['image_path'];
                        if (file_exists($file_to_del)) unlink($file_to_del);
                    }
                    $stmt_del_img->bind_param("ii", $img_id, $product_id);
                    $stmt_del_img->execute();
                }
            }
            
            $conn->commit();
            $action = $id ? 'Cập nhật' : 'Thêm mới';
            echo "<script>alert('{$action} thành công!'); window.location.href='products.php';</script>";
            exit;
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Lỗi: " . $e->getMessage();
        }
    }
}
?>

<div class="mb-5">
    <a href="products.php"
        class="inline-flex items-center px-4 py-2 border border-slate-300 bg-white text-slate-700 rounded-lg font-semibold text-sm hover:bg-slate-50 transition-all gap-2">
        <i class="fa-solid fa-arrow-left"></i> Quay lại
    </a>
</div>

<div class="bg-white p-8 rounded-2xl border border-slate-200 mb-8 shadow-sm max-w-[1000px] mx-auto">
    <?php if ($message): ?>
    <div class="bg-emerald-100 text-emerald-700 px-3 py-2 rounded-lg mb-5 text-center text-sm font-semibold">
        <?= $message ?>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="bg-red-100 text-red-700 px-3 py-2 rounded-lg mb-5 text-center text-sm font-semibold">
        <?= $error ?>
    </div>
    <?php endif; ?>

    <h2 class="mb-5 text-2xl font-bold text-slate-900"><?= $id ? 'Cập nhật sản phẩm' : 'Thêm sản phẩm mới' ?></h2>

    <form method="POST" enctype="multipart/form-data">
        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700">Tên sản phẩm</label>
            <input type="text" name="name"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                value="<?= htmlspecialchars($product['name'] ?? '') ?>" required>
        </div>

        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700">Mô tả sản phẩm</label>
            <textarea name="description"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                rows="4"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
        </div>

        <div class="grid grid-cols-3 gap-5 mb-5">
            <div>
                <label class="block mb-2 font-semibold text-slate-700">Giá bán (VNĐ)</label>
                <input type="number" name="price"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                    value="<?= $product['price'] ?? '' ?>" required>
            </div>

            <div>
                <label class="block mb-2 font-semibold text-slate-700">Danh mục</label>
                <select name="category_id"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                    required>
                    <option value="">-- Chọn danh mục --</option>
                    <?php 
                    if ($categories->num_rows > 0) {
                        $categories->data_seek(0);
                        while($cat = $categories->fetch_assoc()): 
                    ?>
                    <option value="<?= $cat['id'] ?>"
                        <?= ($product['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                    <?php 
                        endwhile; 
                    }
                    ?>
                </select>
            </div>

            <div>
                <label class="block mb-2 font-semibold text-slate-700">Thương hiệu</label>
                <select name="brand_id"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                    required>
                    <option value="">-- Chọn thương hiệu --</option>
                    <?php 
                    if ($brands->num_rows > 0) {
                        $brands->data_seek(0);
                        while($brand = $brands->fetch_assoc()): 
                    ?>
                    <option value="<?= $brand['id'] ?>"
                        <?= ($product['brand_id'] ?? '') == $brand['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($brand['name']) ?>
                    </option>
                    <?php 
                        endwhile; 
                    }
                    ?>
                </select>
            </div>
        </div>

        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700">Trạng thái kinh doanh</label>
            <div class="flex gap-5">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="status" value="1" <?= ($product['status'] ?? 1) == 1 ? 'checked' : '' ?>>
                    <span
                        class="inline-block px-2 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest bg-emerald-100 text-emerald-700">Đang
                        bán</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="status" value="0"
                        <?= (isset($product['status']) && $product['status'] == 0) ? 'checked' : '' ?>>
                    <span
                        class="inline-block px-2 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest bg-red-100 text-red-700">Ngừng
                        bán</span>
                </label>
            </div>
        </div>

        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700">Size và Số lượng</label>
            <small class="text-slate-500 block mb-2">
                <i class="fa-solid fa-info-circle"></i> Để trống Size nếu sản phẩm không có size (sẽ tự động dùng "Mặc
                định")
            </small>
            <div id="sizes-container">
                <div class="grid grid-cols-[1fr_1fr_0.5fr_auto] gap-4 mb-2 items-center">
                    <div>Kích thước</div>
                    <div>Màu sắc</div>
                    <div>Số lượng</div>
                    <div></div>
                </div>
                <?php if (!empty($product_sizes)): ?>
                <?php foreach ($product_sizes as $index => $ps): ?>
                <div class="size-row grid grid-cols-[1fr_1fr_0.5fr_auto] gap-2 md:gap-3 mb-2 items-center">
                    <div>
                        <input type="text" name="sizes[<?= $index ?>][size]"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                            placeholder="Size" value="<?= htmlspecialchars($ps['size']) ?>">
                    </div>
                    <div>
                        <input type="text" name="sizes[<?= $index ?>][color]"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                            placeholder="Ví dụ: Đỏ" value="<?= htmlspecialchars($ps['color'] ?? '') ?>">
                    </div>
                    <div>
                        <input type="number" name="sizes[<?= $index ?>][qty]"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                            placeholder="SL" min="0" value="<?= $ps['qty'] ?>" required>
                    </div>
                    <div>
                        <button type="button"
                            class="inline-flex items-center px-3 py-2 bg-red-100 text-red-600 rounded-lg font-semibold text-sm hover:bg-red-200 transition-all gap-2"
                            onclick="removeSize(this)">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <div class="size-row grid grid-cols-[1fr_1fr_0.5fr_auto] gap-2 md:gap-3 mb-2 items-center">
                    <div>
                        <input type="text" name="sizes[0][size]"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                            placeholder="Size">
                    </div>
                    <div>
                        <input type="text" name="sizes[0][color]"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                            placeholder="Màu sắc">
                    </div>
                    <div>
                        <input type="number" name="sizes[0][qty]"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                            placeholder="SL" min="0" value="0" required>
                    </div>
                    <div>
                        <button type="button"
                            class="inline-flex items-center px-3 py-2 bg-red-100 text-red-600 rounded-lg font-semibold text-sm hover:bg-red-200 transition-all gap-2"
                            onclick="removeSize(this)">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <button type="button"
                class="mt-2 w-full inline-flex items-center justify-center px-4 py-2 border border-slate-300 bg-white text-slate-700 rounded-lg font-semibold text-sm hover:bg-slate-50 transition-all gap-2"
                onclick="addSize()">
                <i class="fa-solid fa-plus"></i> Thêm size
            </button>
        </div>

        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700">Hình ảnh đại diện</label>
            <input type="file" name="image"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                accept="image/*">
            <?php if (!empty($product['image'])): ?>
            <div class="mt-4 p-3 border border-slate-200 border-dashed rounded-lg flex items-center gap-4">
                <img src="../<?= htmlspecialchars($product['image']) ?>"
                    class="h-20 w-20 object-cover rounded-lg border border-slate-100">
                <div>
                    <p class="text-xs font-bold text-slate-800 mb-1">Ảnh hiện tại</p>
                    <p class="text-[10px] text-slate-400 font-mono"><?= htmlspecialchars($product['image']) ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="mb-5">
            <label class="block mb-2 font-semibold text-slate-700">Bộ sưu tập ảnh (Thêm nhiều ảnh khác)</label>
            <div id="gallery-inputs">
                <div class="gallery-input-row mb-2">
                    <input type="file" name="gallery[]"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all"
                        accept="image/*" multiple>
                </div>
            </div>
            <button type="button"
                class="mb-4 inline-flex items-center px-4 py-2 border border-slate-300 bg-white text-slate-700 rounded-lg font-semibold text-sm hover:bg-slate-50 transition-all gap-2"
                onclick="addGalleryInput()">
                <i class="fa-solid fa-images"></i> Thêm ô chọn ảnh
            </button>

            <?php if (!empty($product_gallery)): ?>
            <div class="mt-4 grid grid-cols-6 gap-3">
                <?php foreach ($product_gallery as $img): ?>
                <div class="relative rounded-lg overflow-hidden border border-slate-100 aspect-square group">
                    <img src="../<?= htmlspecialchars($img['image_path']) ?>" class="w-full h-full object-cover">
                    <label
                        class="absolute top-1 right-1 bg-white/90 p-1.5 rounded-md cursor-pointer border border-slate-200 shadow-sm"
                        title="Xóa ảnh này">
                        <input type="checkbox" name="delete_gallery[]" value="<?= $img['id'] ?>">
                        <i class="fa-solid fa-trash text-red-600 text-[10px]"></i>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>
            <small class="text-slate-400 block mt-2 text-[10px]">Bấm chọn thùng rác để xóa ảnh khi lưu.</small>
            <?php endif; ?>
        </div>

        <div class="text-right mt-8">
            <button type="submit"
                class="inline-flex items-center px-6 py-3 bg-red-600 text-white rounded-lg font-bold text-sm hover:bg-red-700 transition-all gap-2 shadow-lg shadow-red-600/30">
                <i class="fa-solid fa-save"></i> Lưu thay đổi
            </button>
        </div>
    </form>
</div>

<script>
let sizeIndex = <?= !empty($product_sizes) ? count($product_sizes) : 1 ?>;

function addSize() {
    const container = document.getElementById('sizes-container');
    const newRow = document.createElement('div');
    newRow.className = 'size-row grid grid-cols-[1fr_1fr_0.5fr_auto] gap-2 md:gap-3 mb-2 items-center';

    newRow.innerHTML = `
    <div>
        <input type="text" name="sizes[${sizeIndex}][size]" class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all" placeholder="Size">
    </div>
    <div>
        <input type="text" name="sizes[${sizeIndex}][color]" class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all" placeholder="Màu sắc">
    </div>
    <div>
        <input type="number" name="sizes[${sizeIndex}][qty]" class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all" placeholder="SL" min="0" value="0" required>
    </div>
    <div>
        <button type="button" class="inline-flex items-center px-3 py-2 bg-red-100 text-red-600 rounded-lg font-semibold text-sm hover:bg-red-200 transition-all gap-2" onclick="removeSize(this)">
            <i class="fa-solid fa-trash"></i>
        </button>
    </div>
    `;

    container.appendChild(newRow);
    sizeIndex++;
}

function addGalleryInput() {
    const container = document.getElementById('gallery-inputs');
    const newDiv = document.createElement('div');
    newDiv.className = 'gallery-input-row mb-2';
    newDiv.innerHTML = `
    <div class="flex gap-2">
        <input type="file" name="gallery[]" class="w-full px-3 py-2 border border-slate-300 rounded-lg outline-none text-sm focus:border-red-600 transition-all" accept="image/*" multiple>
        <button type="button" class="inline-flex items-center px-3 py-2 bg-red-100 text-red-600 rounded-lg font-semibold text-sm hover:bg-red-200 transition-all gap-2" onclick="this.closest('.gallery-input-row').remove()">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    `;
    container.appendChild(newDiv);
}

function removeSize(button) {
    const container = document.getElementById('sizes-container');
    const rows = container.querySelectorAll('.size-row');
    if (rows.length > 1) {
        button.closest('.size-row').remove();
    } else {
        alert('Phải có ít nhất một dòng số lượng!');
    }
}
</script>

<?php include 'includes/footer.php'; ?>