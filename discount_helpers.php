<?php
/**
 * Helper functions cho hệ thống giảm giá sản phẩm
 */

/**
 * Lấy thông tin giảm giá tốt nhất đang áp dụng
 * 
 * Thứ tự ưu tiên: Sản phẩm > Danh mục > Thương hiệu
 * Nếu có nhiều giảm giá hợp lệ từ các nguồn này, nguồn có độ ưu tiên cao nhất sẽ được chọn.
 * 
 * @param array $product - Mảng thông tin sản phẩm (cần join với categories và brands để lấy thông tin giảm giá của chúng)
 * @return array|null - Mảng thông tin giảm giá ('percent', 'label', 'source') hoặc null nếu không có
 */
function get_active_discount($product)
{
    $now = time();

    // 1. Check Product Discount (Highest Priority)
    $p_percent = $product['discount_percent'] ?? 0;
    if ($p_percent > 0) {
        $start = empty($product['discount_start_date']) || strtotime($product['discount_start_date']) <= $now;
        $end = empty($product['discount_end_date']) || strtotime($product['discount_end_date']) >= $now;

        if ($start && $end) {
            return [
                'percent' => $p_percent,
                'label'   => $product['discount_label'] ?? '',
                'source'  => 'product'
            ];
        }
    }

    // 2. Check Category Discount
    $c_percent = $product['cat_discount_percent'] ?? 0;
    $c_valid = false;
    if ($c_percent > 0) {
        $c_start = empty($product['cat_discount_start_date']) || strtotime($product['cat_discount_start_date']) <= $now;
        $c_end = empty($product['cat_discount_end_date']) || strtotime($product['cat_discount_end_date']) >= $now;
        if ($c_start && $c_end) {
            $c_valid = true;
        }
    }

    // 3. Check Brand Discount
    $b_percent = $product['brand_discount_percent'] ?? 0;
    $b_valid = false;
    if ($b_percent > 0) {
        $b_start = empty($product['brand_discount_start_date']) || strtotime($product['brand_discount_start_date']) <= $now;
        $b_end = empty($product['brand_discount_end_date']) || strtotime($product['brand_discount_end_date']) >= $now;
        if ($b_start && $b_end) {
            $b_valid = true;
        }
    }

    // So sánh Category và Brand, lấy cái cao hơn
    if ($c_valid && $b_valid) {
        if ($c_percent >= $b_percent) {
            return [
                'percent' => $c_percent,
                'label'   => $product['cat_discount_label'] ?? '',
                'source'  => 'category'
            ];
        } else {
            return [
                'percent' => $b_percent,
                'label'   => $product['brand_discount_label'] ?? '',
                'source'  => 'brand'
            ];
        }
    } elseif ($c_valid) {
        return [
            'percent' => $c_percent,
            'label'   => $product['cat_discount_label'] ?? '',
            'source'  => 'category'
        ];
    } elseif ($b_valid) {
        return [
            'percent' => $b_percent,
            'label'   => $product['brand_discount_label'] ?? '',
            'source'  => 'brand'
        ];
    }

    return null;
}


/**
 * Tính giá sau khi giảm
 * 
 * @param array $product - Mảng thông tin sản phẩm từ database
 * @return float - Giá sau khi giảm
 */
function get_discounted_price($product)
{
    $discount = get_active_discount($product);
    if (!$discount) {
        return $product['price'];
    }

    return $product['price'] * (1 - $discount['percent'] / 100);
}


/**
 * Hiển thị giá sản phẩm (HTML)
 * 
 * @param array $product - Mảng thông tin sản phẩm từ database
 * @param string $class - CSS class cho container
 * @return string - HTML code
 */
function display_product_price($product, $class = '')
{
    $discount = get_active_discount($product);
    $original_price = $product['price'];

    $html = '<div class="' . htmlspecialchars($class) . '">';

    if ($discount) {
        $discounted_price = $original_price * (1 - $discount['percent'] / 100);

        // Có giảm giá
        $html .= '<div class="flex items-baseline gap-2">';
        $html .= '<p class="text-gray-400 text-xs line-through">' . number_format($original_price, 0, ',', '.') . '₫</p>';
        $html .= '<p class="text-gray-900 font-black text-base italic">' . number_format($discounted_price, 0, ',', '.') . '₫</p>';
        $html .= '</div>';
    } else {
        // Không giảm giá
        $html .= '<p class="text-gray-900 font-black text-base italic">' . number_format($original_price, 0, ',', '.') . '₫</p>';
    }

    $html .= '</div>';
    return $html;
}

/**
 * Hiển thị badge giảm giá
 * 
 * @param array $product - Mảng thông tin sản phẩm từ database
 * @param string $class - CSS class cho badge
 * @return string - HTML code hoặc empty string nếu không có giảm giá
 */
function display_sale_badge($product, $class = '')
{
    $discount = get_active_discount($product);
    if (!$discount) {
        return '';
    }

    $html = '<div class="' . htmlspecialchars($class) . ' bg-red-600 text-white text-xs font-black uppercase px-2 py-1 rounded-lg">';
    $html .= '-' . number_format($discount['percent'], 0) . '%';
    $html .= '</div>';

    return $html;
}
?>