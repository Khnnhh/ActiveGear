<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ActiveGear - Cửa hàng thể thao cao cấp</title>
    <!-- Tailwind CSS để tạo giao diện nhanh và linh hoạt -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
    tailwind.config = {
    theme: {
    extend: {
    fontFamily: {
    sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
    },
    }
    }
    }
    </script>
    <!-- Font Awesome cho các icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap"
    rel="stylesheet">
    <!-- SweetAlert2 cho các thông báo popup đẹp mắt -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- CSS tùy chỉnh -->
    <link rel="stylesheet" href="./assets/css/style.css">
</head>

<body class="text-gray-800 flex flex-col min-h-screen">

    <!-- Nhúng Header của website -->
    <?php include './includes/header.php'; ?>

    <?php
    // Lấy tên trang cần hiển thị từ tham số URL 'page'
    $page = $_GET['page'] ?? 'home';

    // Điều hướng nội dung trang dựa trên biến $page
    switch ($page) {
    case 'home':
    include './pages/home.php';
    break;
    case 'new_products':
    include './pages/new_products.php';
    break;
    case 'sale':
    include './pages/sale.php';
    break;
    case 'stores':
    include './pages/stores.php';
    break;
    case 'contact':
    include './pages/contact.php';
    break;
    case 'login':
    include './pages/login.php';
    break;
    case 'register':
    include './pages/register.php';
    break;
    case 'product_detail':
    include './pages/product_detail.php';
    break;
    case 'cart':
    include './pages/cart.php';
    break;
    case 'checkout':
    include "./pages/checkout.php";
    break;
    case 'account_info':
    include './pages/account_info.php';
    break;
    case 'orders':
    include './pages/orders.php';
    break;
    case 'order_detail':
    include './pages/order_detail.php';
    break;
    case 'account_password':
    include './pages/account_password.php';
    break;
    case 'forgot_password':
    include './pages/forgot_password.php';
    break;
    case 'reset_password':
    include './pages/reset_password.php';
    break;
    case 'order_success':
    include './pages/order_success.php';
    break;
    case 'logout':
    include "./handlers/logout.php";
    break;
    default:
    include './pages/home.php';
    }
    ?>

    <!-- Nhúng Footer của website -->
    <?php include './includes/footer.php'; ?>

</body>

</html>
