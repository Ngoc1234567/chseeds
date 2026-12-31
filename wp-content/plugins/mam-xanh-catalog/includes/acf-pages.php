<?php
if (!defined('ABSPATH')) { exit; }

add_action('acf/init', function () {
    $field = static function ($name, $label, $type = 'text', $options = []) {
        $field = [
            'key' => 'field_mxc_page_' . $name,
            'name' => 'mxc_page_' . $name,
            'label' => $label,
            'type' => $type,
        ];
        if ($type === 'image') {
            $field['return_format'] = 'id';
            $field['preview_size'] = 'medium';
        } elseif ($type === 'true_false') {
            $field['ui'] = 1;
        } elseif ($type === 'textarea') {
            $field['rows'] = 3;
        } elseif ($type === 'wysiwyg') {
            $field['delay'] = 1;
        }
        return array_merge($field, $options);
    };

    $register = static function ($name, $title, $fields, $param, $value) {
        acf_add_local_field_group([
            'key' => 'group_mxc_page_' . $name,
            'title' => $title,
            'fields' => $fields,
            'location' => [[['param' => $param, 'operator' => '==', 'value' => $value]]],
            'position' => 'normal',
        ]);
    };

    $register('content', __('Nội dung trang · Mầm Xanh', 'mam-xanh-catalog'), [
        $field('eyebrow', __('Nhãn trên tiêu đề', 'mam-xanh-catalog'), 'text', [
            'instructions' => __('Hiển thị ở đầu trang. Trên Trang chủ, nhãn dùng cho banner dự phòng khi không có slide.', 'mam-xanh-catalog'),
        ]),
        $field('body', __('Nội dung trang', 'mam-xanh-catalog'), 'wysiwyg', [
            'instructions' => __('Để trống để dùng nội dung WordPress hiện tại. Trên Trang chủ, nội dung này hiển thị dưới banner.', 'mam-xanh-catalog'),
        ]),
    ], 'post_type', 'page');

    $register('home', __('Trang chủ · Nội dung các khối', 'mam-xanh-catalog'), [
        $field('home_header_tab', __('Đầu trang', 'mam-xanh-catalog'), 'tab'),
        $field('home_header_contact_label', __('Chữ nút liên hệ trên menu', 'mam-xanh-catalog')),
        $field('home_catalog_tab', __('Danh mục', 'mam-xanh-catalog'), 'tab'),
        $field('home_hide_categories', __('Ẩn lưới nhóm hạt giống', 'mam-xanh-catalog'), 'true_false'),
        $field('home_category_eyebrow', __('Nhãn khối nhóm hạt giống', 'mam-xanh-catalog')),
        $field('home_category_title', __('Tiêu đề khối nhóm hạt giống', 'mam-xanh-catalog')),
        $field('home_category_text', __('Mô tả khối nhóm hạt giống', 'mam-xanh-catalog'), 'textarea'),
        $field('home_product_eyebrow', __('Nhãn chung cho các khối sản phẩm', 'mam-xanh-catalog')),
        $field('home_product_label', __('Chữ nút xem tất cả sản phẩm trong nhóm', 'mam-xanh-catalog')),
        $field('home_banner_tab', __('Banner ngang', 'mam-xanh-catalog'), 'tab'),
        $field('home_hide_banner', __('Ẩn banner ngang', 'mam-xanh-catalog'), 'true_false'),
        $field('home_banner_eyebrow', __('Nhãn banner ngang', 'mam-xanh-catalog')),
        $field('home_banner_title', __('Tiêu đề banner ngang', 'mam-xanh-catalog'), 'text', [
            'instructions' => __('Chỉnh nội dung banner ngang tại đây; bật Ẩn banner ngang nếu không muốn hiển thị.', 'mam-xanh-catalog'),
        ]),
        $field('home_banner_text', __('Mô tả banner ngang', 'mam-xanh-catalog'), 'textarea'),
        $field('home_banner_image', __('Ảnh banner ngang', 'mam-xanh-catalog'), 'image'),
        $field('home_banner_label', __('Chữ nút banner ngang', 'mam-xanh-catalog')),
        $field('home_banner_url', __('URL nút banner ngang', 'mam-xanh-catalog'), 'url'),
        $field('home_about_tab', __('Giới thiệu ngắn', 'mam-xanh-catalog'), 'tab'),
        $field('home_hide_about', __('Ẩn khối giới thiệu ngắn', 'mam-xanh-catalog'), 'true_false'),
        $field('home_about_eyebrow', __('Nhãn khối giới thiệu ngắn', 'mam-xanh-catalog')),
        $field('home_about_title', __('Tiêu đề giới thiệu ngắn', 'mam-xanh-catalog'), 'text', [
            'instructions' => __('Nội dung khối Về C.H Việt Nam trên trang chủ.', 'mam-xanh-catalog'),
        ]),
        $field('home_about_text', __('Nội dung giới thiệu', 'mam-xanh-catalog'), 'wysiwyg'),
        $field('home_about_image', __('Ảnh giới thiệu ngắn', 'mam-xanh-catalog'), 'image'),
        $field('home_footer_tab', __('Chân trang và dịch vụ', 'mam-xanh-catalog'), 'tab'),
        $field('home_footer_note', __('Câu chú thích chân trang', 'mam-xanh-catalog')),
        $field('home_footer_explore_title', __('Tiêu đề cột menu chân trang', 'mam-xanh-catalog')),
        $field('home_footer_catalog_title', __('Tiêu đề cột hạt giống', 'mam-xanh-catalog')),
        $field('home_footer_contact_title', __('Tiêu đề cột liên hệ', 'mam-xanh-catalog')),
        $field('home_hide_benefits', __('Ẩn khối giá trị dịch vụ trên Trang chủ', 'mam-xanh-catalog'), 'true_false'),
    ], 'page_type', 'front_page');

    $register('about', __('Các khối Giới thiệu', 'mam-xanh-catalog'), [
        $field('about_image', __('Ảnh giới thiệu', 'mam-xanh-catalog'), 'image', [
            'instructions' => __('Để trống để dùng ảnh đại diện của trang.', 'mam-xanh-catalog'),
        ]),
        $field('about_catalog_label', __('Chữ nút khám phá danh mục', 'mam-xanh-catalog')),
        $field('about_catalog_url', __('URL nút khám phá danh mục', 'mam-xanh-catalog'), 'url'),
        $field('about_contact_label', __('Chữ nút liên hệ', 'mam-xanh-catalog')),
        $field('about_contact_url', __('URL nút liên hệ', 'mam-xanh-catalog'), 'url'),
        $field('about_hide_benefits', __('Ẩn khối giá trị dịch vụ', 'mam-xanh-catalog'), 'true_false'),
    ], 'page_template', 'page-about.php');

    $register('contact', __('Các khối Liên hệ', 'mam-xanh-catalog'), [
        $field('contact_heading', __('Tiêu đề khối thông tin liên hệ', 'mam-xanh-catalog')),
        $field('contact_name', __('Người liên hệ', 'mam-xanh-catalog'), 'text', [
            'instructions' => __('Thông tin liên hệ và URL bản đồ để trống sẽ dùng dữ liệu chung tại Trang → Trang chủ.', 'mam-xanh-catalog'),
        ]),
        $field('contact_address', __('Địa chỉ', 'mam-xanh-catalog')),
        $field('contact_hotline', __('Hotline', 'mam-xanh-catalog')),
        $field('contact_email', __('Email', 'mam-xanh-catalog'), 'email'),
        $field('contact_hours', __('Giờ làm việc', 'mam-xanh-catalog')),
        $field('contact_zalo', __('URL Zalo', 'mam-xanh-catalog'), 'url'),
        $field('contact_zalo_label', __('Chữ nút Zalo', 'mam-xanh-catalog')),
        $field('contact_maps_embed', __('URL nhúng Google Maps', 'mam-xanh-catalog'), 'url', [
            'instructions' => __('Dán URL HTTPS từ mã nhúng Google Maps, ví dụ https://www.google.com/maps/embed?pb=…', 'mam-xanh-catalog'),
        ]),
        $field('contact_maps_link', __('URL mở Google Maps', 'mam-xanh-catalog'), 'url'),
        $field('contact_map_title', __('Tiêu đề khi chưa có bản đồ', 'mam-xanh-catalog')),
        $field('contact_map_text', __('Lời nhắn khi chưa có bản đồ', 'mam-xanh-catalog'), 'textarea'),
    ], 'page_template', 'page-contact.php');

    $register('routes', __('Danh mục, Tìm kiếm và trang 404', 'mam-xanh-catalog'), [
        $field('catalog_tab', __('Danh mục', 'mam-xanh-catalog'), 'tab'),
        $field('catalog_eyebrow', __('Nhãn chung đầu trang danh mục và tìm kiếm', 'mam-xanh-catalog')),
        $field('catalog_title', __('Tiêu đề trang tất cả hạt giống', 'mam-xanh-catalog')),
        $field('catalog_text', __('Mô tả trang tất cả hạt giống', 'mam-xanh-catalog'), 'textarea'),
        $field('search_tab', __('Tìm kiếm', 'mam-xanh-catalog'), 'tab'),
        $field('search_text', __('Lời dẫn trang kết quả tìm kiếm', 'mam-xanh-catalog'), 'textarea'),
        $field('empty_title', __('Tiêu đề khi không có sản phẩm', 'mam-xanh-catalog')),
        $field('empty_text', __('Lời nhắn khi không có sản phẩm', 'mam-xanh-catalog'), 'textarea'),
        $field('not_found_tab', __('Trang 404', 'mam-xanh-catalog'), 'tab'),
        $field('not_found_title', __('Tiêu đề trang 404', 'mam-xanh-catalog')),
        $field('not_found_text', __('Lời nhắn trang 404', 'mam-xanh-catalog'), 'textarea'),
        $field('not_found_label', __('Chữ nút trang 404', 'mam-xanh-catalog')),
        $field('not_found_url', __('URL nút trang 404', 'mam-xanh-catalog'), 'url'),
    ], 'page_type', 'front_page');
});

add_filter('acf/validate_value/key=field_mxc_page_contact_maps_embed', function ($valid, $value) {
    if ($valid === true && $value !== '' && !mxc_allowed_map_url($value)) {
        return __('Hãy nhập URL nhúng HTTPS của Google Maps.', 'mam-xanh-catalog');
    }
    return $valid;
}, 10, 2);

add_filter('acf/location/match_rule/type=page_type', function ($matches, $rule, $screen, $group) {
    if (($rule['value'] ?? '') !== 'front_page' || !function_exists('pll_get_post_translations')
        || !in_array($group['key'] ?? '', ['group_mxc_page_home', 'group_mxc_page_routes'], true)
        || empty($screen['post_id']) || get_option('show_on_front') !== 'page') {
        return $matches;
    }
    $front_page = (int) get_option('page_on_front');
    if (!$front_page) { return $matches; }
    $is_home = (int) $screen['post_id'] === $front_page
        || in_array((int) $screen['post_id'], pll_get_post_translations($front_page), true);
    return ($rule['operator'] ?? '==') === '!=' ? !$is_home : $is_home;
}, 10, 4);
