<?php
require_once "./config/db.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php?page=login");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Xử lý hủy đơn nếu có yêu cầu
if (isset($_GET['cancel_order'])) {
    $cancel_code = $conn->real_escape_string($_GET['cancel_order']);
    
    // Tìm đơn hàng để lấy ID và kiểm tra quyền
    $order_check = $conn->query("SELECT id, status FROM orders WHERE order_code = '$cancel_code' AND user_id = $user_id");
    if ($order_check && $order_check->num_rows > 0) {
        $order_found = $order_check->fetch_assoc();
        
        // Chỉ cho phép hủy nếu ở trạng thái cho phép
        if (in_array($order_found['status'], ['pending', 'confirmed'])) {
            $order_id = $order_found['id'];
            
            // 1. Trả lại tồn kho
            $items_sql = "SELECT product_size_id, quantity, product_name, product_size, product_color FROM order_items WHERE order_id = $order_id";
            $items_res = $conn->query($items_sql);
            while ($item = $items_res->fetch_assoc()) {
                $qty = $item['quantity'];
                $sid = $item['product_size_id'];
                
                // Cập nhật stock
                $stmt_restore = $conn->prepare("UPDATE product_sizes SET stock = stock + ? WHERE id = ?");
                $stmt_restore->bind_param("ii", $qty, $sid);
                $stmt_restore->execute();
                
                // Fallback nếu ID không khớp (phòng hờ dữ liệu lệch)
                if ($stmt_restore->affected_rows == 0) {
                    $get_pid = $conn->query("SELECT id FROM products WHERE name = '" . $conn->real_escape_string($item['product_name']) . "' LIMIT 1")->fetch_assoc();
                    if ($get_pid) {
                        $pid = $get_pid['id'];
                        $size = $conn->real_escape_string($item['product_size']);
                        $color = $item['product_color'];
                        $color_condition = empty($color) ? "(color IS NULL OR color = '')" : "color = '" . $conn->real_escape_string($color) . "'";
                        $conn->query("UPDATE product_sizes SET stock = stock + $qty WHERE product_id = $pid AND size = '$size' AND $color_condition");
                    }
                }
            }
            
            // 2. Cập nhật trạng thái đơn hàng
            $conn->query("UPDATE orders SET status = 'cancelled' WHERE id = $order_id");
            echo("<script>window.location.href='index.php?page=orders&msg=cancelled';</script>");
            exit;
        }
    }
}

// Phân trang
$page = isset($_GET['p']) ? intval($_GET['p']) : 1;
if ($page < 1) $page = 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Đếm tổng đơn
$total_sql = "SELECT COUNT(*) as c FROM orders WHERE user_id = $user_id";
$total_res = $conn->query($total_sql);
$total_orders = $total_res->fetch_assoc()['c'];
$total_pages = ceil($total_orders / $limit);

// Lấy danh sách đơn hàng
$sql = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY order_date DESC LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);
?>

<main class="page-content active flex-1">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <h1 class="text-3xl font-black uppercase italic tracking-tighter mb-8 border-b pb-4">
            Lịch sử đơn hàng
        </h1>

        <div class="bg-white rounded-3xl shadow-xl overflow-hidden border border-gray-100">
            <?php if ($result && $result->num_rows > 0): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-gray-500 text-xs font-black uppercase tracking-widest border-b">
                            <th class="p-3">Mã đơn hàng</th>
                            <th class="p-3">Ngày đặt</th>
                            <th class="p-3">Tổng tiền</th>
                            <th class="p-3">Trạng thái</th>
                            <th class="p-3 text-right">Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php while ($order = $result->fetch_assoc()): ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="p-3 font-bold text-gray-800">
                                #<?= htmlspecialchars($order['order_code']) ?>
                            </td>
                            <td class="p-3 text-gray-600">
                                <?= date('d/m/Y H:i', strtotime($order['order_date'])) ?>
                            </td>
                            <td class="p-3 font-black text-red-600 italic">
                                <?= number_format($order['total_amount'], 0, ',', '.') ?>₫
                            </td>
                            <td class="p-3">
                                <?php
                                    $statusMap = [
                                    'pending' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-700', 'label' => 'Chờ xử lý'],
                                    'confirmed' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-700', 'label' => 'Đã xác nhận'],
                                    'shipping' => ['bg' => 'bg-indigo-100', 'text' => 'text-indigo-700', 'label' => 'Đang giao'],
                                    'completed' => ['bg' => 'bg-green-100', 'text' => 'text-green-700', 'label' => 'Hoàn thành'],
                                    'cancelled' => ['bg' => 'bg-red-100', 'text' => 'text-red-700', 'label' => 'Đã hủy'],
                                    ];
                                    $st = $statusMap[$order['status']] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-600', 'label' => $order['status']];
                                ?>
                                <span
                                    class="inline-block px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider <?= $st['bg'] ?> <?= $st['text'] ?>">
                                    <?= $st['label'] ?>
                                </span>
                            </td>
                            <td class="p-3 text-right flex justify-end gap-2">
                                <?php if (in_array($order['status'], ['pending', 'confirmed'])): ?>
                                <a href="index.php?page=orders&p=<?= $page ?>&cancel_order=<?= $order['order_code'] ?>"
                                    onclick="return confirm('Bạn có chắc chắn muốn hủy đơn hàng #<?= $order['order_code'] ?> không?')"
                                    class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-red-50 hover:bg-red-100 text-red-600 transition-colors"
                                    title="Hủy đơn hàng">
                                    <i class="fa-solid fa-xmark"></i>
                                </a>
                                <?php endif; ?>

                                <a href="index.php?page=order_detail&code=<?= $order['order_code'] ?>"
                                    class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 hover:text-red-600 transition-colors"
                                    title="Xem chi tiết">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Phân trang -->
            <?php if ($total_pages > 1): ?>
            <div class="flex justify-center p-6 gap-2">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="index.php?page=orders&p=<?= $i ?>"
                    class="w-10 h-10 flex items-center justify-center rounded-lg font-bold transition-all <?= $i == $page ? 'bg-red-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div class="text-center py-20 text-gray-500">
                <div class="mb-4 text-6xl text-gray-200"><i class="fa-solid fa-box-open"></i></div>
                <p class="text-lg">Bạn chưa có đơn hàng nào.</p>
                <a href="index.php?page=home"
                    class="inline-block mt-4 bg-red-600 text-white px-6 py-3 rounded-xl font-bold uppercase tracking-widest hover:bg-red-700 transition">
                    Mua sắm ngay
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>