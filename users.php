<?php
$page_title = 'Quản lý người dùng';
include 'includes/header.php';

// Bộ lọc tìm kiếm
$search = $_GET['search'] ?? '';
$where_sql = "1=1";
if ($search) {
    $search = $conn->real_escape_string($search);
    $where_sql .= " AND (full_name LIKE '%$search%' OR email LIKE '%$search%')";
}

// Lấy danh sách người dùng
$users = $conn->query("SELECT * FROM users WHERE $where_sql ORDER BY id DESC");
?>

<div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
    <div class="flex flex-1 w-full md:w-auto gap-3">
        <form action="" method="GET" class="flex flex-1 max-w-sm relative">
            <input type="text" name="search" placeholder="Tìm tên hoặc email..."
                   value="<?= htmlspecialchars($search) ?>"
                   class="w-full pl-10 pr-10 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-600/20 focus:border-red-600 transition-all shadow-sm">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <?php if ($search): ?>
            <a href="users.php" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-600 transition-colors" title="Xóa tìm kiếm">
                <i class="fa-solid fa-circle-xmark"></i>
            </a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-slate-50 border-b border-slate-200">
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500 w-16 text-center">ID</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Người dùng</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Vai trò</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Ngày gia nhập</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500 text-center w-24">Chi tiết</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if ($users->num_rows > 0): ?>
            <?php while($u = $users->fetch_assoc()): ?>
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="p-4 text-center font-mono font-bold text-slate-400 text-sm">#<?= $u['id'] ?></td>
                <td class="p-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 font-black text-sm border border-slate-200 uppercase">
                            <?= mb_substr($u['full_name'] ?? 'U', 0, 1) ?>
                        </div>
                        <div>
                            <div class="font-bold text-slate-900 leading-tight"><?= htmlspecialchars($u['full_name']) ?></div>
                            <div class="text-xs text-slate-400 mt-0.5"><?= htmlspecialchars($u['email']) ?></div>
                        </div>
                    </div>
                </td>
                <td class="p-4">
                    <?php if (($u['role'] ?? '') == 'admin'): ?>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-red-50 text-red-600 border border-red-100">
                        <i class="fa-solid fa-shield text-[10px]"></i> Quản trị viên
                    </span>
                    <?php else: ?>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200">
                        <i class="fa-solid fa-user text-[10px]"></i> Khách hàng
                    </span>
                    <?php endif; ?>
                </td>
                <td class="p-4">
                    <span class="text-sm text-slate-500 font-medium"><?= date('d/m/Y', strtotime($u['created_at'] ?? 'now')) ?></span>
                </td>
                <td class="p-4 text-center">
                    <a href="user_detail.php?id=<?= $u['id'] ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 text-slate-700 rounded-lg text-[11px] font-bold hover:bg-slate-50 transition-all shadow-sm">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php else: ?>
            <tr><td colspan="5" class="p-12 text-center text-slate-400 italic">Không có người dùng nào được tìm thấy.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>