<?php
if (!defined('ABSPATH')) { exit; }
function mxc_setting($key, $default = '') {
    $options = get_option('mxc_settings', []);
    $value = $options[$key] ?? $default;
    if (is_string($value) && function_exists('pll__')) { return pll__($value); }
    return $value;
}
function mxc_settings_fields() {
    return [
        'brand' => [__('Tên thương hiệu', 'mam-xanh-catalog'), 'text'], 'tagline' => [__('Khẩu hiệu', 'mam-xanh-catalog'), 'text'],
        'hotline' => [__('Hotline', 'mam-xanh-catalog'), 'tel'], 'zalo' => [__('Zalo URL (https://zalo.me/...)', 'mam-xanh-catalog'), 'url'], 'email' => [__('Email', 'mam-xanh-catalog'), 'email'], 'contact_name' => [__('Người liên hệ', 'mam-xanh-catalog'), 'text'],
        'address' => [__('Địa chỉ', 'mam-xanh-catalog'), 'text'], 'hours' => [__('Giờ làm việc', 'mam-xanh-catalog'), 'text'], 'footer_intro' => [__('Giới thiệu footer', 'mam-xanh-catalog'), 'textarea'],
        'legal' => [__('Thông tin pháp lý đã xác thực', 'mam-xanh-catalog'), 'textarea'], 'copyright' => [__('Bản quyền', 'mam-xanh-catalog'), 'text'],
        'maps_link' => [__('Link mở Google Maps', 'mam-xanh-catalog'), 'url'], 'maps_embed' => [__('URL Google Maps embed (không nhập HTML)', 'mam-xanh-catalog'), 'url'],
        'about_title' => [__('Tiêu đề giới thiệu ngắn', 'mam-xanh-catalog'), 'text'], 'about_text' => [__('Giới thiệu ngắn', 'mam-xanh-catalog'), 'textarea'], 'about_image' => [__('Ảnh giới thiệu', 'mam-xanh-catalog'), 'media'],
        'banner_title' => [__('Tiêu đề banner ngang (để trống để ẩn)', 'mam-xanh-catalog'), 'text'], 'banner_text' => [__('Mô tả banner ngang', 'mam-xanh-catalog'), 'textarea'], 'banner_label' => [__('Chữ CTA banner', 'mam-xanh-catalog'), 'text'], 'banner_url' => [__('URL CTA banner', 'mam-xanh-catalog'), 'url'], 'banner_image' => [__('Ảnh banner ngang', 'mam-xanh-catalog'), 'media'],
        'per_page' => [__('Sản phẩm mỗi trang (1–48)', 'mam-xanh-catalog'), 'number'],
        'show_phone' => [__('Hiện nút gọi điện', 'mam-xanh-catalog'), 'checkbox'], 'show_zalo' => [__('Hiện nút Zalo', 'mam-xanh-catalog'), 'checkbox'], 'show_email' => [__('Hiện nút email', 'mam-xanh-catalog'), 'checkbox'],
    ];
}
function mxc_allowed_map_url($url) {
    $url = esc_url_raw($url, ['https']);
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    return in_array($host, ['www.google.com', 'maps.google.com', 'www.google.com.vn'], true) && str_starts_with($path, '/maps/embed') ? $url : '';
}
function mxc_sanitize_settings($input) {
    $input = is_array($input) ? $input : [];
    $out = [];
    foreach (mxc_settings_fields() as $key => $field) {
        $value = $input[$key] ?? '';
        if (!is_scalar($value)) { $value = ''; }
        switch ($field[1]) {
            case 'checkbox': $out[$key] = !empty($value); break;
            case 'media': $out[$key] = wp_attachment_is_image(absint($value)) ? absint($value) : 0; break;
            case 'number': $out[$key] = $value === '' ? 12 : max(1, min(48, absint($value))); break;
            case 'email': $out[$key] = sanitize_email($value); break;
            case 'tel': $out[$key] = preg_replace('/[^0-9+().\s-]/', '', $value); break;
            case 'url': $out[$key] = $key === 'maps_embed' ? mxc_allowed_map_url($value) : esc_url_raw($value, ['http', 'https']); break;
            case 'textarea': $out[$key] = sanitize_textarea_field($value); break;
            default: $out[$key] = sanitize_text_field($value);
        }
    }
    $out['sections'] = [];
    $terms = get_terms(['taxonomy' => 'seed_category', 'hide_empty' => false]);
    foreach (is_wp_error($terms) ? [] : $terms as $term) {
        $row = $input['sections'][$term->term_id] ?? [];
        $out['sections'][$term->term_id] = ['enabled' => !empty($row['enabled']), 'limit' => max(1, min(8, absint($row['limit'] ?? 4))), 'order' => absint($row['order'] ?? 0)];
    }
    for ($i = 0; $i < 4; $i++) {
        $row = $input['benefits'][$i] ?? [];
        $icon = sanitize_key($row['icon'] ?? 'leaf');
        $out['benefits'][$i] = ['title' => sanitize_text_field($row['title'] ?? ''), 'text' => sanitize_textarea_field($row['text'] ?? ''), 'icon' => in_array($icon, ['leaf', 'chat', 'seed', 'truck', 'badge', 'package', 'tag'], true) ? $icon : 'leaf'];
    }
    return $out;
}
add_action('admin_init', function () {
    register_setting('mxc_settings_group', 'mxc_settings', ['type' => 'array', 'sanitize_callback' => 'mxc_sanitize_settings']);
    add_settings_section('mxc_general', __('Nội dung và liên hệ', 'mam-xanh-catalog'), function () { echo '<p>' . esc_html__('Để trống thông tin chưa xác thực. Logo và favicon đặt tại Giao diện → Tùy biến. Demo không phải cam kết thương mại.', 'mam-xanh-catalog') . '</p>'; }, 'mxc-settings');
    foreach (mxc_settings_fields() as $key => $field) {
        if (str_starts_with($key, 'about_') || str_starts_with($key, 'banner_')) { continue; }
        add_settings_field($key, esc_html($field[0]), 'mxc_settings_input', 'mxc-settings', 'mxc_general', ['key' => $key, 'type' => $field[1]]);
    }
});
function mxc_settings_input($args) {
    $options = get_option('mxc_settings', []); $key = $args['key']; $value = $options[$key] ?? ($key === 'per_page' ? 12 : ''); $name = 'mxc_settings[' . $key . ']';
    if ($args['type'] === 'textarea') { echo '<textarea class="large-text" rows="3" name="' . esc_attr($name) . '">' . esc_textarea($value) . '</textarea>'; }
    elseif ($args['type'] === 'checkbox') { echo '<input type="checkbox" name="' . esc_attr($name) . '" value="1" ' . checked($value, true, false) . '>'; }
    elseif ($args['type'] === 'media') { mxc_media_field($name, $value); }
    else { echo '<input class="regular-text" type="' . esc_attr($args['type']) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '"' . ($args['type'] === 'number' ? ' min="1" max="48"' : '') . '>'; }
}
// Keep old bookmarks working; content is now edited on the front page.
add_action('admin_menu', function () { add_submenu_page(null, __('Website hạt giống', 'mam-xanh-catalog'), __('Website hạt giống', 'mam-xanh-catalog'), 'manage_options', 'mxc-settings', 'mxc_settings_page'); });
function mxc_settings_page() {
    if (!current_user_can('manage_options')) { return; }
    $home = mxc_home_page_id();
    if ($home) { echo '<div class="wrap"><p><a href="' . esc_url(get_edit_post_link($home)) . '">' . esc_html__('Chỉnh sửa nội dung tại Trang chủ', 'mam-xanh-catalog') . '</a></p></div>'; return; }
    echo '<div class="wrap"><h1>' . esc_html__('Website hạt giống', 'mam-xanh-catalog') . '</h1><form action="options.php" method="post">';
    settings_fields('mxc_settings_group'); mxc_render_home_settings();
    submit_button(); echo '</form></div>';
}
function mxc_render_home_settings() {
    $options = get_option('mxc_settings', []);
    do_settings_sections('mxc-settings');
    echo '<h2>' . esc_html__('Section trang chủ', 'mam-xanh-catalog') . '</h2><p>' . esc_html__('Bật/tắt, số sản phẩm và thứ tự cho từng nhóm. Nhóm trống tự ẩn.', 'mam-xanh-catalog') . '</p><table class="widefat"><thead><tr><th>Nhóm</th><th>Hiện</th><th>Số sản phẩm</th><th>Thứ tự</th></tr></thead><tbody>';
    $terms = get_terms(['taxonomy' => 'seed_category', 'hide_empty' => false]);
    foreach (is_wp_error($terms) ? [] : $terms as $term) {
        $row = $options['sections'][$term->term_id] ?? ['enabled' => true, 'limit' => $term->slug === 'rau-mam' ? 4 : 8, 'order' => 0]; $prefix = 'mxc_settings[sections][' . $term->term_id . ']';
        echo '<tr><td>' . esc_html($term->name) . '</td><td><input aria-label="Hiện ' . esc_attr($term->name) . '" type="checkbox" name="' . esc_attr($prefix) . '[enabled]" value="1" ' . checked($row['enabled'], true, false) . '></td><td><input aria-label="Số sản phẩm ' . esc_attr($term->name) . '" type="number" min="1" max="8" name="' . esc_attr($prefix) . '[limit]" value="' . absint($row['limit']) . '"></td><td><input aria-label="Thứ tự ' . esc_attr($term->name) . '" type="number" min="0" name="' . esc_attr($prefix) . '[order]" value="' . absint($row['order']) . '"></td></tr>';
    }
    echo '</tbody></table><h2>' . esc_html__('Bốn giá trị dịch vụ', 'mam-xanh-catalog') . '</h2>';
    for ($i = 0; $i < 4; $i++) {
        $row = $options['benefits'][$i] ?? []; $prefix = 'mxc_settings[benefits][' . $i . ']';
        echo '<fieldset style="margin:20px 0"><legend>' . esc_html(sprintf(__('Giá trị %d', 'mam-xanh-catalog'), $i + 1)) . '</legend><label>Tiêu đề <input name="' . esc_attr($prefix) . '[title]" value="' . esc_attr($row['title'] ?? '') . '"></label> <label>Icon <select name="' . esc_attr($prefix) . '[icon]">';
        foreach (['leaf' => 'Lá', 'chat' => 'Tư vấn', 'seed' => 'Hạt giống', 'truck' => 'Giao nhận', 'badge' => 'Chất lượng', 'package' => 'Cung ứng / Thùng hàng', 'tag' => 'Giá thành / Thẻ giá'] as $key => $label) { echo '<option value="' . esc_attr($key) . '" ' . selected($row['icon'] ?? '', $key, false) . '>' . esc_html($label) . '</option>'; }
        echo '</select></label><p><label>Mô tả <textarea class="large-text" name="' . esc_attr($prefix) . '[text]">' . esc_textarea($row['text'] ?? '') . '</textarea></label></p></fieldset>';
    }
}
add_action('init', function () {
    if (!function_exists('pll_register_string')) { return; }
    $options = get_option('mxc_settings', []);
    foreach (mxc_settings_fields() as $key => $field) { if (in_array($field[1], ['text', 'textarea'], true) && !empty($options[$key])) { pll_register_string('mxc_' . $key, $options[$key], 'Mầm Xanh', $field[1] === 'textarea'); } }
    foreach ($options['benefits'] ?? [] as $i => $row) { foreach (['title', 'text'] as $key) { if (!empty($row[$key])) { pll_register_string('mxc_benefit_' . $i . '_' . $key, $row[$key], 'Mầm Xanh'); } } }
});
