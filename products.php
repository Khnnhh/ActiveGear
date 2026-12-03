<?php
$page_title = 'Quản lý sản phẩm';
include 'includes/header.php';
?>
<div class="flex md:flex-row justify-center md:items-center gap-4 mb-8">
    <div class="flex flex-wrap gap-2">
        <?php $stock_status = $_GET['stock_status'] ?? 'all'; ?>
        <?php 
        $tabs = [
            ['all', 'Tất cả'],
            ['low', 'Sắp hết'],
            ['out', 'Hết hàng']
        ];
        foreach ($tabs as $tab):
            $is_active = $stock_status == $tab[0];
            $tab_class = $is_active ? 'bg-red-600 text-white shadow-lg shadow-red-600/30' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50';
        ?>
        <a href="products.php?stock_status=<?= $tab[0] ?><?= isset($_GET['search']) ? '&search='.$_GET['search'] : '' ?>"
            class="px-4 py-2 rounded-lg text-sm font-bold transition-all <?= $tab_class ?>">
            <?= $tab[1] ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="flex flex-1 w-full md:w-auto justify-end gap-3">
        <form action="" method="GET" class="flex flex-1 max-w-sm relative">
            <input type="text" name="search" placeholder="Tìm tên sản phẩm..."
                value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>"
                class="w-full pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-600/20 focus:border-red-600 transition-all">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
        </form>
        <a href="product_form.php"
            class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg font-bold text-sm hover:bg-red-700 transition-all gap-2 shadow-lg shadow-red-600/30 whitespace-nowrap">
            <i class="fa-solid fa-plus"></i> Thêm sản phẩm
        </a>
    </div>
</div>

<?php
// Logic lọc dữ liệu
$search = $_GET['search'] ?? '';
$where_sql = "1=1";
if ($search) {
    $search = $conn->real_escape_string($search);
    $where_sql .= " AND p.name LIKE '%$search%'";
}

if ($stock_status === 'low') {
    $where_sql .= " AND p.id IN (SELECT product_id FROM product_sizes WHERE stock < 10 AND stock > 0)";
} elseif ($stock_status === 'out') {
    $where_sql .= " AND (SELECT COALESCE(SUM(stock), 0) FROM product_sizes WHERE product_id = p.id) = 0";
}

$products = $conn->query("
    SELECT p.*, c.name as category_name, b.name as brand_name,
    COALESCE((SELECT SUM(stock) FROM product_sizes ps WHERE ps.product_id = p.id), 0) as total_stock
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE $where_sql
    ORDER BY p.id DESC
");
?>

<?php if (isset($_SESSION['success_message'])): ?>
<div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-6 py-4 rounded-xl mb-6 flex items-center gap-3">
    <i class="fa-solid fa-circle-check text-xl"></i>
    <span class="font-medium"><?= htmlspecialchars($_SESSION['success_message']) ?></span>
</div>
<?php unset($_SESSION['success_message']); endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-xl mb-6 flex items-center gap-3">
    <i class="fa-solid fa-circle-exclamation text-xl"></i>
    <span class="font-medium"><?= htmlspecialchars($_SESSION['error_message']) ?></span>
</div>
<?php unset($_SESSION['error_message']); endif; ?>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-slate-50 border-b border-slate-200">
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500 w-16">ID</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500 w-20">Hình</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Tên sản phẩm</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Danh mục</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Thương hiệu</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500 w-24">Kho</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Giá</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Trạng thái</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500 text-center w-32">Hành động
                </th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            <?php if ($products->num_rows > 0): ?>
            <?php while($p = $products->fetch_assoc()): ?>
            <tr class="hover:bg-slate-50 transition-colors">
                <td class="p-4 font-mono font-bold text-slate-400">#<?= $p['id'] ?></td>
                <td class="p-4">
                    <img src="../<?= htmlspecialchars($p['image']) ?>"
                        class="w-12 h-12 object-cover rounded-lg border border-slate-100 shadow-sm">
                </td>
                <td class="p-4">
                    <div class="font-bold text-slate-900 leading-tight">
                        <?= htmlspecialchars($p['name']) ?>
                        <?php 
                        $now = time();
                        $start = !empty($p['discount_start_date']) ? strtotime($p['discount_start_date']) : 0;
                        $end = !empty($p['discount_end_date']) ? strtotime($p['discount_end_date']) : PHP_INT_MAX; 
                        if (($p['discount_percent'] > 0) && ($now >= $start) && ($now <= $end)): 
                        ?>
                        <span
                            class="ml-2 px-1.5 py-0.5 bg-amber-100 text-amber-700 text-[10px] font-black rounded uppercase">-<?= number_format($p['discount_percent'], 0) ?>%</span>
                        <?php endif; ?>
                    </div>
                </td>
                <td class="p-4 text-slate-500 text-sm"><?= htmlspecialchars($p['category_name']) ?></td>
                <td class="p-4 text-slate-500 text-sm"><?= htmlspecialchars($p['brand_name']) ?></td>
                <td class="p-4 font-bold text-slate-900"><?= number_format($p['total_stock']) ?></td>
                <td class="p-4 font-black text-red-600 whitespace-nowrap">
                    <?= number_format($p['price'], 0, ',', '.') ?>₫</td>
                <td class="p-4">
                    <?php if ($p['status'] == 1): ?>
                    <span
                        class="inline-block px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-emerald-100 text-emerald-700 whitespace-nowrap">Đang
                        bán</span>
                    <?php else: ?>
                    <span
                        class="inline-block px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-slate-100 text-slate-500 font-bold">Ngừng
                        bán</span>
                    <?php endif; ?>
                </td>
                <td class="p-4">
                    <div class="flex justify-center gap-2">
                        <a href="product_form.php?id=<?= $p['id'] ?>"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 text-slate-700 rounded-lg text-[11px] font-bold hover:bg-slate-50 transition-all shadow-sm"
                            title="Sửa">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        <?php if ($p['status'] == 1): ?>
                        <a href="product_delete.php?id=<?= $p['id'] ?>"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-50 text-red-600 border border-red-100 rounded-lg text-[11px] font-bold hover:bg-red-600 hover:text-white transition-all shadow-sm"
                            onclick="return confirm('Bạn có chắc chắn muốn ngừng bán sản phẩm này?')" title="Ngừng bán">
                            <i class="fa-solid fa-ban"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php else: ?>
            <tr>
                <td colspan="9" class="p-12 text-center text-slate-400 italic">Không tìm thấy sản phẩm nào.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>