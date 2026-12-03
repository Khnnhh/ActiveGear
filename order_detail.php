<?php
// Nhúng kết nối cơ sở dữ liệu
require_once "./config/db.php";

// Kiểm tra quyền: Chỉ người đã đăng nhập mới được xem chi tiết đơn hàng
if (!isset($_SESSION['user'])) {
    header("Location: index.php?page=login&msg=Vui lòng đăng nhập");
    exit;
}

$user_id = $_SESSION['user']['id'];
// Lấy mã đơn hàng từ tham số URL (GET)
$order_code = isset($_GET['code']) ? $_GET['code'] : '';

// Kiểm tra mã đơn hàng hợp lệ
if (!$order_code) {
    echo "<div class='text-center py-20 text-red-500'>Mã đơn hàng không hợp lệ.</div>";
    exit;
}

// Chế độ bảo mật: Truy vấn thông tin đơn hàng dựa trên ORDER_CODE và USER_ID (ngăn người dùng xem lén đơn của người khác)
$sql = "SELECT * FROM orders WHERE order_code = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $order_code, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

// Nếu không tìm thấy đơn hàng thuộc về người dùng này
if (!$order) {
    echo "<div class='text-center py-20 text-gray-500'>Không tìm thấy đơn hàng hoặc bạn không có quyền xem đơn hàng này.</div>";
    exit;
}

// Lấy danh sách sản phẩm chi tiết trong đơn hàng (Order Items)
// Đồng thời LEFT JOIN với bảng reviews để kiểm tra xem sản phẩm nào đã được đánh giá chưa
$items_sql = "SELECT oi.*, p.image, ps.product_id, r.id as review_id, r.rating, r.comment
    FROM order_items oi
    LEFT JOIN product_sizes ps ON oi.product_size_id = ps.id
    LEFT JOIN products p ON ps.product_id = p.id
    LEFT JOIN reviews r ON r.order_id = oi.order_id AND r.product_id = ps.product_id AND r.user_id = ?
    WHERE oi.order_id = ?";

$stmt_items = $conn->prepare($items_sql);
$stmt_items->bind_param("ii", $user_id, $order['id']);
$stmt_items->execute();
$items_result = $stmt_items->get_result();
?>

<main class="page-content active flex-1">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'cancelled_success'): ?>
        <div class="mb-6 bg-green-50 text-green-700 border border-green-200 p-4 rounded-xl font-bold flex items-center">
            <i class="fa-solid fa-check-circle mr-2"></i> Đơn hàng đã được hủy thành công.
        </div>
        <?php endif; ?>

        <div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <a href="index.php?page=orders"
                    class="text-gray-500 hover:text-red-600 font-bold uppercase tracking-widest mb-2 inline-block">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Quay lại danh sách
                </a>
                <h1 class="text-3xl font-black uppercase italic tracking-tighter">
                    Đơn hàng #<?= htmlspecialchars($order['order_code']) ?>
                </h1>
                <p class="text-gray-500 mt-1">
                    Ngày đặt: <?= date('d/m/Y H:i', strtotime($order['order_date'])) ?>
                </p>
            </div>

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
            <div class="flex items-center gap-3">
                <?php if ($order['status'] == 'pending'): ?>
                <form action="handlers/cancel_order.php" method="POST"
                    onsubmit="return confirm('Bạn có chắc chắn muốn hủy đơn hàng này?');">
                    <input type="hidden" name="order_code" value="<?= htmlspecialchars($order['order_code']) ?>">
                    <button type="submit"
                        class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-widest text-red-600 border border-red-200 hover:bg-red-50 hover:border-red-500 transition">
                        Hủy đơn
                    </button>
                </form>
                <?php endif; ?>

                <span
                    class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-widest <?= $st['bg'] ?> <?= $st['text'] ?>">
                    <?= $st['label'] ?>
                </span>
            </div>
        </div>

        <div class="bg-white rounded-3xl shadow-xl overflow-hidden border border-gray-100">
            <div class="p-6 border-b border-gray-100 bg-gray-50">
                <h3 class="font-black uppercase tracking-widest text-gray-700">Sản phẩm đã mua</h3>
            </div>

            <div class="divide-y divide-gray-100">
                <?php while ($item = $items_result->fetch_assoc()): ?>
                <div class="p-6 flex flex-col sm:flex-row items-center gap-6">
                    <div class="w-20 h-20 bg-gray-100 rounded-xl overflow-hidden flex-shrink-0 border">
                        <?php if (!empty($item['image'])): ?>
                        <img src="<?= htmlspecialchars($item['image']) ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-gray-400">
                            <i class="fa-solid fa-image"></i>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="flex-1 text-center sm:text-left">
                        <h4 class="font-bold text-gray-900"><?= htmlspecialchars($item['product_name']) ?></h4>
                        <p class="text-gray-500 mt-1">
                            Size: <span
                                class="font-bold text-gray-700"><?= htmlspecialchars($item['product_size']) ?></span>
                            <?php if (!empty($item['product_color'])): ?>
                            <span class="mx-2">|</span>
                            Màu: <span
                                class="font-bold text-gray-700"><?= htmlspecialchars($item['product_color']) ?></span>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="text-right flex flex-col items-end">
                        <p class="text-gray-500">
                            <?= number_format($item['price_at_purchase'], 0, ',', '.') ?>₫ x <?= $item['quantity'] ?>
                        </p>
                        <p class="font-black text-red-600 italic text-lg mt-1">
                            <?= number_format($item['price_at_purchase'] * $item['quantity'], 0, ',', '.') ?>₫
                        </p>

                        <?php if ($order['status'] == 'completed'): ?>
                        <div class="mt-3">
                            <?php if ($item['review_id']): ?>
                            <div class="flex items-center gap-1 text-yellow-400 font-bold">
                                <?php for($i=1; $i<=5; $i++): ?>
                                <i class="fa-<?= $i <= $item['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                                <?php endfor; ?>
                                <span class="ml-1 text-gray-400 font-normal">(Đã đánh giá)</span>
                            </div>
                            <?php else: ?>
                            <button
                                onclick="openReviewModal(<?= $order['id'] ?>, <?= $item['product_id'] ?>, '<?= addslashes($item['product_name']) ?>')"
                                class="bg-gray-900 text-white px-4 py-2 rounded-lg text-xs font-bold uppercase tracking-widest hover:bg-red-600 transition">
                                Đánh giá sản phẩm
                            </button>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

            <div class="bg-gray-50 p-8 border-t border-gray-100">
                <div class="flex justify-between items-center text-lg">
                    <span class="font-bold text-gray-600">Tổng cộng</span>
                    <span class="font-black text-2xl text-red-600 italic">
                        <?= number_format($order['total_amount'], 0, ',', '.') ?>₫
                    </span>
                </div>
            </div>
        </div>

    </div>
</main>

<!-- Review Modal -->
<div id="reviewModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg overflow-hidden shadow-2xl scale-95 opacity-0 transition-all duration-300"
        id="reviewModalContent">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50">
            <h3 class="text-xl font-black uppercase italic tracking-tighter">Đánh giá sản phẩm</h3>
            <button onclick="closeReviewModal()" class="text-gray-400 hover:text-red-600 transition">
                <i class="fa-solid fa-xmark text-2xl"></i>
            </button>
        </div>
        <form id="reviewForm" class="p-6">
            <input type="hidden" name="order_id" id="review_order_id">
            <input type="hidden" name="product_id" id="review_product_id">

            <div class="mb-6">
                <p class="font-bold text-gray-500 uppercase tracking-widest mb-3" id="review_product_name"></p>
                <div class="flex gap-2 text-3xl text-gray-200" id="starRating">
                    <?php for($i=1; $i<=5; $i++): ?>
                    <i class="fa-solid fa-star cursor-pointer hover:text-yellow-400 transition"
                        data-rating="<?= $i ?>"></i>
                    <?php endfor; ?>
                </div>
                <input type="hidden" name="rating" id="review_rating" value="5">
            </div>

            <div class="mb-6">
                <label class="block font-bold text-gray-700 uppercase tracking-widest mb-2">Nhận xét của bạn</label>
                <textarea name="comment" rows="4"
                    class="w-full px-4 py-3 rounded-2xl border border-gray-200 focus:border-red-600 focus:ring-4 focus:ring-red-600/10 outline-none transition resize-none"
                    placeholder="Chia sẻ cảm nhận của bạn về sản phẩm..."></textarea>
            </div>

            <button type="submit"
                class="w-full bg-red-600 text-white font-black py-4 rounded-2xl uppercase tracking-widest hover:bg-red-700 transition shadow-lg shadow-red-600/20">
                Gửi đánh giá
            </button>
        </form>
    </div>
</div>

<script>
const reviewModal = document.getElementById('reviewModal');
const reviewModalContent = document.getElementById('reviewModalContent');
const stars = document.querySelectorAll('#starRating i');
const ratingInput = document.getElementById('review_rating');

function openReviewModal(orderId, productId, productName) {
    document.getElementById('review_order_id').value = orderId;
    document.getElementById('review_product_id').value = productId;
    document.getElementById('review_product_name').innerText = productName;

    reviewModal.classList.remove('hidden');
    reviewModal.classList.add('flex');
    setTimeout(() => {
        reviewModalContent.classList.remove('scale-95', 'opacity-0');
        reviewModalContent.classList.add('scale-100', 'opacity-100');
    }, 10);

    updateStars(5);
}

function closeReviewModal() {
    reviewModalContent.classList.add('scale-95', 'opacity-0');
    reviewModalContent.classList.remove('scale-100', 'opacity-100');
    setTimeout(() => {
        reviewModal.classList.remove('flex');
        reviewModal.classList.add('hidden');
    }, 300);
}

function updateStars(rating) {
    ratingInput.value = rating;
    stars.forEach(star => {
        const starRating = parseInt(star.dataset.rating);
        if (starRating <= rating) {
            star.classList.remove('text-gray-200');
            star.classList.add('text-yellow-400');
        } else {
            star.classList.add('text-gray-200');
            star.classList.remove('text-yellow-400');
        }
    });
}

stars.forEach(star => {
    star.addEventListener('click', () => {
        updateStars(parseInt(star.dataset.rating));
    });
});

document.getElementById('reviewForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);

    try {
        const response = await fetch('includes/add_review_handler.php', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Thành công!',
                text: 'Cảm ơn bạn đã đánh giá sản phẩm!',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                window.location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Lỗi',
                text: data.message || 'Đã có lỗi xảy ra'
            });
        }
    } catch (error) {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: 'Không thể gửi đánh giá. Vui lòng thử lại sau.'
        });
    }
});
</script>