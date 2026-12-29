<?php
if (!defined('ABSPATH')) { exit; }
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('mam-xanh', get_template_directory_uri() . '/assets/css/main.css', [], (string) filemtime(get_template_directory() . '/assets/css/main.css'));
    wp_enqueue_script('mam-xanh', get_template_directory_uri() . '/assets/js/main.js', [], (string) filemtime(get_template_directory() . '/assets/js/main.js'), ['in_footer' => true, 'strategy' => 'defer']);
    wp_localize_script('mam-xanh', 'mxLabels', ['pause' => __('Tạm dừng trình chiếu', 'mam-xanh'), 'play' => __('Tiếp tục trình chiếu', 'mam-xanh'), 'submenu' => __('Mở danh mục con', 'mam-xanh')]);
});
