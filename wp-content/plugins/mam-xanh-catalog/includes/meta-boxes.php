<?php
if (!defined('ABSPATH')) { exit; }
function mxc_product_fields() {
    return ['product_price' => __('Giá hiển thị', 'mam-xanh-catalog'), 'minimum_order' => __('Đơn hàng tối thiểu', 'mam-xanh-catalog'), 'supply_capacity' => __('Khả năng cung ứng', 'mam-xanh-catalog'), 'delivery_info' => __('Giao hàng', 'mam-xanh-catalog'), 'payment_info' => __('Thanh toán', 'mam-xanh-catalog'), 'contact_phone' => __('Điện thoại phụ trách', 'mam-xanh-catalog'), 'contact_name' => __('Người phụ trách', 'mam-xanh-catalog'), 'product_sku' => __('Mã sản phẩm', 'mam-xanh-catalog'), 'package_size' => __('Quy cách', 'mam-xanh-catalog')];
}
function mxc_attachment_ids($value) {
    if (!is_array($value)) { $value = explode(',', (string) $value); }
    return array_values(array_unique(array_filter(array_map('absint', $value), function ($id) { return wp_attachment_is_image($id); })));
}
function mxc_media_field($name, $value, $multiple = false) {
    echo '<div class="mxc-media"><input type="text" class="regular-text" name="' . esc_attr($name) . '" value="' . esc_attr(is_array($value) ? implode(',', $value) : $value) . '" placeholder="Attachment ID"' . ($multiple ? ' data-multiple="1"' : '') . '><button type="button" class="button mxc-pick">' . esc_html__('Chọn ảnh', 'mam-xanh-catalog') . '</button><button type="button" class="button mxc-clear">' . esc_html__('Bỏ ảnh', 'mam-xanh-catalog') . '</button><div class="mxc-preview">';
    foreach (mxc_attachment_ids($value) as $id) { echo wp_get_attachment_image($id, [80, 80]); }
    echo '</div></div>';
}
add_action('admin_enqueue_scripts', function ($hook) {
    $screen = get_current_screen();
    if ($hook !== 'settings_page_mxc-settings' && !in_array($screen->post_type ?? '', ['seed_product', 'seed_slide'], true) && ($screen->taxonomy ?? '') !== 'seed_category') { return; }
    wp_enqueue_media(); wp_enqueue_script('mxc-admin', MXC_URL . 'assets/admin.js', [], '1.0.0', true);
    wp_localize_script('mxc-admin', 'mxcMedia', ['title' => __('Chọn ảnh minh họa', 'mam-xanh-catalog'), 'button' => __('Dùng ảnh này', 'mam-xanh-catalog')]);
});
add_action('add_meta_boxes', function () {
    $product_title = mxc_has_acf_product_fields()
        ? __('Thư viện ảnh sản phẩm', 'mam-xanh-catalog')
        : __('Thông tin hạt giống', 'mam-xanh-catalog');
    add_meta_box('mxc-product', $product_title, 'mxc_product_box', 'seed_product', 'normal', 'high');
    add_meta_box('mxc-slide', __('Nội dung banner', 'mam-xanh-catalog'), 'mxc_slide_box', 'seed_slide');
});
function mxc_product_box($post) {
    wp_nonce_field('mxc_product_save', 'mxc_product_nonce');
    if (!mxc_has_acf_product_fields()) {
        foreach (mxc_product_fields() as $key => $label) { echo '<p><label for="' . esc_attr($key) . '"><strong>' . esc_html($label) . '</strong></label><br><input class="widefat" id="' . esc_attr($key) . '" name="mxc_product[' . esc_attr($key) . ']" value="' . esc_attr(get_post_meta($post->ID, $key, true)) . '"></p>'; }
        echo '<p><label><input type="checkbox" name="mxc_product[is_featured]" value="1" ' . checked(get_post_meta($post->ID, 'is_featured', true), true, false) . '> ' . esc_html__('Sản phẩm nổi bật', 'mam-xanh-catalog') . '</label></p>';
    }
    mxc_media_field('mxc_product[gallery_ids]', get_post_meta($post->ID, 'gallery_ids', true), true);
}
function mxc_slide_box($post) {
    wp_nonce_field('mxc_slide_save', 'mxc_slide_nonce');
    echo '<p>' . esc_html__('Tiêu đề và mô tả dùng ô tiêu đề/editor. Ảnh đại diện là ảnh desktop. Thứ tự dùng Page Attributes; chỉ banner đã xuất bản được hiển thị.', 'mam-xanh-catalog') . '</p>';
    foreach (['cta_label' => 'Chữ CTA', 'cta_url' => 'URL CTA', 'eyebrow' => 'Nhãn nhỏ'] as $key => $label) { echo '<p><label>' . esc_html($label) . '<input class="widefat" name="mxc_slide[' . esc_attr($key) . ']" value="' . esc_attr(get_post_meta($post->ID, $key, true)) . '"></label></p>'; }
    echo '<p>' . esc_html__('Ảnh mobile (tùy chọn)', 'mam-xanh-catalog') . '</p>'; mxc_media_field('mxc_slide[mobile_image]', get_post_meta($post->ID, 'mobile_image', true));
    echo '<p><label><input type="checkbox" name="mxc_slide[enabled]" value="1" ' . checked(get_post_meta($post->ID, 'enabled', true) !== '0', true, false) . '> ' . esc_html__('Hiển thị banner', 'mam-xanh-catalog') . '</label></p>';
}
add_action('save_post_seed_product', function ($id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE || wp_is_post_revision($id) || !current_user_can('edit_post', $id) || !isset($_POST['mxc_product_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mxc_product_nonce'])), 'mxc_product_save')) { return; }
    $input = isset($_POST['mxc_product']) && is_array($_POST['mxc_product']) ? wp_unslash($_POST['mxc_product']) : [];
    // The native uploader is always available. ACF owns the other inputs when present.
    update_post_meta($id, 'gallery_ids', mxc_attachment_ids($input['gallery_ids'] ?? []));
    foreach (mxc_product_fields() as $key => $label) {
        if (array_key_exists($key, $input) && is_scalar($input[$key])) {
            update_post_meta($id, $key, sanitize_text_field($input[$key]));
        }
    }
    if (array_key_exists('is_featured', $input) || !mxc_has_acf_product_fields()) {
        update_post_meta($id, 'is_featured', !empty($input['is_featured']) ? 1 : 0);
    }
});
add_action('save_post_seed_slide', function ($id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE || wp_is_post_revision($id) || !current_user_can('edit_post', $id) || !isset($_POST['mxc_slide_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mxc_slide_nonce'])), 'mxc_slide_save')) { return; }
    $input = isset($_POST['mxc_slide']) && is_array($_POST['mxc_slide']) ? wp_unslash($_POST['mxc_slide']) : [];
    foreach (['cta_label', 'cta_url', 'eyebrow'] as $key) { $value = is_scalar($input[$key] ?? '') ? ($input[$key] ?? '') : ''; update_post_meta($id, $key, $key === 'cta_url' ? esc_url_raw($value, ['http', 'https']) : sanitize_text_field($value)); }
    update_post_meta($id, 'mobile_image', wp_attachment_is_image(absint($input['mobile_image'] ?? 0)) ? absint($input['mobile_image']) : 0);
    update_post_meta($id, 'enabled', !empty($input['enabled']) ? '1' : '0');
});
function mxc_category_fields($term = null) {
    $id = is_object($term) ? $term->term_id : 0;
    echo '<tr class="form-field"><th><label>' . esc_html__('Ảnh nhóm', 'mam-xanh-catalog') . '</label></th><td>'; mxc_media_field('mxc_image_id', $id ? get_term_meta($id, 'image_id', true) : '');
    echo '</td></tr><tr class="form-field"><th><label for="mxc_display_order">' . esc_html__('Thứ tự', 'mam-xanh-catalog') . '</label></th><td><input id="mxc_display_order" name="mxc_display_order" type="number" min="0" value="' . absint($id ? get_term_meta($id, 'display_order', true) : 0) . '">'; wp_nonce_field('mxc_term_save', 'mxc_term_nonce'); echo '</td></tr>';
}
add_action('seed_category_edit_form_fields', 'mxc_category_fields');
add_action('seed_category_add_form_fields', function () { echo '<table>'; mxc_category_fields(); echo '</table>'; });
function mxc_save_term($id) {
    if (!current_user_can('manage_categories') || !isset($_POST['mxc_term_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mxc_term_nonce'])), 'mxc_term_save')) { return; }
    $image = absint($_POST['mxc_image_id'] ?? 0);
    update_term_meta($id, 'image_id', wp_attachment_is_image($image) ? $image : 0); update_term_meta($id, 'display_order', absint($_POST['mxc_display_order'] ?? 0));
}
add_action('created_seed_category', 'mxc_save_term'); add_action('edited_seed_category', 'mxc_save_term');
add_filter('manage_seed_product_posts_columns', function ($columns) { return array_merge(['cb' => $columns['cb'], 'mxc_thumb' => __('Ảnh', 'mam-xanh-catalog')], $columns, ['mxc_sku' => 'SKU', 'mxc_featured' => __('Nổi bật', 'mam-xanh-catalog'), 'mxc_status' => __('Trạng thái', 'mam-xanh-catalog')]); });
add_action('manage_seed_product_posts_custom_column', function ($column, $id) {
    if ($column === 'mxc_thumb') { echo get_the_post_thumbnail($id, [48, 48]); }
    if ($column === 'mxc_sku') { echo esc_html(get_post_meta($id, 'product_sku', true)); }
    if ($column === 'mxc_featured') { echo get_post_meta($id, 'is_featured', true) ? '★' : '—'; }
    if ($column === 'mxc_status') { $status = get_post_status_object(get_post_status($id)); echo esc_html($status ? $status->label : ''); }
}, 10, 2);
add_action('restrict_manage_posts', function ($type) { if ($type === 'seed_product') { wp_dropdown_categories(['taxonomy' => 'seed_category', 'name' => 'seed_category', 'value_field' => 'slug', 'show_option_all' => __('Tất cả nhóm', 'mam-xanh-catalog'), 'selected' => isset($_GET['seed_category']) ? sanitize_title(wp_unslash($_GET['seed_category'])) : '', 'hide_empty' => false, 'hierarchical' => true]); } });
