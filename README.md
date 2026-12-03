# ActiveGear – Website bán đồ thể thao

Đồ án tốt nghiệp: **Xây dựng website bán đồ thể thao**
Sinh viên: Dương Bảo Khánh – MSSV 2121050601 – Lớp MMT B K66 – Trường Đại học Mỏ - Địa chất
Giảng viên hướng dẫn: Đỗ Như Hải

Công nghệ: PHP thuần (không framework), MySQL/MariaDB (mysqli), JavaScript, Tailwind CSS, Chart.js, PHPMailer, VietQR.

## 1. Chức năng chính

**Khách hàng:** đăng ký, đăng nhập, quên mật khẩu (gửi email), xem và lọc sản phẩm (danh mục, thương hiệu, giá, từ khóa), xem chi tiết (size, màu, ảnh, đánh giá), giỏ hàng, mã giảm giá, thanh toán (COD hoặc chuyển khoản VietQR), xem và hủy đơn, đánh giá sản phẩm.

**Quản trị (admin):** thống kê doanh thu (biểu đồ), quản lý sản phẩm (size, màu, tồn kho, nhiều ảnh), danh mục, thương hiệu, banner, mã giảm giá, giảm giá theo sản phẩm, đơn hàng (đổi trạng thái), người dùng.

## 2. Yêu cầu cài đặt

- XAMPP (Apache + MySQL/MariaDB) với PHP 8.x
- Trình duyệt web. Không cần chạy `npm install` (file CSS đã build sẵn trong `assets/css/style.css`).

## 3. Hướng dẫn chạy

1. Tải project về, **đặt tên thư mục là `shopthethao`** và chép vào `C:\xampp\htdocs\`
   (đường dẫn cuối: `C:\xampp\htdocs\shopthethao\index.php`).
2. Mở **XAMPP Control Panel**, bấm **Start** cho **Apache** và **MySQL**.
3. Mở `http://localhost/phpmyadmin` -> tab **Import** -> chọn file `database/shopthethao1.sql` -> **Import**.
   (File tự tạo database `shopthethao1` và dữ liệu mẫu.)
4. Kiểm tra `config/db.php`: mặc định user `root`, mật khẩu rỗng, database `shopthethao1`. Đổi nếu máy bạn khác.
5. Mở trình duyệt: **http://localhost/shopthethao/**
6. Trang quản trị: **http://localhost/shopthethao/admin/login.php**

### Tài khoản mẫu

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Admin | admin@shopthethao.com | admin123 |
| Khách hàng | user@shopthethao.com | user123 |

### Cấu hình email quên mật khẩu (không bắt buộc)

Chức năng quên mật khẩu gửi mail qua Gmail. Để dùng:
1. Sao chép `config/mail.sample.php` thành `config/mail.php`.
2. Điền email Gmail và **Mật khẩu ứng dụng** (App Password, 16 ký tự) vào file đó.
Nếu không cấu hình, mọi chức năng khác vẫn chạy bình thường.

### Cấu hình thanh toán chuyển khoản (tùy chọn)

Sửa ngân hàng, số tài khoản và tên chủ tài khoản ở đầu file `pages/order_success.php`. Mã QR được tạo qua dịch vụ img.vietqr.io (cần Internet).

## 4. Cấu trúc thư mục

```
ActiveGear/
├── index.php            Router: đọc ?page=... rồi include trang trong pages/
├── config/
│   ├── db.php           Kết nối MySQL (biến $conn)
│   └── mail.sample.php  Mẫu cấu hình Gmail
├── pages/               Giao diện + truy vấn đọc (home, product_detail, cart, checkout, orders, login...)
├── handlers/            Xử lý ghi dữ liệu / AJAX (cart_handler, update_cart, process_checkout, cancel_order...)
├── includes/            Header, footer, xử lý đánh giá dùng chung
├── src/helpers/         discount_helpers.php: tính giá giảm (sản phẩm > danh mục/thương hiệu)
├── admin/               Khu quản trị (login, thống kê, CRUD, đơn hàng)
│   └── includes/        Header admin: kiểm tra role = admin
├── assets/css/          CSS Tailwind đã build
├── upload/              Ảnh sản phẩm, banner
├── vendor/PHPMailer/    Thư viện gửi email
└── database/shopthethao1.sql   Cấu trúc 13 bảng + dữ liệu mẫu
```

## 5. Luồng hoạt động chính

- **Mở trang:** trình duyệt gọi `index.php?page=cart` -> router include `pages/cart.php`.
- **Ghi dữ liệu:** form hoặc `fetch` gọi file trong `handlers/`, xử lý xong chuyển hướng hoặc trả JSON.
- **Tồn kho:** trừ khi thêm vào giỏ; cộng lại khi xóa khỏi giỏ hoặc hủy đơn.
- **Đặt hàng:** `handlers/process_checkout.php` tính lại giá ở server, kiểm tra mã giảm giá, tạo đơn `ORD-ddmmyyyy-0001`.
- **Trạng thái đơn:** pending -> confirmed -> shipping -> completed (có thể cancelled trước khi hoàn thành).

## 6. Cơ sở dữ liệu (13 bảng)

users, categories, brands, products, product_sizes, product_images, orders, order_items, cart_items, discounts, discount_usages, banners, reviews.
Sơ đồ quan hệ nằm trong báo cáo đồ án.

## 7. Hạn chế đã biết và hướng phát triển

- Mật khẩu đang lưu dạng văn bản thô -> cần `password_hash()` / `password_verify()`.
- Một số truy vấn chưa dùng prepared statement; chưa có CSRF token.
- Tạo đơn chưa bọc trong transaction.
- Thêm vào giỏ một sản phẩm đã có trong giỏ có thể làm tồn kho bị trừ vượt mức trong trường hợp số lượng yêu cầu lớn hơn tồn kho.
- Chuyển khoản VietQR chưa tự động xác nhận thanh toán (admin xác nhận thủ công).
