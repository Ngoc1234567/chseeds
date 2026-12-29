<?php
if (!defined('ABSPATH')) { exit; }
function mxc_register_types() {
    register_post_type('seed_product', [
        'labels' => ['name' => __('Hạt giống', 'mam-xanh-catalog'), 'singular_name' => __('Hạt giống', 'mam-xanh-catalog'), 'add_new_item' => __('Thêm hạt giống', 'mam-xanh-catalog'), 'edit_item' => __('Sửa hạt giống', 'mam-xanh-catalog')],
        'public' => true, 'show_in_rest' => true, 'has_archive' => 'hat-giong', 'rewrite' => ['slug' => 'hat-giong'], 'menu_icon' => 'dashicons-carrot',
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions'],
    ]);
    register_taxonomy('seed_category', 'seed_product', [
        'labels' => ['name' => __('Nhóm hạt giống', 'mam-xanh-catalog'), 'singular_name' => __('Nhóm hạt giống', 'mam-xanh-catalog')],
        'public' => true, 'hierarchical' => true, 'show_in_rest' => true, 'show_admin_column' => true, 'rewrite' => ['slug' => 'danh-muc'],
    ]);
    register_post_type('seed_slide', [
        'labels' => ['name' => __('Banner trang chủ', 'mam-xanh-catalog'), 'singular_name' => __('Banner', 'mam-xanh-catalog')],
        'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'show_in_menu' => 'edit.php?post_type=seed_product',
        'supports' => ['title', 'editor', 'thumbnail', 'page-attributes', 'revisions'],
    ]);
    foreach (mxc_product_fields() as $key => $label) {
        register_post_meta('seed_product', $key, ['type' => 'string', 'single' => true, 'default' => in_array($key, ['product_price', 'minimum_order', 'supply_capacity'], true) ? __('Liên hệ', 'mam-xanh-catalog') : '', 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_text_field', 'auth_callback' => function ($allowed, $meta_key, $post_id) { return current_user_can('edit_post', $post_id); }]);
    }
    register_post_meta('seed_product', 'is_featured', ['type' => 'boolean', 'single' => true, 'default' => false, 'show_in_rest' => true, 'sanitize_callback' => 'rest_sanitize_boolean', 'auth_callback' => function ($a, $k, $id) { return current_user_can('edit_post', $id); }]);
    register_post_meta('seed_product', 'gallery_ids', ['type' => 'array', 'single' => true, 'default' => [], 'show_in_rest' => ['schema' => ['type' => 'array', 'items' => ['type' => 'integer']]], 'sanitize_callback' => 'mxc_attachment_ids', 'auth_callback' => function ($a, $k, $id) { return current_user_can('edit_post', $id); }]);
    foreach (['image_id', 'display_order'] as $key) {
        register_term_meta('seed_category', $key, ['type' => 'integer', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => $key === 'image_id' ? function ($value) { return wp_attachment_is_image(absint($value)) ? absint($value) : 0; } : 'absint', 'auth_callback' => function () { return current_user_can('manage_categories'); }]);
    }
}
add_action('init', 'mxc_register_types');
add_filter('pll_get_post_types', function ($types) { $types['seed_product'] = 'seed_product'; $types['seed_slide'] = 'seed_slide'; return $types; });
add_filter('pll_get_taxonomies', function ($taxonomies) { $taxonomies['seed_category'] = 'seed_category'; return $taxonomies; });
add_action('pre_get_posts', function ($query) {
    if (is_admin() || !$query->is_main_query()) { return; }
    if ($query->is_post_type_archive('seed_product') || $query->is_tax('seed_category') || ($query->is_search() && $query->get('post_type') === 'seed_product')) {
        $query->set('post_status', 'publish');
        $query->set('posts_per_page', max(1, min(48, (int) mxc_setting('per_page', 12))));
        $sort = isset($_GET['seed_sort']) ? sanitize_key(wp_unslash($_GET['seed_sort'])) : '';
        if ($sort === 'name') { $query->set('orderby', 'title'); $query->set('order', 'ASC'); }
        else { $query->set('orderby', ['date' => 'DESC', 'ID' => 'DESC']); }
    }
});
