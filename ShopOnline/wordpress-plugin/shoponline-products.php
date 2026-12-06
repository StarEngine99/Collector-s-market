<?php
/**
 * Plugin Name: ShopOnline Products
 * Description: Hiển thị sản phẩm công khai từ cửa hàng Laravel bằng shortcode.
 * Version: 1.0.0
 * Requires PHP: 8.0
 */

if (! defined('ABSPATH')) {
    exit;
}

if (! defined('SHOPONLINE_PRODUCTS_API_URL')) {
    define(
        'SHOPONLINE_PRODUCTS_API_URL',
        'https://web-production-33a7ad39.up.railway.app/api/v1/products'
    );
}

add_shortcode('shoponline_products', 'shoponline_products_shortcode');

function shoponline_products_shortcode($attributes): string
{
    $attributes = shortcode_atts(['limit' => 8], $attributes, 'shoponline_products');
    $limit = min(50, max(1, absint($attributes['limit'])));
    $cache_key = 'shoponline_products_' . $limit;
    $products = get_transient($cache_key);

    if ($products === false) {
        $response = wp_remote_get(
            add_query_arg(['per_page' => $limit, 'sort' => 'newest'], SHOPONLINE_PRODUCTS_API_URL),
            ['timeout' => 8]
        );

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return '<p class="shoponline-products-error">Hiện chưa thể tải danh sách sản phẩm.</p>';
        }

        $payload = json_decode(wp_remote_retrieve_body($response), true);
        if (! is_array($payload) || ! isset($payload['data']) || ! is_array($payload['data'])) {
            return '<p class="shoponline-products-error">Dữ liệu sản phẩm không hợp lệ.</p>';
        }

        $products = $payload['data'];
        set_transient($cache_key, $products, 5 * MINUTE_IN_SECONDS);
    }

    if ($products === []) {
        return '<p>Chưa có sản phẩm đang bán.</p>';
    }

    $html = '<div class="shoponline-products" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px">';

    foreach ($products as $product) {
        if (! is_array($product) || empty($product['name']) || empty($product['product_url'])) {
            continue;
        }

        $html .= '<article class="shoponline-product">';
        if (! empty($product['image_url'])) {
            $html .= sprintf(
                '<a href="%s"><img src="%s" alt="%s" loading="lazy" style="width:100%%;height:auto"></a>',
                esc_url($product['product_url']),
                esc_url($product['image_url']),
                esc_attr($product['image_alt'] ?? $product['name'])
            );
        }

        $html .= sprintf(
            '<h3><a href="%s">%s</a></h3>',
            esc_url($product['product_url']),
            esc_html($product['name'])
        );

        if (isset($product['sale_price'], $product['price']) && ! empty($product['on_sale'])) {
            $html .= sprintf(
                '<p><strong>%s đ</strong> <del>%s đ</del></p>',
                esc_html(number_format_i18n((float) $product['sale_price'], 0)),
                esc_html(number_format_i18n((float) $product['price'], 0))
            );
        } elseif (isset($product['price'])) {
            $html .= sprintf(
                '<p><strong>%s đ</strong></p>',
                esc_html(number_format_i18n((float) $product['price'], 0))
            );
        }

        $html .= '</article>';
    }

    return $html . '</div>';
}
