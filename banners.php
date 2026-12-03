<?php
$page_title = 'Quản lý Banner';
include 'includes/header.php';

// Xử lý tìm kiếm
$search = $_GET['search'] ?? '';
$where_sql = "1=1";
if ($search) {
    $search = $conn->real_escape_string($search);
    $where_sql .= " AND (title LIKE '%$search%' OR link LIKE '%$search%')";
}

// Lấy danh sách banner
$banners = $conn->query("SELECT * FROM banners WHERE $where_sql ORDER BY display_order ASC, id DESC");
?>

<div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
    <div class="w-full md:w-80 relative">
        <form action="" method="GET" class="relative">
            <input type="text" name="search" placeholder="Tìm tên banner hoặc link..." 
                value="<?= htmlspecialchars($search) ?>" 
                class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-red-600/20 focus:border-red-600 transition-all shadow-sm">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
        </form>
    </div>
    <a href="banner_form.php"
        class="w-full md:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-red-600 text-white rounded-xl font-black uppercase tracking-widest text-xs hover:bg-red-700 transition-all shadow-lg shadow-red-600/20 active:translate-y-0.5">
        <i class="fa-solid fa-plus-circle"></i> Thêm Banner Mới
    </a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-slate-50 border-b border-slate-200">
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400 w-16 text-center">ID</th>
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400 w-48">Xem trước</th>
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400">Tiêu đề & Nội dung</th>
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400">Đường dẫn</th>
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400 w-24 text-center">Thứ tự
                </th>
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400 w-32 text-center">Trạng
                    thái</th>
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400 w-32 text-center">Hành
                    động</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if ($banners && $banners->num_rows > 0): ?>
            <?php while($b = $banners->fetch_assoc()): ?>
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="p-4 text-center font-mono font-black text-sm">#<?= $b['id'] ?></td>
                <td class="p-4">
                    <?php if (!empty($b['image'])): ?>
                    <div class="rounded-xl overflow-hidden border border-slate-100 aspect-[21/9] w-full bg-slate-100">
                        <img src="../<?= htmlspecialchars($b['image']) ?>" class="w-full h-full object-cover">
                    </div>
                    <?php else: ?>
                    <div
                        class="rounded-xl border border-slate-100 border-dashed aspect-[21/9] w-full flex items-center justify-center text-slate-300 bg-slate-50">
                        <i class="fa-solid fa-image text-xl"></i>
                    </div>
                    <?php endif; ?>
                </td>
                <td class="p-4">
                    <div class="font-black text-slate-900 truncate max-w-xs leading-tight">
                        <?= htmlspecialchars($b['title']) ?></div>
                </td>
                <td class="p-4">
                    <span
                        class="text-xs font-mono text-slate-500 bg-slate-100 px-2 py-1 rounded truncate max-w-[150px] inline-block"><?= htmlspecialchars($b['link']) ?></span>
                </td>
                <td class="p-4 text-center">
                    <span
                        class="w-8 h-8 inline-flex items-center justify-center bg-slate-100 rounded-full font-black text-xs text-slate-500"><?= $b['display_order'] ?></span>
                </td>
                <td class="p-4 text-center">
                    <?php if ($b['is_active']): ?>
                    <span
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[9px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-600 border border-emerald-100 shadow-sm shadow-emerald-600/5">
                        Hiển thị
                    </span>
                    <?php else: ?>
                    <span
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[9px] font-black uppercase tracking-wider bg-red-50 text-red-400 border border-red-100">
                        Tạm ẩn
                    </span>
                    <?php endif; ?>
                </td>
                <td class="p-4">
                    <div class="flex justify-center gap-2">
                        <a href="banner_form.php?id=<?= $b['id'] ?>"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 text-slate-700 rounded-lg text-[11px] font-bold hover:bg-slate-50 transition-all shadow-sm"
                            title="Sửa">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        <a href="banner_delete.php?id=<?= $b['id'] ?>"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-50 text-red-600 border border-red-100 rounded-lg text-[11px] font-bold hover:bg-red-600 hover:text-white transition-all shadow-sm"
                            onclick="return confirm('Bạn có chắc chắn muốn xóa banner này?')" title="Xóa">
                            <i class="fa-solid fa-trash-can"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php else: ?>
            <tr>
                <td colspan="7" class="p-20 text-center text-slate-400 italic">
                    <?= $search ? 'Không tìm thấy banner nào phù hợp với "' . htmlspecialchars($search) . '".' : 'Hệ thống chưa có banner nào để hiển thị.' ?>
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>