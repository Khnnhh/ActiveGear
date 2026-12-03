<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "./config/db.php";

// Lấy danh sách danh mục và thương
$menu_categories_res = $conn->query("SELECT * FROM categories WHERE status = 1 ORDER BY name ASC");
$all_cats = [];
while ($c = $menu_categories_res->fetch_assoc()) {
    $all_cats[] = $c;
}

$menu_brands_res = $conn->query("SELECT * FROM brands WHERE status = 1 ORDER BY name ASC");
$all_brands = [];
while ($b = $menu_brands_res->fetch_assoc()) {
    $all_brands[] = $b;
}

// Hàm hỗ trợ lọc danh mục theo từ khóa
function filterCats($cats, $keyword) {
    return array_filter($cats, function ($c) use ($keyword) {
        return mb_stripos($c['name'], $keyword) !== false;
    });
}

// Đồng bộ số lượng sản phẩm trong giỏ hàng
if (isset($_SESSION['user'])) {
    $user_id = $_SESSION['user']['id'];
    $result = $conn->query("SELECT SUM(quantity) AS total FROM cart_items WHERE user_id = $user_id");
    $cartData = $result ? $result->fetch_assoc() : ['total' => 0];
    $_SESSION['cart_count'] = (int)($cartData['total'] ?? 0);
}
?>

<header class="bg-white text-gray-900 border-b sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between h-20">

            <!-- Logo -->
            <div class="flex items-center gap-12">
                <a href="index.php" class="flex items-center gap-2">
                    <div class="w-10 h-10 bg-red-600 rounded-xl flex items-center justify-center -rotate-6">
                        <i class="fa-solid fa-bolt-lightning text-white text-xl"></i>
                    </div>
                    <div class="flex flex-col leading-none">
                        <span class="text-2xl font-[900] italic tracking-tighter uppercase text-red-600">
                            ACTIVE<span class="text-black">GEAR</span>
                        </span>
                        <span class="text-[10px] font-bold tracking-[0.3em] text-gray-400 uppercase">Performance
                            Pro</span>
                    </div>
                </a>

                <!-- Nav Menu -->
                <nav class="hidden xl:flex items-center">
                    <a href="index.php?page=new_products"
                        class="px-5 py-8 text-[13px] font-black uppercase tracking-widest text-gray-700 hover:text-red-600 transition-colors relative group">
                        Hàng Mới
                        <span
                            class="absolute bottom-6 left-5 right-5 h-0.5 bg-red-600 scale-x-0 group-hover:scale-x-100 transition-transform origin-left"></span>
                    </a>

                    <!-- Sản phẩm / Dropdown -->
                    <div class="group/mega py-8 px-5 cursor-pointer">
                        <div
                            class="flex items-center gap-1.5 text-[13px] font-black uppercase tracking-widest group-hover/mega:text-red-600 transition-colors">
                            Sản phẩm <i
                                class="fa-solid fa-chevron-down text-[10px] mt-0.5 group-hover/mega:rotate-180 transition-transform"></i>
                        </div>

                        <!-- MENU -->
                        <div
                            class="absolute top-full left-0 w-full bg-white text-black opacity-0 invisible group-hover/mega:opacity-100 group-hover/mega:visible transition-all duration-300 translate-y-2 group-hover/mega:translate-y-0 shadow-[0_20px_50px_rgba(0,0,0,0.1)] border-t border-gray-100 pb-12 pt-10">
                            <div class="max-w-7xl mx-auto px-8 grid grid-cols-4 gap-12">

                                <!-- Column 1: Giày -->
                                <div>
                                    <h3
                                        class="font-black uppercase tracking-widest mb-6 border-b-2 border-red-600 pb-2 flex items-center justify-between">
                                        Giày Thể Thao
                                        <i class="fa-solid fa-shoe-prints text-gray-100"></i>
                                    </h3>
                                    <ul class="space-y-3">
                                        <?php
                                        $giay_cats = filterCats($all_cats, 'Giày');
                                        foreach ($giay_cats as $cat): ?>
                                        <li>
                                            <a href="?page=new_products&category_id=<?= $cat['id'] ?>"
                                                class="text-[13px] font-medium text-gray-600 hover:text-red-600 hover:pl-2 transition-all block">
                                                <?= htmlspecialchars($cat['name']) ?>
                                            </a>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>

                                <!-- Column 2: Áo -->
                                <div>
                                    <h3
                                        class="font-black uppercase tracking-widest mb-6 border-b-2 border-red-600 pb-2 flex items-center justify-between">
                                        Áo Thể Thao
                                        <i class="fa-solid fa-shirt text-gray-100"></i>
                                    </h3>
                                    <ul class="space-y-3">
                                        <?php
                                        $ao_cats = filterCats($all_cats, 'Áo');
                                        foreach ($ao_cats as $cat): ?>
                                        <li>
                                            <a href="?page=new_products&category_id=<?= $cat['id'] ?>"
                                                class="text-[13px] font-medium text-gray-600 hover:text-red-600 hover:pl-2 transition-all block">
                                                <?= htmlspecialchars($cat['name']) ?>
                                            </a>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>

                                <!-- Column 3: Quần & Khác -->
                                <div>
                                    <h3
                                        class="font-black uppercase tracking-widest mb-6 border-b-2 border-red-600 pb-2 flex items-center justify-between">
                                        Quần & Phụ Kiện
                                        <i class="fa-solid fa-dumbbell text-gray-100"></i>
                                    </h3>
                                    <ul class="space-y-3">
                                        <?php
                                        $quan_cats = array_filter($all_cats, function ($c) {
                                            return mb_stripos($c['name'], 'Quần') !== false ||
                                                mb_stripos($c['name'], 'Phụ kiện') !== false ||
                                                mb_stripos($c['name'], 'Pickleball') !== false;
                                        });
                                        foreach ($quan_cats as $cat): ?>
                                        <li>
                                            <a href="?page=new_products&category_id=<?= $cat['id'] ?>"
                                                class="text-[13px] font-medium text-gray-600 hover:text-red-600 hover:pl-2 transition-all block">
                                                <?= htmlspecialchars($cat['name']) ?>
                                            </a>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Thương Hiệu -->
                    <div class="group/brand py-8 px-5 cursor-pointer">
                        <div
                            class="flex items-center gap-1.5 text-[13px] font-black uppercase tracking-widest group-hover/brand:text-red-600 transition-colors">
                            Thương Hiệu
                            <i
                                class="fa-solid fa-chevron-down text-[10px] mt-0.5 group-hover/brand:rotate-180 transition-transform"></i>
                        </div>
                        <div
                            class="absolute top-full left-1/2 -translate-x-1/2 w-[600px] bg-white text-black opacity-0 invisible group-hover/brand:opacity-100 group-hover/brand:visible transition-all duration-300 translate-y-2 group-hover/brand:translate-y-0 shadow-[0_20px_50px_rgba(0,0,0,0.1)] border-t border-gray-100 p-8 rounded-b-3xl">
                            <h3 class="font-black uppercase tracking-widest mb-6 border-b-2 border-red-600 pb-2">Hàng
                                Chính Hãng</h3>
                            <div class="grid grid-cols-3 gap-y-4 gap-x-8">
                                <?php foreach ($all_brands as $brand): ?>
                                <a href="?page=new_products&brand_id=<?= $brand['id'] ?>"
                                    class="text-[14px] font-bold text-gray-600 hover:text-red-600 transition-colors block">
                                    <?= htmlspecialchars($brand['name']) ?>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <a href="index.php?page=sale"
                        class="px-5 py-8 text-[13px] font-black uppercase tracking-widest text-red-600 hover:text-red-500 transition-colors">Ưu
                        Đãi</a>
                </nav>
            </div>

            <!-- SEARCH & ACTIONS -->
            <div class="flex items-center gap-8">
                <!-- Search -->
                <div class="hidden md:flex relative group">
                    <form action="index.php" method="GET">
                        <input type="hidden" name="page" value="new_products">
                        <input type="text" name="search" placeholder="Tìm kiếm..."
                            class="bg-gray-50 border border-gray-100 rounded-xl pl-10 pr-4 py-2 text-[13px] font-bold w-40 focus:w-60 focus:bg-white focus:border-red-600 transition-all outline-none placeholder:text-gray-400">
                        <i
                            class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 group-hover:text-red-600 transition-colors"></i>
                    </form>
                </div>

                <div class="flex items-center gap-4">
                    <!-- Giỏ hàng -->
                    <a href="?page=cart"
                        class="relative group/cart w-10 h-10 flex items-center justify-center rounded-xl hover:bg-gray-50 transition-colors">
                        <i
                            class="fa-solid fa-cart-shopping text-base text-gray-700 group-hover:text-red-600 group-hover:scale-110 transition-transform"></i>
                        <span id="cart-count-nav"
                            class="absolute -top-1 -right-1 bg-red-600 text-white text-[11px] font-black w-5 h-5 flex items-center justify-center rounded-full shadow-lg <?= empty($_SESSION['cart_count']) ? 'hidden' : '' ?>">
                            <?= $_SESSION['cart_count'] ?? 0 ?>
                        </span>
                    </a>

                    <!-- Tài khoản -->
                    <div class="relative group/user pr-2">
                        <button class="flex items-center gap-3">
                            <div
                                class="w-10 h-10 border-2 border-gray-100 rounded-full flex items-center justify-center group-hover/user:border-red-600 transition-colors p-0.5">
                                <div
                                    class="w-full h-full bg-gray-50 rounded-full flex items-center justify-center overflow-hidden">
                                    <i class="fa-solid fa-user text-gray-400"></i>
                                </div>
                            </div>
                        </button>

                        <!-- Dropdown -->
                        <div
                            class="absolute right-0 top-[calc(100%+10px)] w-64 bg-white text-black opacity-0 invisible group-hover/user:opacity-100 group-hover/user:visible transition-all duration-300 translate-y-2 group-hover/user:translate-y-0 shadow-[0_20px_50px_rgba(0,0,0,0.2)] rounded-2xl overflow-hidden p-2 origin-top-right">
                            <?php if (isset($_SESSION['user'])): ?>
                            <div class="px-3 py-4 bg-gray-50 rounded-xl mb-2">
                                <p class="text-[13px] font-black truncate text-gray-800">
                                    <?= htmlspecialchars($_SESSION['user']['email']) ?></p>
                            </div>
                            <a href="?page=account_info"
                                class="flex items-center gap-3 px-4 py-3 text-[13px] font-black uppercase tracking-widest hover:bg-gray-50 rounded-xl transition-colors group/item text-gray-700">
                                <i class="fa-solid fa-id-card w-5 text-gray-400 group-hover/item:text-red-600"></i> Cá
                                nhân
                            </a>
                            <a href="?page=orders"
                                class="flex items-center gap-3 px-4 py-3 text-[13px] font-black uppercase tracking-widest hover:bg-gray-50 rounded-xl transition-colors group/item text-gray-700">
                                <i class="fa-solid fa-box w-5 text-gray-400 group-hover/item:text-red-600"></i> Đơn hàng
                            </a>
                            <a href="?page=account_password"
                                class="flex items-center gap-3 px-4 py-3 text-[13px] font-black uppercase tracking-widest hover:bg-gray-50 rounded-xl transition-colors group/item text-gray-700">
                                <i class="fa-solid fa-lock w-5 text-gray-400 group-hover/item:text-red-600"></i> Đổi mật
                                khẩu
                            </a>
                            <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                            <a href="admin/"
                                class="flex items-center gap-3 px-4 py-3 text-[13px] font-black uppercase tracking-widest text-blue-600 hover:bg-blue-50 rounded-xl transition-colors group/item">
                                <i class="fa-solid fa-shield-halved w-5"></i> Quản trị
                            </a>
                            <?php endif; ?>
                            <hr class="my-2 border-gray-100">
                            <a href="./handlers/logout.php"
                                class="flex items-center gap-3 px-4 py-3 text-[13px] font-black uppercase tracking-widest text-red-600 hover:bg-red-50 rounded-xl transition-colors">
                                <i class="fa-solid fa-power-off w-5"></i> Thoát
                            </a>
                            <?php else: ?>
                            <a href="?page=login"
                                class="flex items-center justify-center py-4 bg-red-600 text-white text-[13px] font-black uppercase tracking-widest rounded-xl hover:bg-black transition-all mb-1">Đăng
                                nhập</a>
                            <a href="?page=register"
                                class="flex items-center justify-center py-4 text-gray-500 text-[13px] font-black uppercase tracking-widest hover:text-red-600 transition-all">Đăng
                                ký</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</header>