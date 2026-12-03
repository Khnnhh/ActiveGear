<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "./config/db.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php?page=login&msg=Vui lòng đăng nhập để thanh toán");
    exit;
}

$user_id = $_SESSION['user']['id'];

$user_sql = "SELECT * FROM users WHERE id = $user_id";
$user = $conn->query($user_sql)->fetch_assoc();

// Lấy danh sách sản phẩm trong giỏ hàng để hiển thị tóm tắt đơn hàng
$cart_sql = "SELECT ci.product_size_id, ci.quantity, p.name, p.price, p.image, ps.size, ps.color,
    p.discount_percent, p.discount_start_date, p.discount_end_date
    FROM cart_items ci
    JOIN product_sizes ps ON ci.product_size_id = ps.id
    JOIN products p ON ps.product_id = p.id
    WHERE ci.user_id = $user_id";
$cart_result = $conn->query($cart_sql);

// Chặn thanh toán nếu giỏ hàng trống
if (!$cart_result || $cart_result->num_rows == 0) {
    echo "<script>alert('Giỏ hàng trống!'); window.location.href='index.php?page=cart';</script>";
    exit;
}

// --- Tính toán tổng tiền của các sản phẩm ---
$total = 0;
$items = [];
while ($row = $cart_result->fetch_assoc()) {
    $unit_price = $row['price'];
    
    // Kiểm tra và áp dụng giảm giá trực tiếp trên từng sản phẩm (Sale Price)
    $d_percent = $row['discount_percent'] ?? 0;
    $now = time();
    $d_start_valid = empty($row['discount_start_date']) || strtotime($row['discount_start_date']) <= $now;
    $d_end_valid = empty($row['discount_end_date']) || strtotime($row['discount_end_date']) >= $now;
    
    if ($d_percent > 0 && $d_start_valid && $d_end_valid) {
    $unit_price = $row['price'] * (1 - $d_percent / 100);
    }

    $subtotal = $unit_price * $row['quantity'];
    $total += $subtotal;
    
    $items[] = array_merge($row, ['final_price' => $unit_price, 'subtotal' => $subtotal]);
}

// --- Xử lý logic Giảm giá toàn đơn hàng (Voucher) từ Session ---
$discount_code = $_SESSION['discount_code'] ?? null;
$discount_percent = $_SESSION['discount_percent'] ?? 0;
$discount_fixed = $_SESSION['discount_fixed'] ?? 0;
$max_discount = $_SESSION['max_discount_amount'] ?? 0;
$discount_amt = 0;

if ($discount_percent > 0) {
    $discount_amt = ($total * $discount_percent) / 100; // Giảm theo %
    if ($max_discount > 0 && $discount_amt > $max_discount) {
        $discount_amt = $max_discount;
    }
} elseif ($discount_fixed > 0) {
    $discount_amt = $discount_fixed; // Giảm số tiền cố định
}

// Tính tổng tiền cuối cùng sau khi trừ Voucher
$final_total = max(0, $total - $discount_amt);
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="text-3xl font-black uppercase italic text-gray-800">Thanh toán</h1>
        <div class="h-1 w-16 bg-red-600 mt-2"></div>
    </div>

    <form action="handlers/process_checkout.php" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-10">

        <!-- LEFT: SHIPPING INFO -->
        <div class="lg:col-span-7 space-y-8">
            <div class="bg-white p-6 rounded-2xl shadow-lg border border-gray-100">
                <h2 class="text-xl font-bold uppercase mb-6 flex items-center gap-2">
                    <i class="fa-solid fa-location-dot text-red-600"></i> Thông tin giao hàng
                </h2>

                <div class="space-y-4">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1 uppercase">Họ và tên</label>
                        <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required
                            class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:border-red-600 focus:ring-1 focus:ring-red-600 transition">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1 uppercase">Số điện thoại</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" required
                                class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:border-red-600 focus:ring-1 focus:ring-red-600 transition">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1 uppercase">Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required
                                class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:border-red-600 focus:ring-1 focus:ring-red-600 transition">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1 uppercase">Địa chỉ nhận hàng</label>
                        <input type="text" name="address" value="<?= htmlspecialchars($user['address']) ?>" required
                            placeholder="Số nhà, đường, phường/xã..."
                            class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:border-red-600 focus:ring-1 focus:ring-red-600 transition">
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1 uppercase">Ghi chú (Tùy chọn)</label>
                        <textarea name="note" rows="2" placeholder="Ví dụ: Giao hàng giờ hành chính..."
                            class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:border-red-600 focus:ring-1 focus:ring-red-600 transition"></textarea>
                    </div>
                </div>
            </div>

            <!-- PAYMENT METHOD -->
            <div class="bg-white p-6 rounded-2xl shadow-lg border border-gray-100">
                <h2 class="text-xl font-bold uppercase mb-6 flex items-center gap-2">
                    <i class="fa-solid fa-credit-card text-red-600"></i> Phương thức thanh toán
                </h2>

                <div class="space-y-3">
                    <!-- COD -->
                    <label
                        class="flex items-center gap-4 p-4 border rounded-xl cursor-pointer hover:bg-gray-50 transition relative overflow-hidden group">
                        <input type="radio" name="payment_method" value="cod"
                            class="peer h-5 w-5 text-red-600 focus:ring-red-500" checked>
                        <div class="flex items-center gap-4 z-10">
                            <i class="fa-solid fa-money-bill-wave text-2xl text-green-600"></i>
                            <div>
                                <p class="font-bold text-gray-800">Thanh toán khi nhận hàng (COD)</p>
                                <p class="text-gray-500">Thanh toán bằng tiền mặt khi shipper giao hàng.</p>
                            </div>
                        </div>
                        <div
                            class="absolute inset-0 border-2 border-transparent peer-checked:border-red-600 rounded-xl pointer-events-none transition">
                        </div>
                    </label>

                    <!-- Bank Transfer -->
                    <label
                        class="flex items-center gap-4 p-4 border rounded-xl cursor-pointer hover:bg-gray-50 transition relative overflow-hidden group">
                        <input type="radio" name="payment_method" value="bank_transfer"
                            class="peer h-5 w-5 text-red-600 focus:ring-red-500">
                        <div class="flex items-center gap-4 z-10">
                            <i class="fa-solid fa-building-columns text-2xl text-blue-600"></i>
                            <div>
                                <p class="font-bold text-gray-800">Chuyển khoản ngân hàng (VietQR)</p>
                                <p class="text-gray-500">Quét mã QR để thanh toán nhanh chóng và an toàn.</p>
                            </div>
                        </div>
                        <div
                            class="absolute inset-0 border-2 border-transparent peer-checked:border-red-600 rounded-xl pointer-events-none transition">
                        </div>
                    </label>

                    <!-- VietQR Preview Info -->
                    <div id="qr-info" class="hidden mt-4 p-4 bg-blue-50 border border-blue-100 rounded-xl">
                        <div class="flex flex-col items-center text-center">
                            <p class="text-xs text-blue-800 font-bold uppercase mb-3">Mã QR Thanh toán</p>
                            <img src="https://img.vietqr.io/image/BIDV-2154322969-compact2.png?amount=<?= $final_total ?>&addInfo=Thanh%20toan%20don%20hang&accountName=TRAN%20ANH%20DUNG"
                                class="w-48 h-auto rounded-lg border bg-white p-2" alt="VietQR">
                            <div class="mt-3">
                                <p class="font-bold text-gray-800">BIDV: 2154322969</p>
                                <p class="text-gray-500 text-xs uppercase">TRAN ANH DUNG</p>
                            </div>
                        </div>
                    </div>

                    <script>
                    document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
                        radio.addEventListener('change', (e) => {
                            const qrInfo = document.getElementById('qr-info');
                            if (e.target.value === 'bank_transfer') {
                                qrInfo.classList.remove('hidden');
                            } else {
                                qrInfo.classList.add('hidden');
                            }
                        });
                    });
                    </script>
                </div>
            </div>
        </div>

        <!-- RIGHT: SUMMARY -->
        <div class="lg:col-span-5">
            <div class="bg-gray-50 p-6 rounded-2xl sticky top-24 border border-gray-200">
                <h2 class="text-lg font-black uppercase mb-4 tracking-widest text-gray-700">Đơn hàng của bạn</h2>

                <!-- Product List -->
                <div class="space-y-4 mb-6 max-h-[300px] overflow-y-auto pr-2">
                    <?php foreach ($items as $item): ?>
                    <div class="flex gap-4 items-center">
                        <div class="w-16 h-16 bg-white rounded-lg border p-1 relative">
                            <img src="<?= htmlspecialchars($item['image']) ?>"
                                class="w-full h-full object-cover rounded">
                            <span
                                class="absolute -top-2 -right-2 bg-gray-500 text-white text-[10px] font-bold w-5 h-5 flex items-center justify-center rounded-full">
                                <?= $item['quantity'] ?>
                            </span>
                        </div>
                        <div class="flex-1">
                            <h4 class="font-bold text-gray-800 line-clamp-2"><?= htmlspecialchars($item['name']) ?></h4>
                            <p class="text-xs text-gray-500">
                                Size: <?= htmlspecialchars($item['size']) ?>
                                <?php if (!empty($item['color'])): ?>
                                | Màu: <?= htmlspecialchars($item['color']) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold"><?= number_format($item['subtotal'], 0, ',', '.') ?>₫</p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Calculations -->
                <div class="border-t border-gray-200 pt-4 space-y-2 mb-6">
                    <div class="flex justify-between text-gray-600">
                        <span>Tạm tính</span>
                        <span><?= number_format($total, 0, ',', '.') ?>₫</span>
                    </div>
                    <?php if ($discount_amt > 0): ?>
                    <div class="flex justify-between text-green-600 font-bold">
                        <span>Giảm giá (Code: <?= htmlspecialchars($discount_code) ?>)</span>
                        <span>-<?= number_format($discount_amt, 0, ',', '.') ?>₫</span>
                    </div>
                    <?php endif; ?>
                    <div class="flex justify-between text-gray-600">
                        <span>Phí vận chuyển</span>
                        <span class="text-green-600 font-bold">Miễn phí</span>
                    </div>
                </div>

                <!-- Total -->
                <div class="border-t-2 border-dashed border-gray-300 pt-4 mb-6">
                    <div class="flex justify-between items-end">
                        <span class="font-black text-lg uppercase text-gray-800">Tổng cộng</span>
                        <div class="text-right">
                            <span class="block font-black text-2xl text-red-600 italic tracking-tighter">
                                <?= number_format($final_total, 0, ',', '.') ?>₫
                            </span>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="total_amount" value="<?= $final_total ?>">

                <button type="submit"
                    class="w-full bg-black text-white py-4 rounded-xl font-black uppercase tracking-widest hover:bg-red-600 transition shadow-lg transform hover:-translate-y-1">
                    Đặt hàng ngay
                </button>
            </div>
        </div>

    </form>
</main>