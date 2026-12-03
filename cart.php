<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "./config/db.php";

if (!isset($_SESSION['user'])) {
    echo "<div class='max-w-7xl mx-auto px-4 py-20 text-center'>
            <div class='mb-6'><i class='fa-solid fa-cart-shopping text-6xl text-gray-200'></i></div>
            <h2 class='text-2xl font-bold text-gray-800 mb-4'>Giỏ hàng của bạn đang trống</h2>
            <p class='text-gray-500 mb-8'>Vui lòng đăng nhập để xem các sản phẩm trong giỏ hàng.</p>
            <a href='index.php?page=login' class='inline-block px-8 py-3 bg-red-600 text-white font-black uppercase tracking-widest rounded-xl hover:bg-black transition-all'>Đăng nhập ngay</a>
          </div>";
    exit;
}

$user_id = $_SESSION['user']['id'];

// Xử lý yêu cầu xóa sản phẩm khỏi giỏ hàng
if (isset($_GET['remove'])) {
    $product_size_id = intval($_GET['remove']);
    
    // Lấy số lượng trước khi xóa để trả lại kho
    $get_qty = $conn->query("SELECT quantity FROM cart_items WHERE user_id = $user_id AND product_size_id = $product_size_id");
    if ($get_qty && $row = $get_qty->fetch_assoc()) {
        $qty_to_restore = $row['quantity'];
        // Trả lại tồn kho
        $conn->query("UPDATE product_sizes SET stock = stock + $qty_to_restore WHERE id = $product_size_id");
    }

    $conn->query("DELETE FROM cart_items WHERE user_id = $user_id AND product_size_id = $product_size_id");
    echo "<script>window.location.href='index.php?page=cart';</script>";
    exit;
}

$discount = 0;
$discount_code = "";

// Xử lý áp dụng mã giảm giá
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['coupon_code'])) {
    $discount_code = strtoupper(trim($_POST['coupon_code']));

    // 1. Tính tổng tiền tạm tính hiện tại của giỏ hàng để kiểm tra điều kiện min_order_value
    $temp_total = 0;
    $cart_q = $conn->query("SELECT ci.quantity, p.price, p.discount_percent, p.discount_start_date, p.discount_end_date 
                          FROM cart_items ci JOIN product_sizes ps ON ci.product_size_id = ps.id 
                          JOIN products p ON ps.product_id = p.id WHERE ci.user_id = $user_id");
    while ($r = $cart_q->fetch_assoc()) {
        $u_price = $r['price'];
        $now = time();
        $d_start = empty($r['discount_start_date']) || strtotime($r['discount_start_date']) <= $now;
        $d_end = empty($r['discount_end_date']) || strtotime($r['discount_end_date']) >= $now;
        if (($r['discount_percent'] ?? 0) > 0 && $d_start && $d_end) {
            $u_price = $r['price'] * (1 - $r['discount_percent'] / 100);
        }
        $temp_total += $u_price * $r['quantity'];
    }

    // 2. Kiểm tra mã giảm giá (Sử dụng Prepared Statements để bảo mật)
    $stmt = $conn->prepare("SELECT * FROM discounts WHERE code = ? AND active = 1");
    $stmt->bind_param("s", $discount_code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $row = $result->fetch_assoc()) {
        $discount_id = $row['id'];
        $now_str = date('Y-m-d H:i:s');
        
        // Kiểm tra thời hạn
        $is_started = empty($row['start_date']) || $row['start_date'] <= $now_str;
        $is_ended = !empty($row['end_date']) && $row['end_date'] < $now_str;
        
        // Kiểm tra lượt dùng
        $usage_check_res = $conn->query("SELECT COUNT(*) as count FROM discount_usages WHERE discount_id = $discount_id");
        $current_usage = $usage_check_res->fetch_assoc()['count'];
        $limit_reached = !empty($row['usage_limit']) && $current_usage >= $row['usage_limit'];

        // Kiểm tra người dùng đã dùng chưa
        $user_usage_check = $conn->query("SELECT id FROM discount_usages WHERE discount_id = $discount_id AND user_id = $user_id");
        
        // Kiểm tra quyền sử dụng theo ĐỐI TƯỢNG (Target Audience)
        $is_authorized = false;
        $t_audience = $row['target_audience'];

        if ($t_audience === 'all') {
            $is_authorized = true;
        } elseif ($t_audience === 'new') {
            // Kiểm tra xem User có đăng ký trong vòng 7 ngày qua không
            $u_check = $conn->query("SELECT created_at FROM users WHERE id = $user_id")->fetch_assoc();
            if ($u_check && strtotime($u_check['created_at']) >= strtotime('-7 days')) {
                $is_authorized = true;
            }
        } elseif ($t_audience === 'loyal') {
            // Kiểm tra xem User có >= 3 đơn hàng thành công không
            $o_check = $conn->query("SELECT COUNT(*) as cnt FROM orders WHERE user_id = $user_id AND status = 'completed'")->fetch_assoc();
            if ($o_check && $o_check['cnt'] >= 3) {
                $is_authorized = true;
            }
        }

        if (!$is_started) {
            $_SESSION['discount_error'] = "Mã giảm giá này chưa đến thời gian áp dụng!";
        } elseif ($is_ended) {
            $_SESSION['discount_error'] = "Mã giảm giá này đã hết hạn sử dụng!";
        } elseif ($limit_reached) {
            $_SESSION['discount_error'] = "Mã giảm giá này đã hết lượt sử dụng!";
        } elseif ($user_usage_check && $user_usage_check->num_rows > 0) {
            $_SESSION['discount_error'] = "Bạn đã sử dụng mã giảm giá này cho đơn hàng khác rồi!";
        } elseif (!$is_authorized) {
             $_SESSION['discount_error'] = "Mã giảm giá này không dành cho bạn hoặc đã được sử dụng!";
        } elseif ($temp_total < $row['min_order_value']) {
            $_SESSION['discount_error'] = "Đơn hàng tối thiểu " . number_format($row['min_order_value'], 0, ',', '.') . "₫ mới được áp dụng mã này!";
        } else {
            // Hợp lệ -> Lưu Session
            $_SESSION['discount_id'] = $discount_id;
            $_SESSION['discount_code'] = $discount_code;
            if ($row['discount_type'] === 'percent') {
                $_SESSION['discount_percent'] = $row['amount'];
                $_SESSION['discount_fixed'] = 0;
                $_SESSION['max_discount_amount'] = $row['max_discount_amount'];
            } else {
                $_SESSION['discount_percent'] = 0;
                $_SESSION['discount_fixed'] = $row['amount'];
                $_SESSION['max_discount_amount'] = 0;
            }
            unset($_SESSION['discount_error']);
        }
    } else {
        $_SESSION['discount_error'] = "Mã giảm giá không tồn tại hoặc đã bị ngừng kích hoạt!";
    }

    echo "<script>window.location.href='index.php?page=cart';</script>";
    exit;
}

// Lấy danh sách sản phẩm trong giỏ hàng của người dùng
$sql = "SELECT ci.product_size_id, ci.quantity, p.name, p.price, p.image, ps.size, ps.color,
               p.discount_percent, p.discount_start_date, p.discount_end_date
        FROM cart_items ci
        JOIN product_sizes ps ON ci.product_size_id = ps.id
        JOIN products p ON ps.product_id = p.id
        WHERE ci.user_id = $user_id";
$result = $conn->query($sql);
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="mb-12">
        <h1 class="text-4xl font-[900] italic text-gray-800 uppercase tracking-tighter flex items-center gap-4">
            Giỏ hàng <span class="text-red-600">của bạn</span>
        </h1>
        <div class="h-1.5 w-20 bg-red-600 mt-3 rounded-full"></div>
    </div>

    <?php if ($result && $result->num_rows > 0): ?>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">

        <!-- LEFT: Bảng sản phẩm -->
        <div class="lg:col-span-8">
            <div class="bg-white rounded-3xl border border-gray-100 overflow-hidden">
                <table class="w-full border-collapse" id="cart-table">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="p-6 text-left text-[10px] font-black uppercase tracking-widest text-gray-400">Sản
                                phẩm</th>
                            <th class="p-6 text-center text-[10px] font-black uppercase tracking-widest text-gray-400">
                                Giá</th>
                            <th class="p-6 text-center text-[10px] font-black uppercase tracking-widest text-gray-400">
                                Số lượng</th>
                            <th class="p-6 text-center text-[10px] font-black uppercase tracking-widest text-gray-400">
                                Tổng</th>
                            <th class="p-6 text-center text-[10px] font-black uppercase tracking-widest text-gray-400">
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $total = 0;
                            while ($row = $result->fetch_assoc()):
                                $unit_price = $row['price'];

                                // Tính toán mức giảm giá
                                $d_percent = $row['discount_percent'] ?? 0;
                                $now = time();
                                $d_start_valid = empty($row['discount_start_date']) || strtotime($row['discount_start_date']) <= $now;
                                $d_end_valid = empty($row['discount_end_date']) || strtotime($row['discount_end_date']) >= $now;

                                if ($d_percent > 0 && $d_start_valid && $d_end_valid) {
                                    $unit_price = $row['price'] * (1 - $d_percent / 100);
                                }

                                $subtotal = $unit_price * $row['quantity'];
                                $total += $subtotal;
                        ?>
                        <tr class="group" data-product-size-id="<?= $row['product_size_id'] ?>">
                            <td class="p-6">
                                <div class="flex items-center gap-4">
                                    <div class="w-20 h-24 bg-gray-50 rounded-2xl overflow-hidden shrink-0">
                                        <img src="<?= htmlspecialchars($row['image']) ?>" alt=""
                                            class="w-full h-full object-cover">
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-gray-800 mb-1 line-clamp-2">
                                            <?= htmlspecialchars($row['name']) ?></h4>
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="px-2 py-0.5 bg-gray-100 rounded text-[10px] font-black uppercase text-gray-500">
                                                Size: <?= htmlspecialchars($row['size']) ?>
                                            </span>
                                            <?php if (!empty($row['color'])): ?>
                                            <span
                                                class="px-2 py-0.5 bg-gray-100 rounded text-[10px] font-black uppercase text-gray-500">
                                                Màu: <?= htmlspecialchars($row['color']) ?>
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="p-6 text-center">
                                <?php if ($unit_price < $row['price']): ?>
                                <div class="flex flex-col">
                                    <span
                                        class="text-red-600 font-bold"><?= number_format($unit_price, 0, ',', '.') ?>₫</span>
                                    <span
                                        class="text-[10px] text-gray-400 line-through"><?= number_format($row['price'], 0, ',', '.') ?>₫</span>
                                </div>
                                <?php else: ?>
                                <span
                                    class="font-bold text-gray-700"><?= number_format($unit_price, 0, ',', '.') ?>₫</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-6">
                                <div class="flex justify-center items-center gap-3">
                                    <button
                                        class="decrease w-8 h-8 flex items-center justify-center bg-gray-100 text-gray-600 rounded-lg hover:bg-gray-200 transition font-black">−</button>
                                    <span
                                        class="quantity font-black text-gray-800 min-w-[20px] text-center"><?= $row['quantity'] ?></span>
                                    <button
                                        class="increase w-8 h-8 flex items-center justify-center bg-gray-100 text-gray-600 rounded-lg hover:bg-gray-200 transition font-black">+</button>
                                </div>
                            </td>
                            <td class="p-6 text-center font-black text-red-600 subtotal">
                                <?= number_format($subtotal, 0, ',', '.') ?>₫
                            </td>
                            <td class="p-6">
                                <button
                                    class="delete-item w-10 h-10 flex items-center justify-center text-gray-300 hover:text-red-500 hover:bg-red-50 rounded-xl transition">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-8 flex items-center gap-4">
                <a href="index.php?page=new_products"
                    class="inline-flex items-center gap-2 font-bold text-gray-500 hover:text-red-600 transition">
                    <i class="fa-solid fa-arrow-left-long"></i> Tiếp tục mua sắm
                </a>
            </div>
        </div>

        <!-- RIGHT: Summary -->
        <div class="lg:col-span-4">
            <div class="sticky top-28 space-y-6">
                <!-- Promo Code -->
                <div class="bg-white p-6 rounded-3xl border border-gray-100">
                    <h3 class="text-xs font-black uppercase tracking-widest text-gray-400 mb-4">Mã giảm giá</h3>
                    <form method="POST" class="flex gap-2">
                        <input type="text" name="coupon_code" placeholder="Nhập mã ưu đãi..."
                            class="flex-1 bg-gray-50 border border-gray-100 px-4 py-3 rounded-xl font-bold focus:outline-none focus:border-red-600 focus:bg-white transition"
                            required>
                        <button type="submit"
                            class="bg-black text-white px-6 py-3 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-red-600 transition shadow-lg">
                            Dùng
                        </button>
                    </form>

                    <div class="mt-6 border-t border-gray-100 pt-6">
                        <h4 class="text-[10px] font-black uppercase tracking-widest text-gray-400 mb-3">Mã giảm giá có sẵn</h4>
                        <div class="space-y-3 max-h-[200px] overflow-y-auto pr-2 custom-scrollbar">
                            <?php
                            $now_str = date('Y-m-d H:i:s');
                            // Thuật toán lấy mã giảm giá: Phù hợp với đối tượng User hiện tại
                            $v_sql = "SELECT d.* FROM discounts d 
                                      WHERE d.active = 1 
                                      AND (
                                          d.target_audience = 'all'
                                          OR (d.target_audience = 'new' AND (SELECT created_at FROM users WHERE id = $user_id) >= DATE_SUB(NOW(), INTERVAL 7 DAY))
                                          OR (d.target_audience = 'loyal' AND (SELECT COUNT(*) FROM orders WHERE user_id = $user_id AND status = 'completed') >= 3)
                                      )
                                      AND (d.start_date IS NULL OR d.start_date <= '$now_str') 
                                      AND (d.end_date IS NULL OR d.end_date >= '$now_str')
                                      ORDER BY d.amount DESC";
                            $vouchers = $conn->query($v_sql);
                            
                            $visible_vouchers_count = 0;
                            if ($vouchers && $vouchers->num_rows > 0):
                                while ($v = $vouchers->fetch_assoc()):
                                    // 1. Kiểm tra giới hạn lượt dùng hệ thống
                                    $usage_res = $conn->query("SELECT COUNT(*) as count FROM discount_usages WHERE discount_id = " . $v['id']);
                                    $usage_count = $usage_res->fetch_assoc()['count'];
                                    if ($v['usage_limit'] && $usage_count >= $v['usage_limit']) continue;

                                    // 2. Kiểm tra xem người dùng hiện tại đã dùng mã này chưa
                                    $user_usage_check = $conn->query("SELECT id FROM discount_usages WHERE discount_id = " . $v['id'] . " AND user_id = $user_id");
                                    if ($user_usage_check && $user_usage_check->num_rows > 0) continue;

                                    // 3. Kiểm tra điều kiện đơn hàng tối thiểu
                                    if ($total < $v['min_order_value']) continue;

                                    $visible_vouchers_count++;
                            ?>
                            <div class="p-3 rounded-2xl border border-red-100 bg-red-50/30 transition-all">
                                <div class="flex justify-between items-start gap-3">
                                    <div>
                                        <div class="font-black text-red-600 text-sm uppercase tracking-wider"><?= htmlspecialchars($v['code']) ?></div>
                                        <p class="text-[10px] font-bold text-gray-500 leading-tight mt-0.5">
                                            Giảm <?= $v['discount_type'] == 'percent' ? number_format($v['amount']) . '%' : number_format($v['amount'], 0, ',', '.') . '₫' ?>
                                            <?php if ($v['min_order_value'] > 0): ?>
                                                cho đơn từ <?= number_format($v['min_order_value'], 0, ',', '.') ?>₫
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <form method="POST">
                                        <input type="hidden" name="coupon_code" value="<?= htmlspecialchars($v['code']) ?>">
                                        <button type="submit" class="text-[10px] font-black uppercase tracking-widest text-red-600 hover:text-black transition">Dùng</button>
                                    </form>
                                </div>
                            </div>
                            <?php endwhile; ?>
                            <?php endif; ?>
                            
                            <?php if ($visible_vouchers_count === 0): ?>
                                <p class="text-xs text-gray-400 italic">Hiện không có mã giảm giá nào phù hợp.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['discount_code'])): ?>
                    <div class="mt-4 flex items-center justify-between p-3 bg-green-50 rounded-xl border border-green-100">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-green-500"></i>
                            <span class="text-xs font-bold text-green-700">
                                Mã <span class="uppercase"><?= htmlspecialchars($_SESSION['discount_code']) ?></span> đã applied
                            </span>
                        </div>
                        <a href="handlers/remove_discount.php" class="text-xs font-bold text-red-500 hover:underline">Gỡ</a>
                    </div>
                    <?php elseif (isset($_SESSION['discount_error'])): ?>
                    <div class="mt-4 flex items-center gap-2 p-3 bg-red-50 rounded-xl border border-red-100">
                        <i class="fa-solid fa-circle-exclamation text-red-500"></i>
                        <span
                            class="text-xs font-bold text-red-700"><?= htmlspecialchars($_SESSION['discount_error']) ?></span>
                    </div>
                    <?php unset($_SESSION['discount_error']); ?>
                    <?php endif; ?>
                </div>

                <!-- Tổng đơn hàng -->
                <?php
                    $discount_percent = $_SESSION['discount_percent'] ?? 0;
                    $discount_fixed = $_SESSION['discount_fixed'] ?? 0;
                    $max_discount = $_SESSION['max_discount_amount'] ?? 0;
                    $discount_value = 0;

                    if ($discount_percent > 0) {
                        $discount_value = ($total * $discount_percent) / 100;
                        if ($max_discount > 0 && $discount_value > $max_discount) {
                            $discount_value = $max_discount;
                        }
                    } elseif ($discount_fixed > 0) {
                        $discount_value = $discount_fixed;
                    }

                    $final_total = max(0, $total - $discount_value);
                    ?>
                <div class="bg-gray-900 text-white p-8 rounded-3xl shadow-xl shadow-gray-200">
                    <h3
                        class="text-xs font-black uppercase tracking-[0.2em] text-gray-400 mb-8 border-b border-white/10 pb-4">
                        Tóm tắt đơn hàng
                    </h3>

                    <div class="space-y-4 mb-8">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-400">Tạm tính</span>
                            <span class="font-bold"><?= number_format($total, 0, ',', '.') ?>₫</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-400">Giảm giá</span>
                            <span
                                class="font-black text-green-400">−<?= number_format($discount_value, 0, ',', '.') ?>₫</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-400">Vận chuyển</span>
                            <span class="font-black text-blue-400 uppercase text-[10px] tracking-widest">Miễn phí</span>
                        </div>
                    </div>

                    <div class="border-t border-white/10 pt-6 mb-8">
                        <div class="flex justify-between items-end">
                            <span class="text-gray-400 font-bold uppercase text-[10px] tracking-widest">Tổng cộng</span>
                            <span id="cart-total" class="text-3xl font-[900] italic tracking-tighter text-red-500">
                                <?= number_format($final_total, 0, ',', '.') ?>₫
                            </span>
                        </div>
                    </div>

                    <a href="index.php?page=checkout"
                        class="block w-full text-center bg-red-600 hover:bg-white hover:text-black py-4 rounded-2xl font-black uppercase tracking-widest shadow-lg shadow-red-600/30 transition-all transform hover:-translate-y-1">
                        Thanh toán ngay
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="text-center py-16 text-gray-500 text-lg">
        🛒 Giỏ hàng của bạn đang trống.<br>
        <a href="index.php?page=home" class="text-red-600 font-semibold hover:underline mt-3 inline-block">
            Tiếp tục mua sắm
        </a>
    </div>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const cartTable = document.getElementById("cart-table");

    // Tăng / Giảm số lượng
    cartTable?.addEventListener("click", async (e) => {
        const btn = e.target;
        const row = btn.closest("tr");
        if (!row) return;

        const productId = row.dataset.productSizeId;
        const quantityEl = row.querySelector(".quantity");
        let quantity = parseInt(quantityEl.textContent);

        if (btn.classList.contains("increase")) quantity++;
        else if (btn.classList.contains("decrease") && quantity > 1) quantity--;
        else return;

        // Gửi AJAX cập nhật
        const res = await fetch("handlers/update_cart.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: `product_size_id=${productId}&quantity=${quantity}`
        });
        const data = await res.json();

        if (data.success) {
            quantityEl.textContent = quantity;
            row.querySelector(".subtotal").textContent = data.subtotal + "₫";
            document.getElementById("cart-total").textContent = data.total + "₫";
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Opps...',
                text: data.message || 'Lỗi cập nhật số lượng'
            });
        }
    });

    // Xóa sản phẩm bằng SweetAlert
    cartTable?.addEventListener("click", (e) => {
        if (e.target.closest(".delete-item")) {
            const row = e.target.closest("tr");
            const productId = row.dataset.productSizeId;

            Swal.fire({
                title: "Xác nhận xóa?",
                text: "Bạn có chắc muốn xóa sản phẩm này khỏi giỏ hàng?",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#e3342f",
                cancelButtonColor: "#6c757d",
                confirmButtonText: "Xóa",
                cancelButtonText: "Hủy"
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `?page=cart&remove=${productId}`;
                }
            });
        }
    });
});
</script>