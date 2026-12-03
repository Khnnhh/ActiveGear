<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once "./config/db.php";

if (!isset($_SESSION['user'])) {
    header("Location: index.php?page=login");
    exit;
}

$user_id = $_SESSION['user']['id'];

$error = '';
$success = '';

if (isset($_POST['update_info'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    // Kiểm tra email
    $check_email = $conn->query("SELECT id FROM users WHERE email = '$email' AND id != '$user_id'");

    if ($check_email->num_rows > 0) {
        $error = "Email này đã được người khác sử dụng. Vui lòng chọn email khác.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, phone=?, address=? WHERE id=?");
        $stmt->bind_param("ssssi", $full_name, $email, $phone, $address, $user_id);

        if ($stmt->execute()) {
            $_SESSION['user']['full_name'] = $full_name;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['phone'] = $phone;
            $_SESSION['user']['address'] = $address;
            $success = "Cập nhật thông tin thành công!";
        } else {
            $error = "Lỗi hệ thống: " . $conn->error;
        }
    }
}

$user = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();
?>

<main class="max-w-3xl mx-auto px-6 py-12">
    <h1 class="text-3xl font-black uppercase italic text-center mb-8">Cập nhật thông tin cá nhân</h1>

    <?php if ($success): ?>
    <div class="mb-6 text-center bg-green-100 border-l-4 border-green-600 text-green-800 p-4 rounded-xl">
        <?= $success ?>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="mb-6 text-center bg-red-100 border-l-4 border-red-600 text-red-800 p-4 rounded-xl">
        <?= $error ?>
    </div>
    <?php endif; ?>

    <form method="POST" class="bg-white p-8 rounded-2xl shadow-lg space-y-4">
        <div>
            <label class="block font-semibold mb-1">Họ và tên</label>
            <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required
                class="w-full border border-gray-300 rounded-lg px-4 py-2 ">
        </div>
        <div>
            <label class="block font-semibold mb-1">Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required
                class="w-full border border-gray-300 rounded-lg px-4 py-2 ">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold mb-1">Số điện thoại</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 ">
            </div>
            <div>
                <label class="block font-semibold mb-1">Địa chỉ</label>
                <input type="text" name="address" value="<?= htmlspecialchars($user['address']) ?>"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2">
            </div>
        </div>

        <div class="flex justify-center items-center pt-4">
            <button type="submit" name="update_info"
                class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg font-bold transition">Lưu thay
                đổi</button>
        </div>
    </form>
</main>