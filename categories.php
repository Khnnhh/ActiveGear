<?php
$page_title = 'Quản lý danh mục';
include 'includes/header.php';

// Xử lý xóa
if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    // Ngừng bán
    $stmt = $conn->prepare("UPDATE categories SET status = 0 WHERE id = ?");
    $stmt->bind_param("i", $del_id);
    if ($stmt->execute()) {
        echo "<script>window.location.href='categories.php';</script>"; 
    }
}

// Lấy danh sách danh mục
$search = $_GET['search'] ?? '';
$where = "1=1";
if ($search) {
    $s = $conn->real_escape_string($search);
    $where = "name LIKE '%$s%'";
}
$categories = $conn->query("SELECT * FROM categories WHERE $where ORDER BY id DESC");
?>

<div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
    <div class="flex flex-1 w-full md:w-auto gap-3">
        <form action="" method="GET" class="flex flex-1 max-w-sm relative">
            <input type="text" name="search" placeholder="Tìm tên danh mục..."
                value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>"
                class="w-full pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-600/20 focus:border-red-600 transition-all">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
        </form>
    </div>
    <a href="category_form.php"
        class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg font-bold text-sm hover:bg-red-700 transition-all gap-2 shadow-lg shadow-red-600/30 whitespace-nowrap">
        <i class="fa-solid fa-plus"></i> Thêm danh mục
    </a>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-slate-50 border-b border-slate-200">
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500 w-24">ID</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500 w-24">Ảnh</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Tên danh mục</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Trạng thái</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500 text-center w-32">Hành động
                </th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            <?php if ($categories->num_rows > 0): ?>
            <?php while($row = $categories->fetch_assoc()): ?>
            <tr class="hover:bg-slate-50 transition-colors">
                <td class="p-4 font-mono font-bold text-slate-400">#<?= $row['id'] ?></td>
                <td class="p-4">
                    <?php if(!empty($row['image'])): ?>
                    <img src="../<?= htmlspecialchars($row['image']) ?>"
                        class="w-12 h-12 object-contain rounded-lg border border-slate-100 p-1">
                    <?php else: ?>
                    <div
                        class="w-12 h-12 flex items-center justify-center bg-slate-50 rounded-lg text-slate-200 border border-slate-100 border-dashed">
                        <i class="fa-solid fa-image text-xl"></i>
                    </div>
                    <?php endif; ?>
                </td>
                <td class="p-4">
                    <div class="font-bold text-slate-900 leading-tight">
                        <?= htmlspecialchars($row['name']) ?>
                        <?php 
                        $now = time();
                        $start = !empty($row['discount_start_date']) ? strtotime($row['discount_start_date']) : 0;
                        $end = !empty($row['discount_end_date']) ? strtotime($row['discount_end_date']) : PHP_INT_MAX; 
                        if (($row['discount_percent'] > 0) && ($now >= $start) && ($now <= $end)): 
                        ?>
                        <span
                            class="ml-2 px-1.5 py-0.5 bg-amber-100 text-amber-700 text-[10px] font-black rounded uppercase">
                            -<?= number_format($row['discount_percent'], 0) ?>%
                            <?= !empty($row['discount_label']) ? " (".htmlspecialchars($row['discount_label']).")" : "" ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </td>
                <td class="p-4">
                    <?php if ($row['status'] == 1): ?>
                    <span
                        class="inline-block px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-emerald-100 text-emerald-700">Đang
                        hoạt động</span>
                    <?php else: ?>
                    <span
                        class="inline-block px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-slate-100 text-slate-400 font-bold">Đã
                        ẩn</span>
                    <?php endif; ?>
                </td>
                <td class="p-4">
                    <div class="flex justify-center gap-2">
                        <a href="category_form.php?id=<?= $row['id'] ?>"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 text-slate-700 rounded-lg text-[11px] font-bold hover:bg-slate-50 transition-all shadow-sm"
                            title="Sửa">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        <?php if ($row['status'] == 1): ?>
                        <a href="categories.php?delete_id=<?= $row['id'] ?>"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-50 text-red-600 border border-red-100 rounded-lg text-[11px] font-bold hover:bg-red-600 hover:text-white transition-all shadow-sm"
                            onclick="return confirm('Bạn có chắc chắn muốn ẩn danh mục này?')" title="Ẩn">
                            <i class="fa-solid fa-ban"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php else: ?>
            <tr>
                <td colspan="5" class="p-12 text-center text-slate-400 italic font-medium tracking-tight">Trống.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>