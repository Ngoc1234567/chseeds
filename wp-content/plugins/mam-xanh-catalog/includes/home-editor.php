<?php
if (!defined('ABSPATH')) { exit; }

function mxc_home_page_id() {
    $id = get_option('show_on_front') === 'page' ? (int) get_option('page_on_front') : 0;
    if ($id && function_exists('pll_get_post')) { $id = (int) (pll_get_post($id) ?: $id); }
    return $id;
}
function mxc_is_home_page($id) {
    $home = (int) get_option('page_on_front');
    if (!$home || get_option('show_on_front') !== 'page') { return false; }
    return (int) $id === $home || (function_exists('pll_get_post_translations') && in_array((int) $id, array_map('intval', pll_get_post_translations($home)), true));
}

// Legacy slide posts remain intact. Once the home page is saved, its own rows are authoritative.
function mxc_home_slides($id) {
    if ($id && metadata_exists('post', $id, 'mxc_home_slides')) {
        $rows = get_post_meta($id, 'mxc_home_slides', true);
        return is_array($rows) ? $rows : [];
    }
    $slides = get_posts(['post_type' => 'seed_slide', 'post_status' => 'publish', 'numberposts' => 10, 'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC'], 'suppress_filters' => false]);
    $rows = [];
    foreach ($slides as $slide) {
        $row = ['title' => $slide->post_title, 'text' => $slide->post_content, 'image' => get_post_thumbnail_id($slide->ID), 'enabled' => get_post_meta($slide->ID, 'enabled', true) !== '0'];
        foreach (['eyebrow', 'cta_label', 'cta_url', 'mobile_image'] as $key) { $row[$key] = get_post_meta($slide->ID, $key, true); }
        $rows[] = $row;
    }
    return $rows;
}
function mxc_sanitize_home_slides($input) {
    $rows = [];
    foreach (array_slice(is_array($input) ? $input : [], 0, 10) as $row) {
        if (!is_array($row)) { continue; }
        $clean = ['enabled' => !empty($row['enabled'])];
        foreach (['title', 'eyebrow', 'cta_label', 'cta_url', 'text', 'image', 'mobile_image'] as $key) {
            $value = is_scalar($row[$key] ?? '') ? (string) ($row[$key] ?? '') : '';
            if (in_array($key, ['image', 'mobile_image'], true)) { $clean[$key] = wp_attachment_is_image(absint($value)) ? absint($value) : 0; }
            elseif ($key === 'cta_url') { $clean[$key] = esc_url_raw($value, ['https', 'http']); }
            elseif ($key === 'text') { $clean[$key] = sanitize_textarea_field($value); }
            else { $clean[$key] = sanitize_text_field($value); }
        }
        if ($clean['title'] !== '' || $clean['image'] || $clean['text'] !== '') { $rows[] = $clean; }
    }
    return $rows;
}
add_action('add_meta_boxes_page', function ($post) {
    if (!mxc_is_home_page($post->ID)) { return; }
    add_meta_box('mxc-home-slides', __('Trang chủ · Banner đầu trang', 'mam-xanh-catalog'), 'mxc_home_slides_box', 'page', 'normal', 'high');
    if (current_user_can('manage_options')) {
        add_meta_box('mxc-home-settings', __('Trang chủ · Thương hiệu, liên hệ, chân trang và dịch vụ', 'mam-xanh-catalog'), 'mxc_home_settings_box', 'page', 'normal');
    }
});
function mxc_home_settings_box() {
    wp_nonce_field('mxc_home_settings_save', 'mxc_home_settings_nonce');
    echo '<p>' . esc_html__('Thông tin chung bên dưới dùng cho toàn website. Nhấn Cập nhật trang để lưu tất cả thay đổi. Logo vẫn đổi tại Giao diện → Tùy biến.', 'mam-xanh-catalog') . '</p>';
    mxc_render_home_settings();
}
function mxc_home_slides_box($post) {
    wp_nonce_field('mxc_home_slides_save', 'mxc_home_slides_nonce');
    echo '<p>' . esc_html__('Nhập tối đa 10 banner tại đây. Đổi thứ tự bằng các nút Lên/Xuống; bỏ chọn Hiển thị để ẩn. Nhấn Cập nhật trang để lưu.', 'mam-xanh-catalog') . '</p><div class="mxc-home-slides">';
    $rows = mxc_home_slides($post->ID);
    foreach ($rows as $i => $row) { mxc_home_slide_row($i, $row); }
    echo '</div><template id="mxc-home-slide-template">';
    mxc_home_slide_row('__INDEX__', ['enabled' => true]);
    echo '</template><p><button type="button" class="button mxc-add-home-slide">' . esc_html__('Thêm banner', 'mam-xanh-catalog') . '</button></p>';
}
function mxc_home_slide_row($i, $row) {
    $prefix = 'mxc_home_slides[' . $i . ']';
    echo '<details class="mxc-home-slide" style="border:1px solid #ddd;padding:12px;margin:12px 0"><summary style="cursor:pointer;font-weight:600">' . esc_html(is_numeric($i) ? sprintf(__('Banner %d', 'mam-xanh-catalog'), (int) $i + 1) : __('Banner mới', 'mam-xanh-catalog')) . '</summary>';
    echo '<p><label><input type="checkbox" name="' . esc_attr($prefix . '[enabled]') . '" value="1" ' . checked(!empty($row['enabled']), true, false) . '> ' . esc_html__('Hiển thị', 'mam-xanh-catalog') . '</label></p>';
    foreach (['image' => 'Ảnh máy tính', 'mobile_image' => 'Ảnh điện thoại (tùy chọn)'] as $key => $label) {
        echo '<p><strong>' . esc_html($label) . '</strong></p>';
        mxc_media_field($prefix . '[' . $key . ']', $row[$key] ?? 0);
    }
    echo '<p><button type="button" class="button mxc-slide-up">Lên</button> <button type="button" class="button mxc-slide-down">Xuống</button> <button type="button" class="button-link-delete mxc-remove-home-slide">Xóa banner</button></p></details>';
}
function mxc_save_home_page($id) {
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($id) || !mxc_is_home_page($id) || !current_user_can('edit_post', $id)) { return; }
    if (isset($_POST['mxc_home_slides_nonce']) && is_scalar($_POST['mxc_home_slides_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mxc_home_slides_nonce'])), 'mxc_home_slides_save')) {
        update_post_meta($id, 'mxc_home_slides', wp_slash(mxc_sanitize_home_slides(wp_unslash($_POST['mxc_home_slides'] ?? []))));
    }
    if (current_user_can('manage_options') && isset($_POST['mxc_home_settings_nonce'], $_POST['mxc_settings']) && is_array($_POST['mxc_settings']) && is_scalar($_POST['mxc_home_settings_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mxc_home_settings_nonce'])), 'mxc_home_settings_save')) {
        // About/banner fields live in the page's own ACF tabs; preserve legacy fallback values.
        $existing = get_option('mxc_settings', []);
        $input = array_merge($existing, wp_unslash($_POST['mxc_settings']));
        foreach (['show_phone', 'show_zalo', 'show_email'] as $key) { $input[$key] = !empty($_POST['mxc_settings'][$key]); }
        update_option('mxc_settings', mxc_sanitize_settings($input));
    }
}
add_action('save_post_page', 'mxc_save_home_page');

// Populate existing values in the page editor without changing them on a read request.
add_filter('acf/load_value', function ($value, $post_id, $field) {
    $name = $field['name'] ?? '';
    if (!is_numeric($post_id) || !mxc_is_home_page((int) $post_id) || metadata_exists('post', (int) $post_id, $name)) { return $value; }
    $defaults = [
        'home_category_title' => 'HẠT GIỐNG CÂY TRỒNG C.H VIỆT NAM',
        'home_category_text' => 'Chúng tôi nhập khẩu và phân phối các sản phẩm hạt giống cây trồng với đa dạng chủng loại, chất lượng đảm bảo.',
        'home_product_eyebrow' => 'TỪ HẠT GIỐNG ĐẾN KHU VƯỜN', 'home_product_label' => 'Xem tất cả',
        'home_hero_caption' => 'Một hạt nhỏ. Một khởi đầu xanh.', 'home_header_contact_label' => 'Liên hệ tư vấn',
        'home_footer_note' => 'Từ hạt giống nhỏ, đến những khu vườn xanh.',
        'home_footer_explore_title' => 'Khám phá', 'home_footer_catalog_title' => 'Hạt giống cây trồng', 'home_footer_contact_title' => 'Kết nối với chúng tôi',
    ];
    $key = str_replace('mxc_page_', '', $name);
    if (array_key_exists($key, $defaults)) { return $defaults[$key]; }
    if (preg_match('/^home_(about|banner)_(title|text|image|label|url)$/', $key)) { return mxc_setting(substr($key, 5)); }
    return $value;
}, 10, 3);
