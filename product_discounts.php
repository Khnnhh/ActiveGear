<?php
$page_title = 'Quản lý giảm giá sản phẩm';
include 'includes/header.php';

// Xử lý tìm kiếm và lọc
$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? 'all'; // all, active, expired, upcoming

$where_conditions = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where_conditions[] = "(p.name LIKE ? OR p.id = ?)";
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search;
    $types .= 'si';
}

// Lọc theo trạng thái giảm giá
if ($filter == 'active') {
    $where_conditions[] = "p.discount_percent > 0 AND (p.discount_start_date IS NULL OR p.discount_start_date <= NOW()) AND (p.discount_end_date IS NULL OR p.discount_end_date >= NOW())";
} elseif ($filter == 'expired') {
    $where_conditions[] = "p.discount_percent > 0 AND p.discount_end_date < NOW()";
} elseif ($filter == 'upcoming') {
    $where_conditions[] = "p.discount_percent > 0 AND p.discount_start_date > NOW()";
}

$where_sql = '';
if (!empty($where_conditions)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_conditions);
}

$sql = "SELECT p.*, c.name as category_name, b.name as brand_name,
    CASE 
    WHEN p.discount_percent > 0 AND (p.discount_start_date IS NULL OR p.discount_start_date <= NOW()) AND (p.discount_end_date IS NULL OR p.discount_end_date >= NOW()) THEN 'active'
    WHEN p.discount_percent > 0 AND p.discount_start_date > NOW() THEN 'upcoming'
    WHEN p.discount_percent > 0 AND p.discount_end_date < NOW() THEN 'expired'
    ELSE 'none'
    END as discount_status
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN brands b ON p.brand_id = b.id
    {$where_sql}
    ORDER BY p.discount_percent DESC, p.id DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $products = $stmt->get_result();
} else {
    $products = $conn->query($sql);
}
?>

<div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
    <div class="flex flex-1 w-full md:w-auto gap-3">
        <form method="GET" class="flex flex-1 max-w-2xl gap-2">
            <div class="relative flex-1">
                <input type="text" name="search"
                    class="w-full pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:outline-none focus:border-red-600 transition-all"
                    placeholder="Tìm tên hoặc ID sản phẩm..." value="<?= htmlspecialchars($search) ?>">
                <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            </div>
            <select name="filter"
                class="px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm outline-none focus:border-red-600 font-semibold cursor-pointer"
                onchange="this.form.submit()">
                <option value="all" <?= $filter == 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                <option value="active" <?= $filter == 'active' ? 'selected' : '' ?>>Đang giảm giá</option>
                <option value="upcoming" <?= $filter == 'upcoming' ? 'selected' : '' ?>>Sắp diễn ra</option>
                <option value="expired" <?= $filter == 'expired' ? 'selected' : '' ?>>Đã hết hạn</option>
            </select>
            <button type="submit" class="hidden">Tìm</button>
        </form>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-slate-50 border-b border-slate-200">
                <th
                    class="p-3 text-xs font-bold uppercase tracking-wider text-slate-500 w-16 text-center whitespace-nowrap">
                    ID</th>
                <th class="p-3 text-xs font-bold uppercase tracking-wider text-slate-500 w-20 whitespace-nowrap">Ảnh
                </th>
                <th class="p-3 text-xs font-bold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tên sản phẩm
                </th>
                <th class="p-3 text-xs font-bold uppercase tracking-wider text-slate-500 whitespace-nowrap">Giá gốc</th>
                <th class="p-3 text-xs font-bold uppercase tracking-wider text-slate-500 whitespace-nowrap">Giảm giá
                </th>
                <th class="p-3 text-xs font-bold uppercase tracking-wider text-slate-500 whitespace-nowrap">Giá sau giảm
                </th>
                <th class="p-3 text-xs font-bold uppercase tracking-wider text-slate-500 whitespace-nowrap">Thời gian
                </th>
                <th class="p-3 text-xs font-bold uppercase tracking-wider text-slate-500 whitespace-nowrap">Trạng thái
                </th>
                <th
                    class="p-3 text-xs font-bold uppercase tracking-wider text-slate-500 text-center w-24 whitespace-nowrap">
                    Hành động</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if ($products->num_rows > 0): ?>
            <?php while($p = $products->fetch_assoc()): 
                $original_price = $p['price'];
                $discount_percent = $p['discount_percent'];
                $discounted_price = $original_price * (1 - $discount_percent / 100);
                $discount_status = $p['discount_status'];
            ?>
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="p-3 text-center font-mono font-bold text-sm">#<?= $p['id'] ?></td>
                <td class="p-3">
                    <?php if (!empty($p['image'])): ?>
                    <img src="../<?= htmlspecialchars($p['image']) ?>"
                        class="w-12 h-12 object-cover rounded-lg border border-slate-100">
                    <?php else: ?>
                    <div
                        class="w-12 h-12 bg-slate-50 border border-slate-100 border-dashed rounded-lg flex items-center justify-center text-slate-200">
                        <i class="fa-solid fa-image"></i>
                    </div>
                    <?php endif; ?>
                </td>
                <td class="p-3">
                    <div class="font-[550] text-slate-900 leading-tight">
                        <?= htmlspecialchars($p['name']) ?></div>
                    <div class="text-[10px] text-slate-400 font-bold uppercase tracking-tight mt-1">
                        <?= htmlspecialchars($p['category_name']) ?> • <?= htmlspecialchars($p['brand_name']) ?>
                    </div>
                </td>
                <td class="p-3 font-bold text-sm whitespace-nowrap">
                    <?= number_format($original_price, 0, ',', '.') ?>₫
                </td>
                <td class="p-3 whitespace-nowrap">
                    <?php if ($discount_percent > 0): ?>
                    <span class="font-black text-red-600">-<?= number_format($discount_percent, 0) ?>%</span>
                    <?php else: ?>
                    <span class="text-slate-300">Không giảm</span>
                    <?php endif; ?>
                </td>
                <td class="p-3 font-black text-emerald-600 whitespace-nowrap">
                    <?php if ($discount_percent > 0): ?>
                    <?= number_format($discounted_price, 0, ',', '.') ?>₫
                    <?php else: ?>
                    <span class="text-slate-300">-</span>
                    <?php endif; ?>
                </td>
                <td class="p-3 whitespace-nowrap">
                    <div class="text-[10px] leading-relaxed text-slate-500 font-medium">
                        <?php if ($p['discount_start_date']): ?>
                        <div class="flex items-center gap-1.5 text-[12px] whitespace-nowrap">
                            <span class="font-black">Từ:</span>
                            <?= date('d/m/Y H:i', strtotime($p['discount_start_date'])) ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($p['discount_end_date']): ?>
                        <div class="flex items-center gap-1.5 text-[12px] whitespace-nowrap">
                            <span class="font-black ">Đến:</span>
                            <?= date('d/m/Y H:i', strtotime($p['discount_end_date'])) ?>
                        </div>
                        <?php endif; ?>
                        <?php if (!$p['discount_start_date'] && !$p['discount_end_date']): ?>
                        <span class="text-slate-300 italic whitespace-nowrap">Vĩnh viễn</span>
                        <?php endif; ?>
                    </div>
                </td>
                <td class="p-3 whitespace-nowrap">
                    <?php if ($discount_status == 'active'): ?>
                    <span
                        class="inline-block px-2 py-1 rounded-full text-[9px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-700 whitespace-nowrap">Đang
                        chạy</span>
                    <?php elseif ($discount_status == 'upcoming'): ?>
                    <span
                        class="inline-block px-2 py-1 rounded-full text-[9px] font-black uppercase tracking-wider bg-amber-100 text-amber-700 whitespace-nowrap">Chờ
                        giờ</span>
                    <?php elseif ($discount_status == 'expired'): ?>
                    <span
                        class="inline-block px-2 py-1 rounded-full text-[9px] font-black uppercase tracking-wider bg-red-100 text-red-700 whitespace-nowrap">Hết
                        hạn</span>
                    <?php else: ?>
                    <span
                        class="inline-block px-2 py-1 rounded-full text-[9px] font-black uppercase tracking-wider bg-slate-100 text-slate-400 whitespace-nowrap">Không
                        giảm</span>
                    <?php endif; ?>
                </td>
                <td class="p-3 text-center">
                    <a href="product_discount_form.php?id=<?= $p['id'] ?>"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-600 border border-slate-300 text-slate-700 rounded-lg text-[11px] font-bold hover:bg-slate-50 transition-all shadow-sm">
                        <i class="fa-solid fa-percent"></i>
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php else: ?>
            <tr>
                <td colspan="9" class="p-20 text-center text-slate-400 italic">Không tìm thấy sản phẩm nào đang giảm
                    giá.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>