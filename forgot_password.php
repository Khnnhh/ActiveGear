<?php
// Tham khảo longnv.name.vn
require_once "./config/db.php";
$mailCfg = require (file_exists("./config/mail.php") ? "./config/mail.php" : "./config/mail.sample.php"); // thông tin Gmail nằm ngoài code
require "vendor/PHPMailer/src/PHPMailer.php";
require "vendor/PHPMailer/src/SMTP.php";
require 'vendor/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);

    // Kiểm tra Email tồn tại
    $result = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if ($result) {
        if ($result->num_rows > 0) {
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $update_query = $conn->query("UPDATE users SET reset_token = '$token', reset_token_expiry = '$expiry' WHERE email = '$email'");

            if ($update_query) {
                $reset_link = "http://localhost/shopthethao/index.php?page=reset_password&token=" . $token;

                $mail = new PHPMailer(true);
                try {
                    $mail->SMTPDebug = 0;
                    $mail->isSMTP();
                    $mail->CharSet = "utf-8";
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = $mailCfg['username'];
                    $mail->Password = $mailCfg['password'];
                    $mail->SMTPSecure = 'ssl';
                    $mail->Port = 465;

                    $mail->setFrom($mailCfg['username'], 'ActiveGear Support');
                    $mail->addAddress($email);

                    $mail->isHTML(true);
                    $mail->Subject = 'Khôi phục mật khẩu - ActiveGear';
                    $mail->Body = "
                        <div style='font-family: sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                            <h2 style='color: #dc2626; text-transform: uppercase;'>Khôi phục mật khẩu</h2>
                            <p>Chào bạn,</p>
                            <p>Chúng tôi nhận được yêu cầu khôi phục mật khẩu cho tài khoản ActiveGear của bạn.</p>
                            <p>Vui lòng nhấn vào nút bên dưới để đặt lại mật khẩu:</p>
                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='$reset_link' style='background: #dc2626; color: white; padding: 12px 25px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;'>ĐẶT LẠI MẬT KHẨU</a>
                            </div>
                            <p style='color: #666; font-size: 13px;'>Liên kết này sẽ có hiệu lực trong 1 giờ. Nếu bạn không yêu cầu thay đổi mật khẩu, vui lòng bỏ qua email này.</p>
                            <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                            <p style='color: #999; font-size: 12px; text-align: center;'>&copy; " . date('Y') . " ActiveGear Store. All rights reserved.</p>
                        </div>
                    ";

                    $mail->smtpConnect(array("ssl" => array(
                        "verify_peer" => false,
                        "verify_peer_name" => false,
                        "allow_self_signed" => true
                    )));

                    $mail->send();
                    $message = "Email khôi phục đã được gửi. Vui lòng kiểm tra hộp thư của bạn.";
                } catch (Exception $e) {
                    $error = "Lỗi gửi mail: " . $mail->ErrorInfo;
                }
            } else {
                $error = "Lỗi hệ thống khi cập nhật token: " . $conn->error;
            }
        } else {
            $error = "Email này không tồn tại trong hệ thống.";
        }
    } else {
        $error = "Lỗi hệ thống: Không thể thực hiện truy vấn kiểm tra email. " . $conn->error;
    }
}
?>

<main class="page-content active flex-1">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 flex justify-center items-center">
        <div class="bg-white border border-gray-200 rounded-3xl p-10 shadow-xl w-full max-w-md">
            <h2 class="text-3xl font-black uppercase tracking-tight mb-2 text-center italic">Quên mật khẩu</h2>
            <p class="text-xs text-gray-500 text-center mb-8 uppercase tracking-widest">
                Nhập email để nhận liên kết đặt lại mật khẩu
            </p>

            <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 p-3 mb-4 rounded-xl">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <?php if ($message): ?>
            <div class="bg-green-50 border border-green-200 text-green-600 p-3 mb-4 rounded-xl">
                <?= htmlspecialchars($message) ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label class="text-xs font-black uppercase tracking-widest text-gray-500">Email của bạn</label>
                    <input type="email" name="email" required placeholder="example@gmail.com"
                        class="w-full mt-2 px-4 py-3 border rounded-xl focus:ring-2 focus:ring-red-600 outline-none">
                </div>

                <button type="submit"
                    class="w-full bg-red-600 text-white py-3 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-red-700 transition shadow-lg shadow-red-200">
                    Gửi yêu cầu
                </button>

                <p class="text-xs text-gray-500 text-center mt-6">
                    <a href="index.php?page=login" class="text-gray-900 font-bold hover:underline italic">
                        <i class="fas fa-arrow-left mr-1"></i> Quay lại đăng nhập
                    </a>
                </p>
            </form>
        </div>
    </div>
</main>