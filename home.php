<?php
// Kết nối database và nhúng tệp hỗ trợ tính toán giá giảm
require_once "./config/db.php";
require_once "./src/helpers/discount_helpers.php";

// --- Thu thập các tham số lọc từ URL (GET) ---
$category_ids = $_GET['category_ids'] ?? [];
$brand_ids = $_GET['brand_ids'] ?? [];
$search = $_GET['search'] ?? ''; // Lọc theo từ khóa tìm kiếm
$order_by = ""; // Biến lưu điều kiện sắp xếp SQL

// Kiểm tra xem người dùng có đang thực hiện lọc/tìm kiếm hay không
$is_filtering = !empty($category_ids) || !empty($brand_ids) || !empty($search) || !empty($_GET['sort']);

// --- Xử lý logic sắp xếp sản phẩm ---
if (isset($_GET['sort'])) {
    if ($_GET['sort'] == 'low_high') {
    $order_by = "ORDER BY p.price ASC"; // Giá thấp đến cao
    } elseif ($_GET['sort'] == 'high_low') {
    $order_by = "ORDER BY p.price DESC"; // Giá cao đến thấp
    } elseif ($_GET['sort'] == 'best_selling') {
    $order_by = "ORDER BY total_sold DESC, p.id DESC"; // Bán chạy nhất
    }
}

// Các cột cần lấy để phục vụ việc tính toán hiển thị nhãn giảm giá (Sale Badge)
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

// --- Xử lý truy vấn dữ liệu ---
if ($is_filtering) {
    // CHẾ ĐỘ 1: Hiển thị danh sách sản phẩm theo bộ lọc (Listing Mode)
    $sql = "SELECT p.*, b.name AS brand_name, c.name AS category_name, $discount_cols,
    COALESCE(SUM(IF(o.status = 'completed', oi.quantity, 0)), 0) as total_sold
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN product_sizes ps ON p.id = ps.product_id
    LEFT JOIN order_items oi ON ps.id = oi.product_size_id
    LEFT JOIN orders o ON oi.order_id = o.id
    WHERE p.status = 1 AND c.status = 1 AND b.status = 1";

    if (!empty($category_ids)) {
        $ids_str = implode(',', array_map('intval', $category_ids));
        $sql .= " AND p.category_id IN ($ids_str)";
    }
    if (!empty($brand_ids)) {
        $ids_str = implode(',', array_map('intval', $brand_ids));
        $sql .= " AND p.brand_id IN ($ids_str)";
    }
    if (!empty($search)) {
    $sql .= " AND p.name LIKE '%" . $conn->real_escape_string($search) . "%'";
    }

    $min_price = $_GET['min_price'] ?? '';
    $max_price = $_GET['max_price'] ?? '';
    if (!empty($min_price)) {
        $sql .= " AND p.price >= " . floatval($min_price);
    }
    if (!empty($max_price)) {
        $sql .= " AND p.price <= " . floatval($max_price);
    }
    
    // --- Tính toán phân trang ---
    $limit = 15;
    $pg = isset($_GET['pg']) ? max(1, intval($_GET['pg'])) : 1;
    $offset = ($pg - 1) * $limit;

    // First, count total records for pagination
    $count_sql = "SELECT COUNT(DISTINCT p.id) as total
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.status = 1 AND c.status = 1 AND b.status = 1";
    
    if (!empty($category_ids)) { 
        $ids_str = implode(',', array_map('intval', $category_ids));
        $count_sql .= " AND p.category_id IN ($ids_str)"; 
    }
    if (!empty($brand_ids)) { 
        $ids_str = implode(',', array_map('intval', $brand_ids));
        $count_sql .= " AND p.brand_id IN ($ids_str)"; 
    }
    if (!empty($search)) { $count_sql .= " AND p.name LIKE '%" . $search . "%'"; }
    if (!empty($min_price)) { $count_sql .= " AND p.price >= " . floatval($min_price); }
    if (!empty($max_price)) { $count_sql .= " AND p.price <= " . floatval($max_price); }
    
    $count_res = $conn->query($count_sql);
    $total_records = $count_res->fetch_assoc()['total'];
    $total_pages = ceil($total_records / $limit);

    $sql .= " GROUP BY p.id $order_by LIMIT $limit OFFSET $offset";
    $result = $conn->query($sql);

    // Logic tiêu đề
    $title = "Kết quả tìm kiếm";
    if (isset($_GET['sort']) && $_GET['sort'] == 'best_selling') {
    $title = "Sản phẩm bán chạy";
    }
    
    if (!empty($category_ids) && count($category_ids) == 1) {
        $cat_res = $conn->query("SELECT name FROM categories WHERE id = " . intval($category_ids[0]));
        if ($cat_res && $cat_row = $cat_res->fetch_assoc()) {
            $title = $cat_row['name'];
        }
    } elseif (!empty($category_ids) && count($category_ids) > 1) {
        $title = "Nhiều danh mục";
    }
} else {
    // CHẾ ĐỘ 2: Hiển thị trang chủ chính (Landing Page Mode)
    
    // 1. Lấy danh sách 8 danh mục nổi bật nhất (dựa trên số lượng đã bán)
    $cats_sql = "SELECT c.*, COALESCE(SUM(IF(o.status = 'completed', oi.quantity, 0)), 0) as total_sold
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id
    LEFT JOIN product_sizes ps ON p.id = ps.product_id
    LEFT JOIN order_items oi ON ps.id = oi.product_size_id
    LEFT JOIN orders o ON oi.order_id = o.id
    WHERE c.status = 1
    GROUP BY c.id
    ORDER BY total_sold DESC, c.id DESC
    LIMIT 8";
    $cats_result = $conn->query($cats_sql);

    // 2. Lấy danh sách 5 sản phẩm bán chạy nhất hiện tại
    $best_seller_sql = "SELECT p.*, b.name AS brand_name, c.name AS category_name, $discount_cols, 
    COALESCE(SUM(IF(o.status = 'completed', oi.quantity, 0)), 0) as total_sold
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN product_sizes ps ON p.id = ps.product_id
    LEFT JOIN order_items oi ON ps.id = oi.product_size_id
    LEFT JOIN orders o ON oi.order_id = o.id
    WHERE p.status = 1 AND c.status = 1 AND b.status = 1
    GROUP BY p.id
    ORDER BY total_sold DESC, p.id DESC 
    LIMIT 5";
    $best_seller_result = $conn->query($best_seller_sql);

    // 3. Lấy danh sách các Banner quảng cáo đang hoạt động
    $banner_sql = "SELECT * FROM banners WHERE is_active = 1 ORDER BY display_order ASC, id DESC";
    $banner_result = $conn->query($banner_sql);

    // 4. Lấy danh sách 12 thương hiệu hàng đầu
    $brands_sql = "SELECT b.*, COALESCE(SUM(IF(o.status = 'completed', oi.quantity, 0)), 0) as total_sold
    FROM brands b
    LEFT JOIN products p ON b.id = p.brand_id
    LEFT JOIN product_sizes ps ON p.id = ps.product_id
    LEFT JOIN order_items oi ON ps.id = oi.product_size_id
    LEFT JOIN orders o ON oi.order_id = o.id
    WHERE b.status = 1
    GROUP BY b.id
    ORDER BY total_sold DESC, b.id DESC
    LIMIT 12";
    $brands_result = $conn->query($brands_sql);
}
?>

<main id="home-page" class="page-content active flex-1">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <?php if ($is_filtering): ?>
        <!-- === LISTING MODE (WITH SIDEBAR) === -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
            <!-- SIDEBAR -->
            <?php include "./includes/sidebar.php"; ?>

            <!-- PRODUCT LIST -->
            <div class="lg:col-span-9">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-10 gap-4">
                    <div>
                        <h2 class="text-3xl font-black uppercase italic tracking-tighter">
                            <?= htmlspecialchars($title) ?>
                        </h2>
                        <div class="h-1.5 w-12 bg-red-600 mt-2"></div>
                    </div>
                    <div class="flex items-center gap-4">
                        <form method="GET">
                            <input type="hidden" name="page" value="home">
                            <input type="hidden" name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                            <?php foreach ($category_ids as $id): ?>
                                <input type="hidden" name="category_ids[]" value="<?= htmlspecialchars($id) ?>">
                            <?php endforeach; ?>
                            <?php foreach ($brand_ids as $id): ?>
                                <input type="hidden" name="brand_ids[]" value="<?= htmlspecialchars($id) ?>">
                            <?php endforeach; ?>
                            <input type="hidden" name="min_price"
                                value="<?= htmlspecialchars($_GET['min_price'] ?? '') ?>">
                            <input type="hidden" name="max_price"
                                value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>">

                            <select name="sort" onchange="this.form.submit()"
                                class="text-[10px] font-black uppercase tracking-widest border-2 rounded-xl px-4 py-2 outline-none focus:border-red-600 bg-white cursor-pointer">
                                <option value="">Sắp xếp: Mặc định</option>
                                <option value="best_selling"
                                    <?= (isset($_GET['sort']) && $_GET['sort']=='best_selling')?'selected':'' ?>>Bán
                                    chạy nhất</option>
                                <option value="low_high"
                                    <?= (isset($_GET['sort']) && $_GET['sort']=='low_high')?'selected':'' ?>>Giá: Thấp
                                    đến Cao</option>
                                <option value="high_low"
                                    <?= (isset($_GET['sort']) && $_GET['sort']=='high_low')?'selected':'' ?>>Giá: Cao
                                    đến Thấp</option>
                            </select>
                        </form>
                    </div>
                </div>

                <div id="product-list" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-8">
                    <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <a href="?page=product_detail&id=<?= $row['id'] ?>" class="block group">
                        <div class="product-card bg-white rounded-[2.5rem] border border-gray-100 p-6 relative">
                            <div
                                class="overflow-hidden rounded-3xl mb-6 aspect-square bg-gray-50 flex items-center justify-center relative">
                                <img src="<?= htmlspecialchars($row['image']) ?>" class="w-full h-full object-cover">
                                <div
                                    class="absolute top-4 left-4 px-3 py-1 bg-white/90 backdrop-blur text-black text-[8px] font-black uppercase tracking-widest rounded-lg border border-gray-100">
                                    <?= htmlspecialchars($row['brand_name']) ?>
                                </div>
                                <?= display_sale_badge($row, 'absolute top-4 right-4 shadow-lg') ?>
                            </div>
                            <div>
                                <span class="text-[9px] font-black uppercase text-red-600 tracking-widest mb-1.5 block">
                                    <?= htmlspecialchars($row['category_name']) ?>
                                </span>
                                <h3
                                    class="font-bold mb-2 text-gray-900 truncate tracking-tight group-hover:text-red-600 transition">
                                    <?= htmlspecialchars($row['name']) ?>
                                </h3>
                                <div class="mt-5 pt-5 border-t border-gray-100">
                                    <?= display_product_price($row) ?>
                                </div>
                            </div>
                        </div>
                    </a>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <p class="text-center text-gray-500 col-span-3">Không có sản phẩm nào!</p>
                    <?php endif; ?>
                </div>

                <!-- Phân trang -->
                <?php if (isset($total_pages) && $total_pages > 1): ?>
                <div class="flex justify-center items-center gap-2 mt-16">
                    <?php 
                        $query_params = $_GET;
                        unset($query_params['pg']); 
                        $base_url = "?" . http_build_query($query_params);
                    ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $pg): ?>
                    <span
                        class="w-10 h-10 flex items-center justify-center bg-red-600 text-white font-black rounded-xl shadow-lg shadow-red-600/20">
                        <?= $i ?>
                    </span>
                    <?php else: ?>
                    <a href="<?= $base_url . "&pg=" . $i ?>"
                        class="w-10 h-10 flex items-center justify-center text-gray-400 font-bold hover:text-red-600 hover:bg-red-50 transition-all rounded-xl">
                        <?= $i ?>
                    </a>
                    <?php endif; ?>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php else: ?>
        <!-- === LANDING MODE (WIREFRAME STYLE) === -->

        <!-- 1. HERO SECTION -->
        <div class="mb-16">
            <?php if ($banner_result && $banner_result->num_rows > 0): ?>
            <div
                class="relative w-full h-[300px] md:h-[400px] rounded-3xl overflow-hidden group shadow-lg border-2 border-white/50">
                <!-- Slider Container -->
                <div id="hero-slider" class="w-full h-full relative cursor-pointer">
                    <?php 
                        $i = 0;
                        while ($banner = $banner_result->fetch_assoc()): 
                        $activeClass = ($i === 0) ? 'opacity-100 z-10' : 'opacity-0 z-0';
                    ?>
                    <a href="<?= !empty($banner['link']) ? htmlspecialchars($banner['link']) : '#' ?>"
                        class="absolute inset-0 w-full h-full transition-opacity duration-700 ease-in-out <?= $activeClass ?> banner-slide bg-gray-100 flex items-center justify-center overflow-hidden"
                        data-index="<?= $i ?>">
                        <!-- 1. Blurred Background (Fill space) -->
                        <div class="absolute inset-0 bg-cover bg-center blur-xl scale-110 opacity-60"
                            style="background-image: url('<?= htmlspecialchars($banner['image']) ?>');"></div>

                        <!-- 2. Main Image (Contain - Full view) -->
                        <img src="<?= htmlspecialchars($banner['image']) ?>"
                            alt="<?= htmlspecialchars($banner['title']) ?>"
                            class="relative w-full h-full object-contain z-10 drop-shadow-xl hover:scale-[1.02] transition-transform duration-700">

                        <?php if (empty($banner['link'])): ?>
                        <div class="absolute inset-0 bg-black/10 z-20 pointer-events-none"></div>
                        <div class="absolute bottom-0 left-0 right-0 p-8 pb-12 z-30 text-center">
                            <h3 class="text-white text-xl md:text-3xl font-black uppercase tracking-widest drop-shadow-[0_2px_2px_rgba(0,0,0,0.8)]"
                                style="text-shadow: 0 0 20px rgba(0,0,0,0.5);">
                                <?= htmlspecialchars($banner['title']) ?>
                            </h3>
                        </div>
                        <?php endif; ?>
                    </a>
                    <?php 
                        $i++;
                        endwhile; 
                        ?>
                </div>

                <!-- Navigation Dots (Only if > 1 banner) -->
                <?php if ($i > 1): ?>
                <div class="absolute bottom-4 left-1/2 transform -translate-x-1/2 flex gap-2 z-20">
                    <?php for ($j = 0; $j < $i; $j++): ?>
                    <button onclick="switchBanner(<?= $j ?>)"
                        class="w-3 h-3 rounded-full bg-white/50 hover:bg-white transition-all duration-300 backdrop-blur-sm slider-dot <?= $j === 0 ? 'bg-white w-8' : '' ?>"
                        data-index="<?= $j ?>"></button>
                    <?php endfor; ?>
                </div>

                <!-- Arrows -->
                <button onclick="prevBanner()"
                    class="absolute left-4 top-1/2 transform -translate-y-1/2 bg-white/30 hover:bg-white/80 backdrop-blur-md w-10 h-10 rounded-full flex items-center justify-center text-white hover:text-black transition-all opacity-0 group-hover:opacity-100 z-20">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>
                <button onclick="nextBanner()"
                    class="absolute right-4 top-1/2 transform -translate-y-1/2 bg-white/30 hover:bg-white/80 backdrop-blur-md w-10 h-10 rounded-full flex items-center justify-center text-white hover:text-black transition-all opacity-0 group-hover:opacity-100 z-20">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>

                <script>
                let currentSlide = 0;
                const totalSlides = <?= $i ?>;
                let slideInterval;

                function switchBanner(index) {
                    if (index >= totalSlides) index = 0;
                    if (index < 0) index = totalSlides - 1;

                    currentSlide = index;

                    // Cập nhật hình ảnh
                    document.querySelectorAll('.banner-slide').forEach(slide => {
                        slide.classList.remove('opacity-100', 'z-10');
                        slide.classList.add('opacity-0', 'z-0');
                    });
                    const activeSlide = document.querySelector(`.banner-slide[data-index="${index}"]`);
                    activeSlide.classList.remove('opacity-0', 'z-0');
                    activeSlide.classList.add('opacity-100', 'z-10');

                    // Cập nhật dấu chấm (dot)
                    document.querySelectorAll('.slider-dot').forEach(dot => {
                        dot.classList.remove('bg-white', 'w-8');
                        dot.classList.add('bg-white/50');
                    });
                    const activeDot = document.querySelector(`.slider-dot[data-index="${index}"]`);
                    activeDot.classList.remove('bg-white/50');
                    activeDot.classList.add('bg-white', 'w-8');

                    resetTimer();
                }

                function nextBanner() {
                    switchBanner(currentSlide + 1);
                }

                function prevBanner() {
                    switchBanner(currentSlide - 1);
                }

                function resetTimer() {
                    clearInterval(slideInterval);
                    slideInterval = setInterval(nextBanner, 5000);
                }

                // Bắt đầu chuyển slide tự động
                resetTimer();
                </script>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <!-- Placeholder if no banners -->
            <div
                class="w-full h-[300px] md:h-[400px] bg-gradient-to-tr from-gray-200 to-gray-100 rounded-3xl flex items-center justify-center border-2 border-gray-100 relative overflow-hidden group">
                <div class="text-center p-8">
                    <i class="fa-regular fa-image text-8xl text-gray-300 mb-4"></i>
                    <p class="text-gray-400 font-bold uppercase tracking-widest">Banner quảng cáo</p>
                    <p class="text-gray-400 text-xs mt-2">(Chưa có banner nào được kích hoạt)</p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- 2. CATEGORIES SECTION -->
        <div class="mb-16">
            <!-- Section Header -->
            <div class="text-center mb-10">
                <h2 class="text-xl font-bold text-gray-800 uppercase tracking-widest">Danh mục hot</h2>
                <div class="h-1 w-12 bg-red-500 mx-auto mt-4 rounded-full"></div>
            </div>
            <div class="flex flex-wrap justify-center gap-6 sm:gap-10">
                <?php if ($cats_result && $cats_result->num_rows > 0): ?>
                <?php while($cat = $cats_result->fetch_assoc()): ?>
                <!-- Use category_id filter when clicking -->
                <a href="?page=home&category_ids[]=<?= $cat['id'] ?>"
                    class="flex flex-col items-center group cursor-pointer transition-transform duration-300 hover:translate-y-[-5px]">
                    <div
                        class="w-16 h-16 sm:w-20 sm:h-20 bg-gray-50 rounded-2xl flex items-center justify-center mb-3 group-hover:bg-red-50 group-hover:shadow-md transition-all border border-gray-100 overflow-hidden relative">
                        <?php if (!empty($cat['image'])): ?>
                        <img src="<?= htmlspecialchars($cat['image']) ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                        <i
                            class="fa-solid fa-bag-shopping text-2xl text-gray-400 group-hover:text-red-500 transition-colors"></i>
                        <?php endif; ?>
                    </div>
                    <span
                        class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-gray-500 group-hover:text-red-600 transition-colors text-center line-clamp-1 max-w-[80px]">
                        <?= htmlspecialchars($cat['name']) ?>
                    </span>
                </a>
                <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- 3. BEST SELLERS SECTION -->
        <div class="mb-12">
            <!-- Section Header -->
            <div class="text-center mb-10">
                <h2 class="text-xl font-bold text-gray-800 uppercase tracking-widest">Sản phẩm bán chạy</h2>
                <div class="h-1 w-12 bg-red-500 mx-auto mt-4 rounded-full"></div>
            </div>

            <!-- Products Grid -->
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-6">
                <?php if ($best_seller_result && $best_seller_result->num_rows > 0): ?>
                <?php while($p = $best_seller_result->fetch_assoc()): ?>
                <a href="?page=product_detail&id=<?= $p['id'] ?>" class="block group h-full">
                    <div
                        class="bg-white rounded-xl border border-gray-100 p-4 hover:shadow-xl transition-all duration-300 h-full flex flex-col hover:-translate-y-1">
                        <!-- Image -->
                        <div
                            class="aspect-square bg-gray-50 rounded-lg mb-4 flex items-center justify-center overflow-hidden relative">
                            <img src="<?= htmlspecialchars($p['image']) ?>"
                                class="w-full h-full object-contain mix-blend-multiply transition-transform duration-500 group-hover:scale-110">
                            <?= display_sale_badge($p, 'absolute top-2 right-2 shadow-lg') ?>
                        </div>
                        <!-- Info -->
                        <div class="mt-auto">
                            <h3
                                class="text-xs font-semibold text-gray-600 mb-2 truncate group-hover:text-red-600 transition-colors uppercase tracking-tight">
                                <?= htmlspecialchars($p['name']) ?>
                            </h3>
                            <div class="flex flex-col gap-1">
                                <?= display_product_price($p) ?>
                            </div>
                        </div>
                    </div>
                </a>
                <?php endwhile; ?>
                <?php else: ?>
                <div class="col-span-full">
                    <p class="text-center text-gray-500 italic py-10">Chưa có sản phẩm nào.</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- View More Button -->
            <div class="text-center mt-12">
                <a href="?page=home&sort=best_selling"
                    class="inline-block px-8 py-3 bg-red-600 text-white font-black uppercase tracking-widest rounded-xl hover:bg-red-700 transition-all shadow-lg hover:shadow-red-200 group/btn">
                    Xem thêm
                    <i class="fa-solid fa-arrow-right ml-2 group-hover/btn:translate-x-1 transition-transform"></i>
                </a>
            </div>
        </div>

        <!-- 4. FEATURED BRANDS SECTION -->
        <div class="mb-16">
            <!-- Section Header -->
            <div class="text-center mb-10">
                <h2 class="text-xl font-bold text-gray-800 uppercase tracking-widest">Thương hiệu nổi bật</h2>
                <div class="h-1 w-12 bg-red-500 mx-auto mt-4 rounded-full"></div>
            </div>

            <!-- Brands Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                <?php if ($brands_result && $brands_result->num_rows > 0): ?>
                <?php while($brand = $brands_result->fetch_assoc()): ?>
                <a href="?page=home&brand_ids[]=<?= $brand['id'] ?>" class="block group">
                    <div
                        class="bg-[#f5f5f5] rounded-xl h-32 flex items-center justify-center transition-all duration-300 hover:shadow-md hover:bg-white hover:-translate-y-1 overflow-hidden">
                        <?php if (!empty($brand['image'])): ?>
                        <img src="<?= htmlspecialchars($brand['image']) ?>"
                            alt="<?= htmlspecialchars($brand['name']) ?>"
                            class="w-full h-full object-cover mix-blend-multiply transition-transform duration-300 group-hover:scale-110">
                        <?php else: ?>
                        <span
                            class="text-gray-400 font-bold uppercase tracking-widest text-[10px]"><?= htmlspecialchars($brand['name']) ?></span>
                        <?php endif; ?>
                    </div>
                </a>
                <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php endif; ?>

    </div>
</main>

<?php $conn->close(); ?>