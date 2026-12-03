<?php
require_once "./config/db.php";
require_once "./src/helpers/discount_helpers.php";


// --- Lấy dữ liệu lọc từ GET ---
$category_ids = $_GET['category_ids'] ?? [];
$brand_ids = $_GET['brand_ids'] ?? [];
$search = $_GET['search'] ?? '';
$order_by = "ORDER BY p.id DESC";

// --- Xử lý sắp xếp ---
if (isset($_GET['sort'])) {
    if ($_GET['sort'] == 'low_high') {
    $order_by = "ORDER BY p.price ASC";
    } elseif ($_GET['sort'] == 'high_low') {
    $order_by = "ORDER BY p.price DESC";
    } elseif ($_GET['sort'] == 'best_selling') {
    $order_by = "ORDER BY total_sold DESC, p.id DESC";
    }
}

// Các cột dữ liệu để xử lý logic giảm giá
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

// --- Xây dựng câu truy vấn ---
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
    $sql .= " AND p.name LIKE '%" . $search . "%'";
}

$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
if (!empty($min_price)) {
    $sql .= " AND p.price >= " . floatval($min_price);
}
if (!empty($max_price)) {
    $sql .= " AND p.price <= " . floatval($max_price);
}

// --- Phân trang --- 
$limit = 15;
$pg = isset($_GET['pg']) ? max(1, intval($_GET['pg'])) : 1;
$offset = ($pg - 1) * $limit;

// Số lượng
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
if (!empty($search)) { $count_sql .= " AND p.name LIKE '%" . $conn->real_escape_string($search) . "%'"; }
if (!empty($min_price)) { $count_sql .= " AND p.price >= " . floatval($min_price); }
if (!empty($max_price)) { $count_sql .= " AND p.price <= " . floatval($max_price); }

$count_res = $conn->query($count_sql);
$total_records = $count_res->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit); 

$sql .= " GROUP BY p.id $order_by LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);

// --- Xác định tiêu đề hiển thị ---
$title = "Sản phẩm mới";

if (!empty($search)) {
    $title = "Kết quả tìm kiếm: " . htmlspecialchars($search);
} elseif (!empty($category_ids) && count($category_ids) == 1) {
    $cat_res = $conn->query("SELECT name FROM categories WHERE id = " . intval($category_ids[0]));
    if ($cat_res && $cat_row = $cat_res->fetch_assoc()) {
        $title = $cat_row['name'];
    }
} elseif (!empty($category_ids) && count($category_ids) > 1) {
    $title = "Nhiều danh mục";
}
?>

<main id="new-products-page" class="page-content active flex-1">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">

            <!-- SIDEBAR -->
            <?php include "./includes/sidebar.php"; ?>

            <!-- DANH SÁCH SẢN PHẨM -->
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
                            <!-- Helper params to keep state -->
                            <input type="hidden" name="page" value="new_products">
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

                <!-- HIỂN THỊ SẢN PHẨM -->
                <div id="product-list" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-8">
                    <?php if ($result && $result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <a href="?page=product_detail&id=<?= $row['id'] ?>" class="block group h-full">
                        <div
                            class="product-card bg-white rounded-[2.5rem] border border-gray-100 p-6 transition-all duration-300 relative h-full flex flex-col">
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

                                <div
                                    class="mt-auto pt-4 border-t border-gray-100 min-h-[85px] flex flex-col justify-center">
                                    <?= display_product_price($row) ?>
                                </div>
                            </div>
                        </div>
                    </a>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <div class="col-span-3 text-center py-10">
                        <p class="text-gray-500 italic">Không tìm thấy sản phẩm nào.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- PAGINATION UI -->
                <?php if (isset($total_pages) && $total_pages > 1): ?>
                <div class="flex justify-center items-center gap-2 mt-16">
                    <?php 
                        $query_params = $_GET; //Lấy tham số URL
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
    </div>
</main>
<?php $conn->close(); ?>