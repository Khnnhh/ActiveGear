<?php
$page_title = 'Chi tiết người dùng';
include 'includes/header.php';

$user_id = $_GET['id'] ?? null;
if (!$user_id) {
    echo "<script>window.location.href='users.php';</script>";
    exit();
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    echo "<div class='bg-red-50 border border-red-200 text-red-600 p-6 rounded-xl font-bold'>Người dùng không tồn tại.</div>";
    include 'includes/footer.php';
    exit();
}

$order_stats = $conn->query("SELECT COUNT(*) as total_orders, SUM(total_amount) as total_spent FROM orders WHERE user_id = $user_id")->fetch_assoc();
?>

<div class="mb-8">
    <a href="users.php"
        class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-lg font-bold text-sm hover:bg-slate-50 transition-all shadow-sm">
        <i class="fa-solid fa-arrow-left"></i> Quay lại danh sách
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
    <div class="lg:col-span-1 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-8 shadow-sm text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-2 bg-red-600"></div>
            <div
                class="w-32 h-32 mx-auto bg-slate-100 rounded-full flex items-center justify-center text-slate-300 font-black text-4xl border-4 border-white shadow-xl mb-6 uppercase">
                <?= mb_substr($user['full_name'], 0, 1) ?>
            </div>
            <h2 class="text-2xl font-black text-slate-900 leading-tight mb-2">
                <?= htmlspecialchars($user['full_name']) ?></h2>
            <div
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider <?= ($user['role'] ?? '') == 'admin' ? 'bg-red-50 text-red-600 border border-red-100' : 'bg-blue-50 text-blue-600 border border-blue-100' ?>">
                <i class="fa-solid <?= ($user['role'] ?? '') == 'admin' ? 'fa-shield' : 'fa-user' ?>"></i>
                <?= ($user['role'] ?? '') == 'admin' ? 'Quản trị viên' : 'Khách hàng' ?>
            </div>

            <div class="mt-8 pt-8 border-t border-slate-50 space-y-4 text-left">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center text-slate-400">
                        <i class="fa-solid fa-envelope text-xs"></i>
                    </div>
                    <div class="flex-1 overflow-hidden">
                        <span
                            class="block text-[10px] uppercase font-black text-slate-400 tracking-widest leading-none mb-1">Địa
                            chỉ Email</span>
                        <span
                            class="block font-bold text-slate-700 text-sm truncate"><?= htmlspecialchars($user['email']) ?></span>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center text-slate-400">
                        <i class="fa-solid fa-phone text-xs"></i>
                    </div>
                    <div>
                        <span
                            class="block text-[10px] uppercase font-black text-slate-400 tracking-widest leading-none mb-1">Số
                            điện thoại</span>
                        <span
                            class="block font-bold text-slate-700 text-sm"><?= htmlspecialchars($user['phone'] ?? 'Chưa cập nhật') ?></span>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center text-slate-400">
                        <i class="fa-solid fa-location-dot text-xs"></i>
                    </div>
                    <div>
                        <span
                            class="block text-[10px] uppercase font-black text-slate-400 tracking-widest leading-none mb-1">Địa
                            chỉ chính</span>
                        <p class="font-bold text-slate-700 text-sm leading-tight">
                            <?= htmlspecialchars($user['address'] ?? 'Chưa cung cấp địa chỉ') ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center text-slate-400">
                        <i class="fa-solid fa-calendar-alt text-xs"></i>
                    </div>
                    <div>
                        <span
                            class="block text-[10px] uppercase font-black text-slate-400 tracking-widest leading-none mb-1">Ngày
                            tham gia</span>
                        <span
                            class="block font-bold text-slate-700 text-sm"><?= isset($user['created_at']) ? date('d/m/Y', strtotime($user['created_at'])) : 'Không rõ' ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="lg:col-span-2 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
                <div class="w-14 h-14 bg-red-50 text-red-600 rounded-xl flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-shopping-bag"></i>
                </div>
                <div>
                    <span class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-1">Tổng đơn
                        hàng</span>
                    <span
                        class="text-3xl font-black text-slate-900 leading-none"><?= number_format($order_stats['total_orders'] ?? 0) ?></span>
                </div>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
                <div
                    class="w-14 h-14 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div>
                    <span class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-1">Tổng chi
                        tiêu</span>
                    <span
                        class="text-3xl font-black text-slate-900 leading-none"><?= number_format($order_stats['total_spent'] ?? 0, 0, ',', '.') ?>₫</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                <h3 class="font-black text-slate-900 uppercase tracking-widest text-sm flex items-center gap-2">
                    <i class="fa-solid fa-history text-red-600"></i> Lịch sử đơn hàng gần đây
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="p-4 text-[10px] font-black uppercase text-slate-400">Mã đơn</th>
                            <th class="p-4 text-[10px] font-black uppercase text-slate-400">Ngày đặt</th>
                            <th class="p-4 text-[10px] font-black uppercase text-slate-400">Tổng tiền</th>
                            <th class="p-4 text-[10px] font-black uppercase text-slate-400">Trạng thái</th>
                            <th class="p-4 text-[10px] font-black uppercase text-slate-400">Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php
                        $orders = $conn->query("SELECT * FROM orders WHERE user_id = $user_id ORDER BY order_date DESC LIMIT 5");
                        if ($orders && $orders->num_rows > 0):
                        while($o = $orders->fetch_assoc()):
                        ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="p-4">
                                <span
                                    class="font-mono font-black text-sm text-slate-900">#<?= htmlspecialchars($o['order_code']) ?></span>
                            </td>
                            <td class="p-4 text-xs font-bold text-slate-500">
                                <?= date('d/m/Y', strtotime($o['order_date'])) ?>
                            </td>
                            <td class="p-4 font-black text-slate-900">
                                <?= number_format($o['total_amount'], 0, ',', '.') ?>₫
                            </td>
                            <td class="p-4">
                                <?php
                                $status_map = [
                                    'completed' => ['Đã giao', 'bg-emerald-50 text-emerald-600 border-emerald-100'],
                                    'pending' => ['Chờ xử lý', 'bg-amber-50 text-amber-600 border-amber-100'],
                                    'cancelled' => ['Đã hủy', 'bg-red-50 text-red-600 border-red-100'],
                                    'shipping' => ['Đang giao', 'bg-purple-50 text-purple-600 border-purple-100'],
                                    'confirmed' => ['Đã xác nhận', 'bg-blue-50 text-blue-600 border-blue-100'],
                                ];
                                $st = $status_map[$o['status']] ?? ['Không rõ', 'bg-slate-50 text-slate-600 border-slate-100'];
                                ?>
                                <span
                                    class="px-2 py-1 rounded-md text-[10px] font-black uppercase tracking-widest border <?= $st[1] ?>">
                                    <?= $st[0] ?>
                                </span>
                            </td>
                            <td class="p-4">
                                <a href="order_detail.php?id=<?= $o['id'] ?>"
                                    class="text-slate-400 hover:text-red-600 transition-colors">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr>
                            <td colspan="5" class="p-10 text-center text-slate-400 italic font-medium">Người dùng này
                                chưa có lịch sử đơn hàng.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>