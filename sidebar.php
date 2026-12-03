<?php
// Lấy dữ liệu lọc hiện tại
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$brand = $_GET['brand'] ?? '';

// Lấy danh sách danh mục & thương hiệu
$catResult = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
$brandResult = $conn->query("SELECT id, name FROM brands ORDER BY name ASC");
?>
<style>
/* Ẩn thanh cuộn nhưng vẫn cho phép cuộn */
.no-scrollbar::-webkit-scrollbar {
    display: none;
}

.no-scrollbar {
    -ms-overflow-style: none;
    /* IE và Edge */
    scrollbar-width: none;
    /* Firefox */
}
</style>

<aside class="lg:col-span-3">
    <div class="sticky top-28 h-[calc(100vh-140px)] overflow-y-auto pr-4 space-y-8 p-1 no-scrollbar">
        <form method="GET" action="">
            <input type="hidden" name="page" value="<?= htmlspecialchars($_GET['page'] ?? 'home') ?>">

            <!--Tìm kiếm -->
            <div>
                <label class="block text-xs font-extrabold text-gray-400 tracking-widest mb-2">TÌM KIẾM</label>
                <div class="relative">
                    <input type="text" name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                        placeholder="Tên sản phẩm..."
                        class="w-full pl-10 pr-4 py-3 border rounded-xl focus:ring-2 focus:ring-red-600 focus:border-red-600 outline-none bg-white transition-all relative z-20">
                    <i class="fa-solid fa-search absolute left-4 inset-y-0 flex items-center text-gray-400 z-30"></i>
                </div>
            </div>

            <!-- DANH MỤC -->
            <div>
                <label class="block text-xs font-extrabold text-gray-400 tracking-widest mb-3 mt-4">DANH MỤC</label>
                <div class="space-y-2 max-h-48 overflow-y-auto pr-2 no-scrollbar">
                    <?php
                        $selected_categories = $_GET['category_ids'] ?? [];
                        $cat_query = $conn->query("SELECT id, name FROM categories WHERE status = 1 ORDER BY name ASC");
                        while ($cat = $cat_query->fetch_assoc()):
                            $is_checked = in_array($cat['id'], $selected_categories);
                    ?>
                    <label class="flex items-center group cursor-pointer">
                        <div class="relative flex items-center">
                            <input type="checkbox" name="category_ids[]" value="<?= $cat['id'] ?>"
                                <?= $is_checked ? 'checked' : '' ?>>
                        </div>
                        <span class="ml-3 text-sm text-gray-600 group-hover:text-red-600 transition-colors font-medium">
                            <?= htmlspecialchars($cat['name']) ?>
                        </span>
                    </label>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- THƯƠNG HIỆU -->
            <div>
                <label class="block text-xs font-extrabold text-gray-400 tracking-widest mb-3 mt-4">THƯƠNG HIỆU</label>
                <div class="space-y-2 max-h-48 overflow-y-auto pr-2 no-scrollbar">
                    <?php
                        $selected_brands = $_GET['brand_ids'] ?? [];
                        $brand_query = $conn->query("SELECT id, name FROM brands WHERE status = 1 ORDER BY name ASC");
                        while ($brand = $brand_query->fetch_assoc()):
                            $is_checked = in_array($brand['id'], $selected_brands);
                    ?>
                    <label class="flex items-center group cursor-pointer">
                        <div class="relative flex items-center">
                            <input type="checkbox" name="brand_ids[]" value="<?= $brand['id'] ?>"
                                <?= $is_checked ? 'checked' : '' ?>>
                        </div>
                        <span class="ml-3 text-sm text-gray-600 group-hover:text-red-600 transition-colors font-medium">
                            <?= htmlspecialchars($brand['name']) ?>
                        </span>
                    </label>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- KHOẢNG GIÁ -->
            <div>
                <label class="block text-xs font-extrabold text-gray-400 tracking-widest mb-2 mt-4">KHOẢNG GIÁ
                    (VNĐ)</label>
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="min_price" value="<?= htmlspecialchars($_GET['min_price'] ?? '') ?>"
                        placeholder="Từ..."
                        class="w-full border rounded-xl px-3 py-2 focus:ring-2 focus:ring-red-600 focus:border-red-600 outline-none">
                    <input type="number" name="max_price" value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>"
                        placeholder="Đến..."
                        class="w-full border rounded-xl px-3 py-2 focus:ring-2 focus:ring-red-600 focus:border-red-600 outline-none">
                </div>
            </div>

            <button type="submit"
                class="w-full bg-red-600 text-white font-black tracking-widest text-xs py-3 rounded-xl mt-6 hover:bg-red-700 transition shadow-lg shadow-red-600/20">
                ÁP DỤNG
            </button>

            <a href="?page=new_products"
                class="block w-full text-center text-[10px] font-black uppercase tracking-widest text-gray-400 hover:text-red-600 transition mt-4">
                <i class="fa-solid fa-rotate-left mr-1"></i> Xóa bộ lọc
            </a>
        </form>

    </div>
</aside>