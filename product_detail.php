<?php
require_once "./config/db.php";
require_once "./src/helpers/discount_helpers.php";

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    echo "<div class='text-center py-16 text-gray-500 text-lg'>Sản phẩm không tồn tại.</div>";
    exit;
}

$discount_cols = "
    b.discount_percent as brand_discount_percent,
    b.discount_start_date as brand_discount_start_date,
    b.discount_end_date as brand_discount_end_date,
    b.discount_label as brand_discount_label,
    c.discount_percent as cat_discount_percent,
    c.discount_start_date as cat_discount_start_date,
    c.discount_end_date as cat_discount_end_date,
    c.discount_label as cat_discount_label
";

// Lấy thông tin chi tiết sản phẩm
$sql = "SELECT p.*, b.name AS brand_name, c.name AS category_name, $discount_cols 
        FROM products p
        LEFT JOIN brands b ON p.brand_id = b.id
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.id = $product_id AND p.status = 1";

$result = $conn->query($sql);
if (!$result || $result->num_rows == 0) {
    echo "<div class='text-center py-16 text-gray-500 text-lg'>Không tìm thấy sản phẩm.</div>";
    exit;
}

$product = $result->fetch_assoc();

// Lấy tổng số lượng sản phẩm này đã bán 
$sold_sql = "SELECT SUM(oi.quantity) as total_sold 
             FROM order_items oi
             JOIN orders o ON oi.order_id = o.id
             JOIN product_sizes ps ON oi.product_size_id = ps.id
             WHERE ps.product_id = $product_id AND o.status = 'completed'";
$sold_res = $conn->query($sold_sql);
$sold_count = 0;
if ($sold_res) {
    $row = $sold_res->fetch_assoc();
    $sold_count = intval($row['total_sold']);
}

// Lấy danh sách kích thước (Size) và màu sắc còn hàng của sản phẩm
$size_sql = "SELECT * FROM product_sizes WHERE product_id = $product_id AND stock > 0 ORDER BY size ASC";
$size_result = $conn->query($size_sql);
$sizes = [];
if ($size_result) {
    while ($s = $size_result->fetch_assoc()) {
        $sizes[] = $s;
    }
}

// Lấy danh sách ảnh bổ sung trong thư viện ảnh (Gallery)
$gallery_sql = "SELECT image_path FROM product_images WHERE product_id = $product_id ORDER BY display_order ASC";
$gallery_result = $conn->query($gallery_sql);
$gallery_images = [];
$gallery_images[] = $product['image']; // Sử dụng ảnh đại diện là ảnh đầu tiên
if ($gallery_result) {
    while ($g = $gallery_result->fetch_assoc()) {
        $gallery_images[] = $g['image_path'];
    }
}

// Lấy danh sách sản phẩm liên quan
$related_sql = "SELECT p.*, b.name AS brand_name, c.name AS category_name, $discount_cols 
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.category_id = {$product['category_id']} AND p.id != $product_id AND p.status = 1
                LIMIT 4";
$related_result = $conn->query($related_sql);

// Lấy danh sách đánh giá của khách hàng cho sản phẩm này
$reviews_sql = "SELECT r.*, u.full_name 
                FROM reviews r 
                JOIN users u ON r.user_id = u.id 
                WHERE r.product_id = $product_id 
                ORDER BY r.created_at DESC";
$reviews_result = $conn->query($reviews_sql);

// Tính điểm đánh giá trung bình và tổng số lượt đánh giá
$avg_rating_sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM reviews WHERE product_id = $product_id";
$avg_rating_res = $conn->query($avg_rating_sql)->fetch_assoc();
$avg_rating = round($avg_rating_res['avg_rating'], 1);
$review_count = $avg_rating_res['count'];
?>

<main class="flex-1 bg-white">
    <!-- Breadcrumbs -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <nav class="text-gray-500 font-medium">
            <a href="index.php" class="hover:text-red-600 transition">Trang chủ</a>
            <span class="mx-2">/</span>
            <a href="index.php?category_id=<?= $product['category_id'] ?>"
                class="hover:text-red-600 transition"><?= htmlspecialchars($product['category_name']) ?></a>
            <span class="mx-2">/</span>
            <span class="text-gray-900"><?= htmlspecialchars($product['name']) ?></span>
        </nav>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
            <!-- CỘT TRÁI: HÌNH ẢNH (5 phần) -->
            <div class="lg:col-span-5">
                <!-- Main Image Area -->
                <div
                    class="bg-white rounded-3xl flex items-center justify-center p-8 mb-6 border border-gray-100 overflow-hidden relative">
                    <img id="mainProductImage" src="<?= htmlspecialchars($gallery_images[0]) ?>"
                        alt="<?= htmlspecialchars($product['name']) ?>"
                        class="w-full h-full object-contain aspect-square transition-transform duration-700">
                    <?= display_sale_badge($product, 'absolute top-6 right-6 shadow-xl') ?>
                </div>

                <!-- Thumbnails Bar -->
                <?php if (count($gallery_images) > 1): ?>
                <div class="flex gap-4 overflow-x-auto pb-4 no-scrollbar scroll-smooth snap-x">
                    <?php foreach ($gallery_images as $index => $img_path): ?>
                    <div class="thumbnail-item flex-shrink-0 w-20 h-20 bg-gray-50 rounded-2xl border-2 snap-start <?= $index === 0 ? 'border-red-600' : 'border-transparent' ?> p-1.5 cursor-pointer hover:bg-white hover:shadow-md transition-all duration-300"
                        onclick="switchMajorImage('<?= htmlspecialchars($img_path) ?>', this)">
                        <img src="<?= htmlspecialchars($img_path) ?>" class="w-full h-full object-contain rounded-xl">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- CỘT PHẢI: THÔNG TIN (7 phần) -->
            <div class="lg:col-span-7">
                <h1 class="text-2xl md:text-3xl font-bold mb-2 text-gray-900"><?= htmlspecialchars($product['name']) ?>
                </h1>

                <!-- Rating & Sold Count -->
                <div class="flex items-center gap-4 mb-6 pb-6 border-b border-gray-100">
                    <?php if ($review_count > 0): ?>
                    <div class="flex items-center gap-1.5 border-r border-gray-200 pr-4">
                        <span class="text-red-600 font-black text-lg underline italic"><?= $avg_rating ?></span>
                        <div class="flex text-red-600 text-xs gap-0.5">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fa-<?= $i <= round($avg_rating) ? 'solid' : 'regular' ?> fa-star"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="border-r border-gray-200 pr-4 text-gray-600">
                        <span class="text-black font-bold border-b border-black"><?= $review_count ?></span> Đánh giá
                    </div>
                    <?php endif; ?>
                    <div class="text-gray-600">
                        Đã bán <span
                            class="text-black font-bold"><?= $sold_count > 0 ? (number_format($sold_count) . '+') : '0' ?></span>
                    </div>
                </div>

                <?php
                // Tính toán giá giảm
                $active_discount = get_active_discount($product);
                $original_price = $product['price'];
                $discounted_price = get_discounted_price($product);
                ?>

                <!-- Giá -->
                <div class="bg-gray-50 p-4 rounded-xl mb-8">
                    <?php if ($active_discount): ?>
                    <div class="flex items-center gap-3 mb-1">
                        <span
                            class="text-gray-400 line-through text-lg"><?= number_format($original_price, 0, ',', '.') ?>₫</span>
                        <span
                            class="bg-red-100 text-red-600 text-xs font-bold px-2 py-0.5 rounded">-<?= number_format($active_discount['percent'], 0) ?>%</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <p class="text-3xl font-black text-red-600">
                            <?= number_format($discounted_price, 0, ',', '.') ?>₫
                        </p>
                    </div>
                    <?php else: ?>
                    <p class="text-3xl font-black text-red-600">
                        <?= number_format($original_price, 0, ',', '.') ?>₫
                    </p>
                    <?php endif; ?>
                </div>

                <!-- FORM chọn Size và Thêm vào giỏ -->
                <form id="add-to-cart-form" action="./handlers/cart_handler.php" method="POST">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

                    <?php
                    $has_default_only = (count($sizes) == 1 && $sizes[0]['size'] == 'Mặc định' && empty($sizes[0]['color']));
                    $unique_colors = [];
                    foreach ($sizes as $s) {
                        if (!empty($s['color'])) {
                            $unique_colors[] = $s['color'];
                        }
                    }
                    $unique_colors = array_unique($unique_colors);
                    ?>

                    <!-- Chọn Màu sắc -->
                    <?php if (!empty($unique_colors)): ?>
                    <div class="mb-6">
                        <div class="flex items-center gap-6">
                            <span class="font-medium text-gray-500 w-20">Màu sắc</span>
                            <div class="flex flex-wrap gap-3">
                                <?php
                                    $c_idx = 0;
                                    foreach ($unique_colors as $color_name):
                                        ?>
                                <label class="cursor-pointer relative group">
                                    <input type="radio" name="selected_color"
                                        value="<?= htmlspecialchars($color_name) ?>" class="peer sr-only color-radio"
                                        <?= $c_idx === 0 ? 'checked' : '' ?>
                                        onchange="filterSizesByColor('<?= htmlspecialchars($color_name) ?>')">
                                    <div
                                        class="flex items-center gap-2 px-3 py-1.5 border border-gray-200 rounded-full hover:border-red-600 peer-checked:border-red-600 peer-checked:bg-red-50 transition-all">
                                        <span class="text-xs font-bold"><?= htmlspecialchars($color_name) ?></span>
                                    </div>
                                </label>
                                <?php
                                        $c_idx++;
                                    endforeach;
                                    ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Chọn Kích thước -->
                    <div class="mb-8">
                        <div class="flex items-center gap-6 mb-4">
                            <span class="font-medium text-gray-500 w-20">Kích thước</span>
                            <?php if (!$has_default_only): ?>
                            <div class="flex flex-wrap gap-2" id="size-options-container">
                                <?php if (!empty($sizes)): ?>
                                <?php foreach ($sizes as $index => $s): ?>
                                <label class="cursor-pointer relative size-option-wrapper"
                                    data-color="<?= htmlspecialchars($s['color'] ?? '') ?>">
                                    <input type="radio" name="product_size_id" value="<?= $s['id'] ?>"
                                        data-stock="<?= $s['stock'] ?>" class="peer sr-only size-radio" required>
                                    <div
                                        class="min-w-[3rem] h-9 px-3 flex items-center justify-center border border-gray-200 rounded hover:border-red-500 peer-checked:border-red-600 peer-checked:text-red-600 peer-checked:bg-red-50 transition-all font-medium">
                                        <?= htmlspecialchars($s['size']) ?>
                                    </div>
                                </label>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <p class="text-red-500 italic">Hết hàng</p>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <!-- Mặc định -->
                            <input type="hidden" name="product_size_id" value="<?= $sizes[0]['id'] ?>">
                            <span class="font-medium text-black">Tiêu chuẩn</span>
                            <?php endif; ?>
                        </div>

                        <!-- Chọn Số lượng -->
                        <div class="flex items-center gap-6">
                            <span class="font-medium text-gray-500 w-20">Số lượng</span>
                            <div class="flex items-center border border-gray-300 rounded">
                                <button type="button" onclick="changeQty(-1)"
                                    class="w-8 h-8 flex items-center justify-center text-gray-600 hover:bg-gray-100 hover:text-red-600 transition">-</button>
                                <input type="number" name="quantity" id="quantity" value="1" min="1" max="99"
                                    class="w-12 h-8 text-center font-bold border-l border-r border-gray-300 outline-none appearance-none"
                                    style="-moz-appearance: textfield;">
                                <button type="button" onclick="changeQty(1)"
                                    class="w-8 h-8 flex items-center justify-center text-gray-600 hover:bg-gray-100 hover:text-red-600 transition">+</button>
                            </div>
                            <span class="text-xs text-gray-400">
                                <span
                                    id="stock-count" class="transition-all duration-300 inline-block"><?= isset($sizes[0]) ? number_format($sizes[0]['stock']) : 0 ?></span>
                                sản phẩm có sẵn
                            </span>
                        </div>
                    </div>

                    <!-- Buttons Action -->
                    <?php if (!empty($sizes)): ?>
                    <div class="flex items-center gap-4">
                        <button type="button" id="add-to-cart-btn"
                            class="flex-1 bg-red-50 border border-red-600 text-red-600 font-bold py-3 px-6 rounded hover:bg-red-100 transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-cart-plus"></i> Thêm vào giỏ
                        </button>
                        <button type="submit"
                            class="flex-1 bg-red-600 text-white font-bold py-3 px-6 rounded hover:bg-red-700 transition shadow-lg hover:shadow-xl">
                            Mua ngay
                        </button>
                    </div>
                    <?php else: ?>
                    <button type="button" disabled
                        class="w-full bg-gray-300 text-white font-bold py-3 rounded cursor-not-allowed">
                        Hết hàng
                    </button>
                    <?php endif; ?>
                </form>

                <!-- Guarantee helper -->
                <div class="mt-8 pt-6 border-t border-gray-100 grid grid-cols-3 gap-4 text-center">
                    <div>
                        <i class="fa-solid fa-rotate-left text-red-500 mb-2 text-xl"></i>
                        <p class="text-xs text-gray-600">Đổi trả 7 ngày</p>
                    </div>
                    <div>
                        <i class="fa-solid fa-medal text-red-500 mb-2 text-xl"></i>
                        <p class="text-xs text-gray-600">Hàng chính hãng</p>
                    </div>
                    <div>
                        <i class="fa-solid fa-truck-fast text-red-500 mb-2 text-xl"></i>
                        <p class="text-xs text-gray-600">Giao nhanh</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- MÔ TẢ SẢN PHẨM (Mới - Full width layout) -->
        <div class="mt-12 bg-gray-50 rounded-2xl p-8">
            <h2 class="text-xl font-bold uppercase mb-6 border-b border-gray-200 pb-2 inline-block">Mô tả sản phẩm</h2>
            <div class="text-gray-700 leading-relaxed space-y-4">
                <?php if (!empty($product['description'])): ?>
                <?= nl2br(htmlspecialchars($product['description'])) ?>
                <?php else: ?>
                <p class="text-gray-500 italic">Chưa có mô tả chi tiết cho sản phẩm này.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- ĐÁNH GIÁ SẢN PHẨM -->
        <div class="mt-12 bg-white rounded-2xl p-8 border border-gray-100">
            <h2 class="text-xl font-bold uppercase mb-8 border-b border-gray-200 pb-2 inline-block">Đánh giá khách hàng
            </h2>

            <?php if ($reviews_result && $reviews_result->num_rows > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-12 gap-10">
                <!-- Tổng quan -->
                <div
                    class="md:col-span-4 bg-red-50/50 p-8 rounded-3xl flex flex-col items-center justify-center text-center">
                    <div class="text-5xl font-black text-red-600 mb-2 italic"><?= $avg_rating ?> <span
                            class="text-2xl text-red-400">/ 5</span></div>
                    <div class="flex text-yellow-500 text-xl gap-1 mb-4">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fa-<?= $i <= round($avg_rating) ? 'solid' : 'regular' ?> fa-star"></i>
                        <?php endfor; ?>
                    </div>
                    <p class="text-gray-600 font-medium">Dựa trên <span
                            class="font-bold text-black"><?= $review_count ?></span> nhận xét</p>
                </div>

                <!-- Danh sách đánh giá -->
                <div class="md:col-span-8 space-y-8">
                    <?php while ($rev = $reviews_result->fetch_assoc()): ?>
                    <div class="border-b border-gray-100 pb-8 last:border-0 last:pb-0">
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <div class="font-bold text-gray-900 mb-1"><?= htmlspecialchars($rev['full_name']) ?>
                                </div>
                                <div class="flex text-yellow-400 text-xs gap-0.5">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fa-<?= $i <= $rev['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <span class="text-xs text-gray-400 font-medium">
                                <?= date('d/m/Y', strtotime($rev['created_at'])) ?>
                            </span>
                        </div>
                        <?php if (!empty($rev['comment'])): ?>
                        <p class="text-gray-600 leading-relaxed italic bg-gray-50 p-4 rounded-2xl">
                            "<?= nl2br(htmlspecialchars($rev['comment'])) ?>"
                        </p>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="text-center py-10">
                <div class="text-5xl text-gray-200 mb-4"><i class="fa-solid fa-comment-slash"></i></div>
                <p class="text-gray-500 italic">Sản phẩm chưa có đánh giá nào. Hãy là người đầu tiên đánh giá!</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- SẢN PHẨM LIÊN QUAN -->
        <?php if ($related_result && $related_result->num_rows > 0): ?>
        <div class="mt-16 pt-10 border-t border-gray-100">
            <h2 class="text-xl font-bold uppercase mb-8 text-center text-gray-800 tracking-wider">Sản phẩm tương tự</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                <?php while ($rel = $related_result->fetch_assoc()): ?>
                <a href="?page=product_detail&id=<?= $rel['id'] ?>"
                    class="block bg-white border border-gray-100 rounded-xl p-4 hover:shadow-lg transition group">
                    <div
                        class="aspect-square bg-gray-50 rounded-lg mb-4 flex items-center justify-center overflow-hidden relative">
                        <img src="<?= htmlspecialchars($rel['image']) ?>"
                            class="w-full h-full object-contain mix-blend-multiply group-hover:scale-110 transition-transform duration-500">
                        <?= display_sale_badge($rel, 'absolute top-2 right-2 text-[10px]') ?>
                    </div>
                    <div>
                        <h3 class="font-semibold mb-1 text-gray-900 truncate group-hover:text-red-600 transition">
                            <?= htmlspecialchars($rel['name']) ?>
                        </h3>
                        <?= display_product_price($rel) ?>
                    </div>
                </a>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<script>
function changeQty(delta) {
    const input = document.getElementById('quantity');
    let val = parseInt(input.value) || 1;
    val += delta;
    if (val < 1) val = 1;

    // Giới hạn theo stock hiện tại
    const selectedSize = document.querySelector('input[name="product_size_id"]:checked');
    const maxStock = selectedSize ? parseInt(selectedSize.dataset.stock) : 99;

    if (val > maxStock) val = maxStock;
    if (val > 99) val = 99;
    input.value = val;
}

// Cập nhật số lượng có sẵn khi đổi size
function updateStockLabel(stock) {
    const stockEl = document.getElementById('stock-count');
    stockEl.innerText = parseInt(stock).toLocaleString('vi-VN');
    
    // Hiệu ứng highlight khi số lượng thay đổi
    stockEl.classList.add('text-red-600', 'scale-110');
    setTimeout(() => {
        stockEl.classList.remove('text-red-600', 'scale-110');
    }, 300);

    const qtyInput = document.getElementById('quantity');
    if (parseInt(qtyInput.value) > parseInt(stock)) {
        qtyInput.value = stock > 0 ? stock : 1;
    }
    qtyInput.max = stock;

    // Nếu hết hàng thì disable nút
    const addToCartBtn = document.getElementById('add-to-cart-btn');
    const buyNowBtn = document.querySelector('button[type="submit"]');
    if (parseInt(stock) <= 0) {
        if (addToCartBtn) addToCartBtn.disabled = true;
        if (buyNowBtn) {
            buyNowBtn.disabled = true;
            buyNowBtn.innerText = 'Hết hàng';
            buyNowBtn.classList.add('bg-gray-300');
            buyNowBtn.classList.remove('bg-red-600');
        }
    }
}

document.querySelectorAll('.size-radio').forEach(radio => {
    radio.addEventListener('change', function() {
        updateStockLabel(this.dataset.stock);
    });
});

function filterSizesByColor(colorName) {
    const sizeWrappers = document.querySelectorAll('.size-option-wrapper');
    let firstVisibleSize = null;

    sizeWrappers.forEach(wrapper => {
        if (wrapper.dataset.color === colorName || wrapper.dataset.color === '') {
            wrapper.style.display = 'block';
            if (!firstVisibleSize) {
                firstVisibleSize = wrapper.querySelector('input');
            }
        } else {
            wrapper.style.display = 'none';
        }
    });

    // Tự động chọn size đầu tiên của màu mới
    if (firstVisibleSize) {
        firstVisibleSize.checked = true;
        updateStockLabel(firstVisibleSize.dataset.stock);
    } else {
        document.getElementById('stock-count').innerText = '0';
    }
}

// Chạy lọc khi load trang nếu có màu
window.addEventListener('load', () => {
    const activeColor = document.querySelector('.color-radio:checked');
    if (activeColor) {
        filterSizesByColor(activeColor.value);
    } else {
        // Nếu không có màu, chọn size đầu tiên
        const firstSize = document.querySelector('.size-radio');
        if (firstSize) {
            firstSize.checked = true;
            updateStockLabel(firstSize.dataset.stock);
        }
    }
});

// Xử lý thêm vào giỏ hàng bằng AJAX
const addToCartBtn = document.getElementById('add-to-cart-btn');
if (addToCartBtn) {
    addToCartBtn.addEventListener('click', async function() {
        const form = document.getElementById('add-to-cart-form');
        const formData = new FormData(form);
        formData.append('ajax', '1');

        if (!formData.get('product_size_id')) {
            Swal.fire({
                icon: 'warning',
                title: 'Opps...',
                text: 'Vui lòng chọn kích thước!'
            });
            return;
        }

        try {
            const response = await fetch('./handlers/cart_handler.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            if (data.success) {
                // Hiển thị thông báo thành công
                Swal.fire({
                    icon: 'success',
                    title: 'Thành công!',
                    text: data.message,
                    showConfirmButton: false,
                    timer: 1500
                });

                // Cập nhật tồn kho trên giao diện
                if (data.new_stock !== undefined) {
                    const selectedSize = document.querySelector('input[name="product_size_id"]:checked');
                    if (selectedSize) {
                        selectedSize.dataset.stock = data.new_stock; // Cập nhật attribute
                        updateStockLabel(data.new_stock); // Cập nhật label và input max
                    }
                }

                // Cập nhật số lượng trên header
                const cartCountNav = document.getElementById('cart-count-nav');
                if (cartCountNav) {
                    cartCountNav.textContent = data.cart_count;
                    cartCountNav.classList.remove('hidden');
                    // Hiệu ứng nhẹ để người dùng chú ý
                    cartCountNav.style.transform = 'scale(1.2)';
                    setTimeout(() => {
                        cartCountNav.style.transform = 'scale(1)';
                    }, 200);
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Lỗi',
                    text: data.message || 'Không thể thêm vào giỏ hàng'
                });
            }
        } catch (error) {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Lỗi',
                text: 'Đã có lỗi xảy ra vui lòng thử lại sau.'
            });
        }
    });
}

function switchMajorImage(src, thumb) {
    const mainImg = document.getElementById('mainProductImage');
    if (mainImg) mainImg.src = src;
    document.querySelectorAll('.thumbnail-item').forEach(item => {
        item.classList.remove('border-red-600');
        item.classList.add('border-transparent');
    });
    thumb.classList.remove('border-transparent');
    thumb.classList.add('border-red-600');
}
</script>

<style>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}

.no-scrollbar {
    -ms-overflow-style: none;
    /* IE and Edge */
    scrollbar-width: none;
    /* Firefox */
}
</style>

<?php $conn->close(); ?>