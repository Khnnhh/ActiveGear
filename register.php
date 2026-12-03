<?php
require_once "./config/db.php";
// session_start();

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $error = "Email đã tồn tại, vui lòng chọn email khác.";
    } else {
        $sql = "INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $full_name, $email, $password);
    if ($stmt->execute()) {
        echo "<script>alert('Đăng ký thành công! Hãy đăng nhập để tiếp tục.'); window.location.href='index.php?page=login';</script>";
        exit;
    } else {
        $error = "Đã có lỗi xảy ra. Vui lòng thử lại.";
    }
    }
}
?>

<main class="page-content active flex-1">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 flex justify-center items-center">
        <div class="bg-white border border-gray-200 rounded-3xl p-10 shadow-xl w-full max-w-md">
            <h2 class="text-3xl font-black uppercase tracking-tight mb-2 text-center italic">Đăng ký</h2>
            <p class="text-xs text-gray-500 text-center mb-8 uppercase tracking-widest">Tạo tài khoản mới của bạn</p>

            <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 p-3 mb-4 rounded-xl">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label class="text-xs font-black uppercase tracking-widest text-gray-500">Họ và tên</label>
                    <input type="text" name="full_name" required
                        class="w-full mt-2 px-4 py-3 border rounded-xl focus:ring-2 focus:ring-red-600 outline-none">
                </div>

                <div>
                    <label class="text-xs font-black uppercase tracking-widest text-gray-500">Email</label>
                    <input type="email" name="email" required
                        class="w-full mt-2 px-4 py-3 border rounded-xl focus:ring-2 focus:ring-red-600 outline-none">
                </div>

                <div>
                    <label class="text-xs font-black uppercase tracking-widest text-gray-500">Mật khẩu</label>
                    <input type="password" name="password" required
                        class="w-full mt-2 px-4 py-3 border rounded-xl focus:ring-2 focus:ring-red-600 outline-none">
                </div>

                <button type="submit"
                    class="w-full bg-red-600 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-red-700 transition">
                    Tạo tài khoản
                </button>

                <p class="text-xs text-gray-500 text-center mt-6">Đã có tài khoản?
                    <a href="index.php?page=login" class="text-red-600 font-bold hover:underline">Đăng nhập</a>
                </p>
            </form>
        </div>
    </div>
</main>