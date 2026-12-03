<?php
$page_title = 'Quản lý khuyến mãi';
include 'includes/header.php';

// Xử lý tìm kiếm
$search = $_GET['search'] ?? '';
$where_sql = "1=1";
if ($search) {
    $search = $conn->real_escape_string($search);
    $where_sql .= " AND (code LIKE '%$search%' OR description LIKE '%$search%')";
}

// Lấy danh sách giảm giá
$discounts = $conn->query("SELECT * FROM discounts WHERE $where_sql ORDER BY id DESC");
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

<div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
    <div class="w-full md:w-80 relative">
        <form action="" method="GET" class="relative">
            <input type="text" name="search" placeholder="Tìm mã hoặc mô tả..." value="<?= htmlspecialchars($search) ?>"
                class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-red-600/20 focus:border-red-600 transition-all shadow-sm">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
        </form>
    </div>
    <a href="discount_form.php"
        class="w-full md:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-red-600 text-white rounded-xl font-black uppercase tracking-widest text-xs hover:bg-red-700 transition-all shadow-lg shadow-red-600/20 active:translate-y-0.5">
        <i class="fa-solid fa-ticket"></i> Thêm mã giảm giá mới
    </a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-slate-50 border-b border-slate-200">
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400 w-16 text-center">ID</th>
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400">Mã Code</th>
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400">Điều kiện</th>
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400">Giá trị</th>
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400 text-center">Đã dùng</th>
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400 text-center">Trạng thái
                </th>
                <th class="p-4 text-[10px] font-black uppercase tracking-widest text-slate-400 text-center w-32">Hành
                    động</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if ($discounts && $discounts->num_rows > 0): ?>
            <?php while($d = $discounts->fetch_assoc()): ?>
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="p-4 text-center font-mono font-black text-slate-300 text-sm">#<?= $d['id'] ?></td>
                <td class="p-4">
                    <div
                        class="font-black text-red-600 bg-red-50 px-3 py-1.5 rounded-lg border border-red-100 inline-block uppercase tracking-wider text-sm shadow-sm">
                        <?= htmlspecialchars($d['code']) ?>
                    </div>
                </td>
                <td class="p-4">
                    <div class="text-xs space-y-1">
                        <div class="text-slate-600 font-bold">● Đối tượng:
                            <span class="text-slate-900">
                                <?php
                                $ta = $d['target_audience'];
                                if($ta == 'all') echo 'Tất cả';
                                elseif($ta == 'new') echo 'Khách mới';
                                elseif($ta == 'loyal') echo 'Khách thân thiết';
                                ?>
                            </span>
                        </div>
                        <?php if ($d['min_order_value'] > 0): ?>
                        <div class="text-slate-600 font-bold">● Đơn từ: <span
                                class="text-slate-900"><?= number_format($d['min_order_value'], 0, ',', '.') ?>₫</span>
                        </div>
                        <?php endif; ?>
                        <?php if ($d['start_date']): ?>
                        <div class="text-slate-400">● Từ: <?= date('d/m/H:i', strtotime($d['start_date'])) ?></div>
                        <?php endif; ?>
                        <?php if ($d['end_date']): ?>
                        <div class="text-slate-400">● Đến: <?= date('d/m/H:i', strtotime($d['end_date'])) ?></div>
                        <?php endif; ?>
                        <?php if (empty($d['min_order_value']) && empty($d['start_date']) && empty($d['end_date'])): ?>
                        <span class="text-slate-400 italic">Không có điều kiện</span>
                        <?php endif; ?>
                    </div>
                </td>
                <td class="p-4">
                    <div class="flex flex-col">
                        <span class="font-black text-slate-900 text-lg">
                            <?php if ($d['discount_type'] == 'percent'): ?>
                            <?= number_format($d['amount'], 0) ?><span class="text-xs ml-0.5">%</span>
                            <?php else: ?>
                            <?= number_format($d['amount'], 0, ',', '.') ?><span class="text-xs ml-0.5">₫</span>
                            <?php endif; ?>
                        </span>
                        <?php if ($d['discount_type'] == 'percent' && $d['max_discount_amount'] > 0): ?>
                        <span class="text-[10px] text-slate-400 font-bold italic">Tối đa
                            <?= number_format($d['max_discount_amount'], 0, ',', '.') ?>₫</span>
                        <?php endif; ?>
                    </div>
                </td>
                <td class="p-4 text-center">
                    <?php
                    $usage_res = $conn->query("SELECT COUNT(*) as count FROM discount_usages WHERE discount_id = " . $d['id']);
                    $usage_count = $usage_res->fetch_assoc()['count'];
                    ?>
                    <div class="inline-flex flex-col items-center">
                        <span class="font-bold text-slate-700"><?= $usage_count ?></span>
                        <?php if ($d['usage_limit']): ?>
                        <span class="text-[10px] text-slate-400">/ <?= $usage_limit = $d['usage_limit'] ?> lượt</span>
                        <?php endif; ?>
                    </div>
                </td>
                <td class="p-4 text-center">
                    <?php 
                    $is_expired = false;
                    $now = date('Y-m-d H:i:s');
                    if (($d['end_date'] && $d['end_date'] < $now) || ($d['usage_limit'] && $usage_count >= $d['usage_limit'])) {
                        $is_expired = true;
                    }
                    ?>
                    <?php if (!$d['active']): ?>
                    <span
                        class="px-3 py-1 bg-slate-100 text-slate-400 rounded-full text-[10px] font-black uppercase tracking-widest">Ngừng
                        dùng</span>
                    <?php elseif ($is_expired): ?>
                    <span
                        class="px-3 py-1 bg-red-100 text-red-500 rounded-full text-[10px] font-black uppercase tracking-widest">Hết
                        hạn</span>
                    <?php else: ?>
                    <span
                        class="px-3 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-black uppercase tracking-widest">Hoạt
                        động</span>
                    <?php endif; ?>
                </td>
                <td class="p-4 text-center">
                    <div class="flex justify-center gap-2">
                        <a href="discount_form.php?id=<?= $d['id'] ?>"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-300 text-slate-700 rounded-lg text-[11px] font-bold hover:bg-slate-50 transition-all shadow-sm"
                            title="Sửa">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        <?php if ($d['active']): ?>
                        <a href="discount_delete.php?id=<?= $d['id'] ?>"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-50 text-red-600 border border-red-100 rounded-lg text-[11px] font-bold hover:bg-red-600 hover:text-white transition-all shadow-sm"
                            onclick="return confirm('Bạn có chắc chắn muốn ngưng dùng mã giảm giá này?')"
                            title="Ngừng dùng">
                            <i class="fa-solid fa-ban"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php else: ?>
            <tr>
                <td colspan="7" class="p-20 text-center text-slate-400 italic">
                    <?= $search ? 'Không tìm thấy mã giảm giá nào phù hợp với "' . htmlspecialchars($search) . '".' : 'Hệ thống chưa phát hành mã giảm giá nào.' ?>
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>