<?php
// Tiêu đề của trang hiển thị trên thanh tiêu đề và breadcrumb
$page_title = 'Tổng quan';
// Nhúng Header của khu vực quản trị (Admin)
include 'includes/header.php';

// --- XỬ LÝ LỌC THEO THỜI GIAN ---
$range = $_GET['range'] ?? '7'; // Mặc định 7 ngày
$date_condition = "";
$days = 7;

if ($range == '30') {
    $date_condition = "AND order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $days = 30;
} elseif ($range == '90') {
    $date_condition = "AND order_date >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
    $days = 90;
} elseif ($range == 'all') {
    $date_condition = "";
    $days = 365; // Cho biểu đồ (giới hạn 1 năm để tránh quá tải)
} else {
    $date_condition = "AND order_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $days = 7;
}

// --- TRUY VẤN DỮ LIỆU THỐNG KÊ (Stats Queries) ---
// Đếm tổng số sản phẩm trong hệ thống (Luôn là tổng số)
$products_count = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
// Đếm số đơn hàng trong khoảng thời gian
$orders_count = $conn->query("SELECT COUNT(*) as c FROM orders WHERE 1=1 $date_condition")->fetch_assoc()['c'];
// Đếm tổng số khách hàng (người dùng)
$users_count = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'user'")->fetch_assoc()['c'];
// Tính tổng doanh thu từ các đơn hàng đã 'Hoàn thành' trong khoảng thời gian
$revenue = $conn->query("SELECT SUM(total_amount) as s FROM orders WHERE status = 'completed' $date_condition")->fetch_assoc()['s'] ?? 0;

// --- TRUY VẤN 5 ĐƠN HÀNG MỚI NHẤT ---
$recent_orders = $conn->query("
    SELECT o.*, u.full_name 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.order_date DESC 
    LIMIT 5
");
?>

<div class="flex justify-between items-center mb-10">

    <div class="flex items-center gap-3 bg-white p-2 rounded-2xl border border-slate-200 shadow-sm">
        <span class="text-[10px] font-black uppercase text-slate-400 ml-2">Mốc thời gian:</span>
        <form method="GET" class="flex gap-2">
            <select name="range" onchange="this.form.submit()"
                class="bg-slate-50 border-none text-xs font-bold py-2 px-4 rounded-xl outline-none focus:ring-2 ring-red-500 cursor-pointer">
                <option value="7" <?= $range == '7' ? 'selected' : '' ?>>7 ngày qua</option>
                <option value="30" <?= $range == '30' ? 'selected' : '' ?>>30 ngày qua</option>
                <option value="90" <?= $range == '90' ? 'selected' : '' ?>>90 ngày qua</option>
                <option value="all" <?= $range == 'all' ? 'selected' : '' ?>>Toàn thời gian</option>
            </select>
        </form>
    </div>
</div>

<!-- Stats Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <a href="products.php"
        class="bg-white p-6 rounded-xl border border-slate-200 relative overflow-hidden transition-all hover:-translate-y-1 hover:shadow-lg group">
        <i
            class="fa-solid fa-box absolute top-6 right-6 text-3xl text-red-600 opacity-10 group-hover:opacity-20 transition-opacity"></i>
        <div class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Sản phẩm</div>
        <div class="text-3xl font-black text-slate-900"><?= number_format($products_count) ?></div>
    </a>
    <div
        class="bg-white p-6 rounded-xl border border-slate-200 relative overflow-hidden transition-all hover:-translate-y-1 hover:shadow-lg group">
        <i
            class="fa-solid fa-cart-shopping absolute top-6 right-6 text-3xl text-red-600 opacity-10 group-hover:opacity-20 transition-opacity"></i>
        <div class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Đơn hàng</div>
        <div class="text-3xl font-black text-slate-900"><?= number_format($orders_count) ?></div>
    </div>
    <div
        class="bg-white p-6 rounded-xl border border-slate-200 relative overflow-hidden transition-all hover:-translate-y-1 hover:shadow-lg group">
        <i
            class="fa-solid fa-users absolute top-6 right-6 text-3xl text-red-600 opacity-10 group-hover:opacity-20 transition-opacity"></i>
        <div class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Người dùng</div>
        <div class="text-3xl font-black text-slate-900"><?= number_format($users_count) ?></div>
    </div>
    <div
        class="bg-white p-6 rounded-xl border border-slate-200 relative overflow-hidden transition-all hover:-translate-y-1 hover:shadow-lg group">
        <i
            class="fa-solid fa-sack-dollar absolute top-6 right-6 text-3xl text-red-600 opacity-10 group-hover:opacity-20 transition-opacity"></i>
        <div class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Doanh thu</div>
        <div class="text-3xl font-black text-slate-900"><?= number_format($revenue, 0, ',', '.') ?>₫</div>
    </div>
</div>

<?php
// Chart Data (Based on Range)
$chart_dates = [];
$chart_revenue = [];
$chart_orders = [];

// Nếu xem toàn thời gian, chúng ta chỉ lấy tối đa 30 ngày gần nhất cho biểu đồ để dễ nhìn
$chart_days = ($range == 'all') ? 30 : $days;

for ($i = $chart_days - 1; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chart_dates[] = date('d/m', strtotime($date));
    
    $rev = $conn->query("SELECT SUM(total_amount) as rev FROM orders WHERE DATE(order_date) = '$date' AND status = 'completed'")->fetch_assoc()['rev'] ?? 0;
    $chart_revenue[] = $rev;
    
    $ord = $conn->query("SELECT COUNT(*) as cnt FROM orders WHERE DATE(order_date) = '$date'")->fetch_assoc()['cnt'] ?? 0;
    $chart_orders[] = $ord;
}

// 1. Top 5 sản phẩm bán chạy (Theo mốc thời gian)
$top_products = $conn->query("
    SELECT p.name, SUM(oi.quantity) as total_sold
    FROM order_items oi
    JOIN product_sizes ps ON oi.product_size_id = ps.id
    JOIN products p ON ps.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'completed' $date_condition
    GROUP BY ps.product_id
    ORDER BY total_sold DESC
    LIMIT 5
");
$top_prod_labels = []; $top_prod_sales = [];
while ($row = $top_products->fetch_assoc()) {
    $top_prod_labels[] = $row['name'];
    $top_prod_sales[] = $row['total_sold'];
}

// 2. Doanh thu theo danh mục (Theo mốc thời gian)
$cat_revenue = $conn->query("
    SELECT c.name, SUM(oi.price_at_purchase * oi.quantity) as total_rev
    FROM order_items oi
    JOIN product_sizes ps ON oi.product_size_id = ps.id
    JOIN products p ON ps.product_id = p.id
    JOIN categories c ON p.category_id = c.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'completed' $date_condition
    GROUP BY c.id
    ORDER BY total_rev DESC
");
$cat_labels = []; $cat_revs = [];
while ($row = $cat_revenue->fetch_assoc()) {
    $cat_labels[] = $row['name'];
    $cat_revs[] = $row['total_rev'];
}
?>

<!-- Chart Section -->
<div class="grid grid-cols-3 gap-6 mb-8">
    <!-- Biểu đồ Doanh thu & Đơn hàng -->
    <div class="bg-white p-6 rounded-xl border border-slate-200">
        <h2 class="text-lg font-bold text-slate-900 mb-6 flex items-center gap-2">
            <i class="fa-solid fa-chart-line text-red-600"></i> Hiệu quả kinh doanh
            (<?= $range == 'all' ? 'Toàn bộ' : $range . ' ngày qua' ?>)
        </h2>
        <div class="h-[300px]">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>

    <!-- Biểu đồ Top Sản phẩm -->
    <div class="bg-white p-6 rounded-xl border border-slate-200">
        <h2 class="text-lg font-bold text-slate-900 mb-6 flex items-center gap-2">
            <i class="fa-solid fa-crown text-amber-500"></i> Top 5 sản phẩm bán chạy
        </h2>
        <div class="h-[300px]">
            <canvas id="topProductsChart"></canvas>
        </div>
    </div>

    <!-- Biểu đồ Doanh thu theo Danh mục -->
    <div class="bg-white p-6 rounded-xl border border-slate-200">
        <h2 class="text-lg font-bold text-slate-900 mb-6 flex items-center gap-2">
            <i class="fa-solid fa-tags text-blue-500"></i> Doanh thu theo danh mục
        </h2>
        <div class="h-[300px]">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = '#64748b';

// 1. Biểu đồ Doanh thu
const revCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode($chart_dates) ?>,
        datasets: [{
            label: 'Doanh thu (VNĐ)',
            data: <?= json_encode($chart_revenue) ?>,
            borderColor: '#dc2626',
            backgroundColor: 'rgba(220, 38, 38, 0.05)',
            borderWidth: 3,
            tension: 0.4,
            fill: true,
            yAxisID: 'y'
        }, {
            label: 'Đơn hàng',
            data: <?= json_encode($chart_orders) ?>,
            borderColor: '#0f172a',
            borderWidth: 2,
            borderDash: [5, 5],
            tension: 0.4,
            fill: false,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false
        },
        plugins: {
            legend: {
                position: 'bottom'
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Doanh thu'
                }
            },
            y1: {
                beginAtZero: true,
                position: 'right',
                grid: {
                    drawOnChartArea: false
                },
                title: {
                    display: true,
                    text: 'Số đơn'
                }
            }
        }
    }
});

// 2. Biểu đồ Top Sản phẩm
const topProdCtx = document.getElementById('topProductsChart').getContext('2d');
new Chart(topProdCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($top_prod_labels) ?>,
        datasets: [{
            label: 'Số lượng bán',
            data: <?= json_encode($top_prod_sales) ?>,
            backgroundColor: '#f59e0b',
            borderRadius: 6
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            x: {
                beginAtZero: true
            }
        }
    }
});

// 3. Biểu đồ Danh mục
const catCtx = document.getElementById('categoryChart').getContext('2d');
new Chart(catCtx, {
    type: 'pie',
    data: {
        labels: <?= json_encode($cat_labels) ?>,
        datasets: [{
            data: <?= json_encode($cat_revs) ?>,
            backgroundColor: ['#3b82f6', '#ec4899', '#8b5cf6', '#14b8a6', '#f97316'],
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return (context.label || '') + ': ' + new Intl.NumberFormat('vi-VN', {
                            style: 'currency',
                            currency: 'VND'
                        }).format(context.parsed);
                    }
                }
            }
        }
    }
});
</script>

<!-- Recent Orders -->
<h2 class="text-xl font-bold text-slate-900 mb-4">Đơn hàng mới nhất</h2>
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-slate-50 border-b border-slate-200">
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Mã đơn</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Khách hàng</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Ngày đặt</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500">Tổng tiền</th>
                <th class="p-4 text-xs font-bold uppercase tracking-wider text-slate-500 text-center">Trạng thái</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            <?php if ($recent_orders->num_rows > 0): ?>
            <?php while($order = $recent_orders->fetch_assoc()): 
                $status_map = [
                    'pending' => ['Chờ xử lý', 'bg-amber-100 text-amber-700'],
                    'confirmed' => ['Đã xác nhận', 'bg-blue-100 text-blue-700'],
                    'shipping' => ['Đang giao', 'bg-indigo-100 text-indigo-700'],
                    'completed' => ['Đã giao', 'bg-green-100 text-green-700'],
                    'cancelled' => ['Đã hủy', 'bg-red-100 text-red-700']
                ];
                $st = $status_map[$order['status']] ?? ['Không rõ', 'bg-slate-100 text-slate-700'];
            ?>
            <tr class="hover:bg-slate-50 transition-colors">
                <td class="p-4 font-mono font-bold text-slate-900">#<?= htmlspecialchars($order['order_code']) ?></td>
                <td class="p-4 text-slate-600 font-medium"><?= htmlspecialchars($order['full_name']) ?></td>
                <td class="p-4 text-slate-500 text-sm"><?= date('d/m/Y H:i', strtotime($order['order_date'])) ?></td>
                <td class="p-4 font-bold text-slate-900"><?= number_format($order['total_amount'], 0, ',', '.') ?>₫</td>
                <td class="p-4 text-center">
                    <span
                        class="inline-block px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest <?= $st[1] ?>"><?= $st[0] ?></span>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php else: ?>
            <tr>
                <td colspan="5" class="p-12 text-center text-slate-400 italic">Chưa có đơn hàng nào.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>