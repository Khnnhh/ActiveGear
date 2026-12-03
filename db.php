<?php
// Cấu hình thông số kết nối cơ sở dữ liệu
$servername = "localhost";
$username = "root"; // Tên đăng nhập database (mặc định XAMPP là root)
$password = ""; // Mật khẩu database (mặc định XAMPP là trống)
$database = "shopthethao1"; // Tên cơ sở dữ liệu

// Khởi tạo đối tượng kết nối MySQLi
$conn = new mysqli($servername, $username, $password, $database);

// Kiểm tra xem kết nối có thành công hay không
if ($conn->connect_error) {
    die("Kết nối database thất bại: " . $conn->connect_error);
}

// Đặt charset hiển thị là utf8mb4 để hỗ trợ đầy đủ tiếng Việt có dấu
$conn->set_charset("utf8mb4");

// Đặt múi giờ mặc định cho toàn bộ hệ thống là Việt Nam
date_default_timezone_set('Asia/Ho_Chi_Minh');
?>
