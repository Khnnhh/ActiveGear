<?php
require_once "./config/db.php";

$error = '';
$message = '';
$valid_token = false;

$token = $_GET['token'] ?? '';

if (!empty($token)) {
    //Có token không quá hạn
    $result = $conn->query("SELECT id FROM users WHERE reset_token = '$token' AND reset_token_expiry > NOW()");
    if ($result) {
    if ($result->num_rows > 0) {
    $valid_token = true;
    $user = $result->fetch_assoc();
    } else {
    $error = "Liên kết đã hết hạn hoặc không hợp lệ.";
    }
    } else {
    $error = "Lỗi hệ thống: Không thể kiểm tra mã xác thực. " . $conn->error;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $valid_token) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
    $error = "Mật khẩu xác nhận không khớp.";
    } else {
    $user_id = $user['id'];
    $update_query = $conn->query("UPDATE users SET password = '$new_password', reset_token = NULL, reset_token_expiry = NULL WHERE id = $user_id");
    if ($update_query) {
    $message = "Mật khẩu đã được cập nhật thành công!";
    $valid_token = false;
    } else {
    $error = "Lỗi hệ thống khi cập nhật mật khẩu.";
    }
    }
}
?>

<main class="page-content active flex-1">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 flex justify-center items-center">
        <div class="bg-white border border-gray-200 rounded-3xl p-10 shadow-xl w-full max-w-md">
            <h2 class="text-3xl font-black uppercase tracking-tight mb-2 text-center italic">Đặt lại mật khẩu</h2>
            <p class="text-xs text-gray-500 text-center mb-8 uppercase tracking-widest">Tạo mật khẩu mới cho tài khoản
                của bạn</p>

            <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 p-3 mb-4 rounded-xl">
                <?= $error ?>
            </div>
            <?php endif; ?>

            <?php if ($message): ?>
            <div class="bg-green-50 border border-green-200 text-green-600 p-3 mb-4 rounded-xl text-center">
                <p class="mb-4"><?= $message ?></p>
                <a href="index.php?page=login"
                    class="bg-gray-900 text-white px-6 py-2 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-red-600 transition inline-block">Đăng
                    nhập ngay</a>
            </div>
            <?php endif; ?>

            <?php if ($valid_token): ?>
            <form method="POST" class="space-y-6">
                <div>
                    <label class="text-xs font-black uppercase tracking-widest text-gray-500">Mật khẩu mới</label>
                    <input type="password" name="new_password" required
                        class="w-full mt-2 px-4 py-3 border rounded-xl focus:ring-2 focus:ring-red-600 outline-none">
                </div>

                <div>
                    <label class="text-xs font-black uppercase tracking-widest text-gray-500">Xác nhận mật khẩu</label>
                    <input type="password" name="confirm_password" required
                        class="w-full mt-2 px-4 py-3 border rounded-xl focus:ring-2 focus:ring-red-600 outline-none">
                </div>

                <button type="submit"
                    class="w-full bg-red-600 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-red-700 transition shadow-lg shadow-red-200">
                    Cập nhật mật khẩu
                </button>
            </form>
            <?php elseif (!$message && !empty($token)): ?>
            <div class="text-center">
                <p class="text-gray-600 mb-6"><?= $error ?: "Liên kết không hợp lệ hoặc đã qua sử dụng." ?></p>
                <a href="index.php?page=login" class="text-red-600 hover:underline">Quay lại đăng nhập</a>
            </div>
            <?php elseif (!$message && empty($token)): ?>
            <div class="text-center">
                <p class="text-gray-600 mb-6">Vui lòng sử dụng liên kết khôi phục mật khẩu được gửi đến email
                    của bạn.</p>
                <a href="index.php?page=login" class="text-red-600 hover:underline">Quay lại đăng nhập</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>