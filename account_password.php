<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once "./config/db.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php?page=login");
    exit;
}

$user_id = $_SESSION['user']['id'];
$msg = "";

if (isset($_POST['change_password'])) {
    $old_pass = $_POST['old_password'];
    $new_pass = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $res = $conn->query("SELECT password FROM users WHERE id=$user_id");
    $user = $res->fetch_assoc();

    if ($old_pass !== $user['password']) {
        $msg = "Mật khẩu cũ không đúng.";
    } elseif ($new_pass !== $confirm) {
        $msg = "Mật khẩu xác nhận không khớp.";
    } else {
        $conn->query("UPDATE users SET password='$new_pass' WHERE id=$user_id");
        $msg = "Đổi mật khẩu thành công!";
    }
}
?>

<main class="page-content active flex-1">
    <div class="max-w-xl mx-auto px-4 py-20">
        <div class="text-center mb-10">
            <h1 class="text-4xl font-[900] uppercase italic tracking-tighter mb-2">Đổi <span class="text-red-600">mật
                    khẩu</span></h1>
            <p class="text-gray-500 font-bold uppercase tracking-widest text-[10px]">Security Settings</p>
        </div>

        <?php if (!empty($msg)): ?>
        <?php 
            $is_success = mb_stripos($msg, 'thành công') !== false;
            $bg_color = $is_success ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-600';
        ?>
        <div class="mb-8 p-4 rounded-2xl border <?= $bg_color ?> font-bold flex items-center gap-3">
            <i class="fa-solid <?= $is_success ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
            <?= $msg ?>
        </div>
        <?php endif; ?>

        <div
            class="bg-white rounded-[2rem] shadow-[0_20px_60px_rgba(0,0,0,0.08)] border border-gray-100 overflow-hidden">
            <div class="p-8 border-b border-gray-50 bg-gray-50/50 text-center">
                <p class="text-[15px] font-black uppercase tracking-widest text-gray-500">Cập nhật thông tin bảo mật</p>
            </div>

            <form method="POST" class="p-8 space-y-6">
                <div>
                    <label class="block text-[11px] font-black uppercase tracking-widest text-gray-700 mb-2 px-1">Mật
                        khẩu hiện tại</label>
                    <div class="relative">
                        <i class="fa-solid fa-key absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 text-xs"></i>
                        <input type="password" name="old_password" required placeholder="••••••••"
                            class="w-full bg-gray-50 border-2 border-gray-50 rounded-2xl px-10 py-4 focus:bg-white focus:border-red-600 outline-none transition-all font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6">
                    <div>
                        <label
                            class="block text-[11px] font-black uppercase tracking-widest text-gray-700 mb-2 px-1">Mật
                            khẩu mới</label>
                        <div class="relative">
                            <i
                                class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 text-xs"></i>
                            <input type="password" name="new_password" required placeholder="Nhập mật khẩu mới"
                                class="w-full bg-gray-50 border-2 border-gray-50 rounded-2xl px-10 py-4 focus:bg-white focus:border-red-600 outline-none transition-all font-bold">
                        </div>
                    </div>
                    <div>
                        <label
                            class="block text-[11px] font-black uppercase tracking-widest text-gray-700 mb-2 px-1">Xác
                            nhận mật khẩu</label>
                        <div class="relative">
                            <i
                                class="fa-solid fa-shield absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 text-xs"></i>
                            <input type="password" name="confirm_password" required placeholder="Nhập lại mật khẩu mới"
                                class="w-full bg-gray-50 border-2 border-gray-50 rounded-2xl px-10 py-4 focus:bg-white focus:border-red-600 outline-none transition-all font-bold">
                        </div>
                    </div>
                </div>

                <div class="pt-4">
                    <button type="submit" name="change_password"
                        class="w-full bg-red-600 hover:bg-black text-white py-4 rounded-2xl font-[900] uppercase tracking-widest transition-all shadow-lg shadow-red-600/20 hover:shadow-black/20 transform hover:-translate-y-0.5 active:scale-95 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-save text-xs"></i> Lưu thay đổi
                    </button>

                    <a href="?page=account_info"
                        class="block text-center mt-6 text-[11px] font-black uppercase tracking-widest text-gray-400 hover:text-red-600 transition-colors">
                        <i class="fa-solid fa-arrow-left mr-1"></i> Quay lại thông tin cá nhân
                    </a>
                </div>
            </form>
        </div>
    </div>
</main>