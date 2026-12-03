<?php
// session_start();
require_once "./config/db.php";

$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        if ($password == $user['password']) {
            // ✅ Lưu thông tin user vào session
            $_SESSION['user'] = [
                'id' => $user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];

            // ✅ Lấy lại giỏ hàng từ DB
            $user_id = $user['id'];
            $cart_query = $conn->query("SELECT SUM(quantity) AS total FROM cart_items WHERE user_id = $user_id");
            $cart_data = $cart_query->fetch_assoc();
            $_SESSION['cart_count'] = (int)($cart_data['total'] ?? 0);

            echo "<script>window.location.href='index.php';</script>";
            exit;
        } else {
            $error = "Sai mật khẩu, vui lòng thử lại.";
        }
    } else {
        $error = "Tài khoản không tồn tại.";
    }
}
?>


<main class="page-content active flex-1">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 flex justify-center items-center">
        <div class="bg-white border border-gray-200 rounded-3xl p-10 shadow-xl w-full max-w-md">
            <h2 class="text-3xl font-black uppercase tracking-tight mb-2 text-center italic">Đăng nhập</h2>
            <p class="text-xs text-gray-500 text-center mb-8 uppercase tracking-widest">Chào mừng bạn quay trở lại</p>

            <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 p-3 mb-4 rounded-xl">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label class="text-xs font-black uppercase tracking-widest text-gray-500">Email</label>
                    <input type="email" name="email" required
                        class="w-full mt-2 px-4 py-3 border rounded-xl focus:ring-2 focus:ring-red-600 outline-none">
                </div>

                <div>
                    <label class="text-xs font-black uppercase tracking-widest text-gray-500">Mật khẩu</label>
                    <input type="password" name="password" required
                        class="w-full mt-2 px-4 py-3 border rounded-xl focus:ring-2 focus:ring-red-600 outline-none">
                    <div class="text-right mt-2">
                        <a href="index.php?page=forgot_password"
                            class="text-xs text-gray-400 hover:text-red-600 transition tracking-tighter uppercase font-bold italic">Quên
                            mật khẩu?</a>
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-red-600 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-red-700 transition">
                    Tiếp tục
                </button>

                <p class="text-xs text-gray-500 text-center mt-6">Chưa có tài khoản?
                    <a href="index.php?page=register" class="text-red-600 font-bold hover:underline">Đăng ký ngay</a>
                </p>
            </form>
        </div>
    </div>
</main>