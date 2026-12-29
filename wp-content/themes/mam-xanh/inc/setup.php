<?php
if (!defined('ABSPATH')) { exit; }
add_action('after_setup_theme', function () {
    load_theme_textdomain('mam-xanh', get_template_directory() . '/languages');
    add_theme_support('title-tag'); add_theme_support('post-thumbnails'); add_theme_support('automatic-feed-links');
    add_theme_support('custom-logo', ['height' => 80, 'width' => 240, 'flex-height' => true, 'flex-width' => true]);
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']); add_theme_support('responsive-embeds'); add_theme_support('editor-styles'); add_editor_style('assets/css/main.css');
    register_nav_menus(['primary' => __('Menu chính', 'mam-xanh'), 'footer' => __('Menu chân trang', 'mam-xanh')]);
    add_image_size('mx-product', 600, 600, false); add_image_size('mx-banner', 1600, 850, false);
});
add_action('admin_notices', function () { if (!post_type_exists('seed_product') && current_user_can('activate_plugins')) { echo '<div class="notice notice-warning"><p>' . esc_html__('Hãy bật plugin Mầm Xanh Catalogue để sử dụng danh mục hạt giống và thiết lập website.', 'mam-xanh') . '</p></div>'; } });
