<?php
if (!defined('ABSPATH')) { exit; }
function mx_setting($key, $default = '') { return function_exists('mxc_setting') ? mxc_setting($key, $default) : $default; }
function mx_page_value($page_id, $key, $default = '') {
    // Read the saved ACF values directly so existing edits still render if ACF is disabled.
    $value = $page_id ? get_post_meta($page_id, 'mxc_page_' . $key, true) : '';
    return is_scalar($value) && ($value !== '' || (str_starts_with($key, 'home_') && $page_id && metadata_exists('post', $page_id, 'mxc_page_' . $key))) ? $value : $default;
}
function mx_site_copy_page_id() {
    $page_id = (int) get_option('page_on_front');
    if (!$page_id || get_option('show_on_front') !== 'page') { return 0; }
    $page = get_post($page_id);
    return $page && $page->post_type === 'page' && $page->post_status === 'publish' && $page->post_password === '' ? $page->ID : 0;
}
function mx_page_content($page_id) {
    $body = !post_password_required($page_id) ? mx_page_value($page_id, 'body') : '';
    if ($body !== '') {
        echo wp_kses_post(apply_filters('the_content', $body));
    } else {
        the_content();
    }
}
function mx_icon($name, $class = '') {
    $paths = [
        'leaf' => '<path d="M20 4C10 2 3 7 5 15c7 5 14-1 15-11Z"/><path d="m4 21 11-11M9 16l-1-5m5 1 4 1"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
        'phone' => '<path d="m7 3 3 5-3 3c2 3 3 4 6 6l3-3 5 3c0 3-2 5-5 4C8 19 3 14 2 7c0-3 2-4 5-4Z"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/>',
        'chat' => '<path d="M21 11a9 9 0 0 1-13 8l-5 2 1-5a9 9 0 1 1 17-5Z"/><path d="M8 10h8m-8 4h5"/>',
        'seed' => '<path d="M12 21V10M12 14C4 14 3 9 4 5c5 0 8 3 8 9Zm0-4c0-5 3-8 8-8 1 5-1 8-8 8Z"/>',
        'badge' => '<circle cx="12" cy="8" r="5"/><path d="m9 13-2 8 5-3 5 3-2-8M10 8l1.5 1.5L14 7"/>',
        'package' => '<path d="m12 3 9 5v9l-9 5-9-5V8l9-5Zm0 10 9-5M3 8l9 5v9M7.5 5.5l9 5v4"/>',
        'tag' => '<path d="M3 3h8l10 10-8 8L3 11V3Z"/><circle cx="7.5" cy="7.5" r="1"/>',
        'truck' => '<path d="M3 6h11v11H3zM14 10h4l3 4v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>', 'up' => '<path d="m6 14 6-6 6 6"/>', 'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close' => '<path d="m6 6 12 12M6 18 18 6"/>', 'prev' => '<path d="m15 5-7 7 7 7"/>', 'next' => '<path d="m9 5 7 7-7 7"/>',
    ];
    return '<svg class="icon ' . esc_attr($class) . '" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? $paths['leaf']) . '</svg>';
}
function mx_terms($hide_empty = true) {
    if (!taxonomy_exists('seed_category')) { return []; }
    $terms = get_terms(['taxonomy' => 'seed_category', 'hide_empty' => $hide_empty, 'number' => 60]);
    if (is_wp_error($terms)) { return []; }
    usort($terms, function ($a, $b) { return ((int) get_term_meta($a->term_id, 'display_order', true) <=> (int) get_term_meta($b->term_id, 'display_order', true)) ?: ($a->term_id <=> $b->term_id); });
    return $terms;
}
function mx_page_url($template, $fallback = '') {
    $pages = get_posts(['post_type' => 'page', 'meta_key' => '_wp_page_template', 'meta_value' => $template, 'numberposts' => 1, 'suppress_filters' => false]);
    return $pages ? get_permalink($pages[0]) : $fallback;
}
function mx_archive_url() { return post_type_exists('seed_product') ? get_post_type_archive_link('seed_product') : home_url('/'); }
function mx_phone_href($number) { return 'tel:' . preg_replace('/[^0-9+]/', '', $number); }
function mx_search_form($id = 'search') {
    echo '<form role="search" method="get" class="search-form" action="' . esc_url(home_url('/')) . '"><label class="screen-reader-text" for="' . esc_attr($id) . '">' . esc_html__('Tìm hạt giống', 'mam-xanh') . '</label><input id="' . esc_attr($id) . '" type="search" name="s" value="' . esc_attr(get_search_query(false)) . '" placeholder="' . esc_attr__('Bạn muốn gieo trồng gì?', 'mam-xanh') . '"><input type="hidden" name="post_type" value="seed_product"><button class="icon-button" type="submit" aria-label="' . esc_attr__('Tìm kiếm', 'mam-xanh') . '">' . mx_icon('search') . '</button></form>';
}
function mx_languages() {
    if (!function_exists('pll_the_languages')) {
        return;
    }
    $languages = pll_the_languages(['raw' => true, 'hide_if_empty' => false, 'hide_if_no_translation' => false]);
    if (empty($languages['vi']['url']) || empty($languages['en']['url'])) {
        return;
    }
    $labels = ['vi' => 'VI · Tiếng Việt', 'en' => 'EN · English'];
    ?>
    <nav class="languages" aria-label="<?php esc_attr_e('Ngôn ngữ', 'mam-xanh'); ?>">
        <?php foreach ($labels as $code => $label) : ?>
            <a lang="<?php echo esc_attr($code); ?>" hreflang="<?php echo esc_attr($code); ?>"
                aria-label="<?php echo esc_attr($label); ?>" href="<?php echo esc_url($languages[$code]['url']); ?>"
                <?php if (!empty($languages[$code]['current_lang'])) : ?>aria-current="true"<?php endif; ?>>
                <?php echo esc_html(strtoupper($code)); ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php
}
function mx_demo_badge($id = null) {
    $image_id = get_post_thumbnail_id($id ?: get_the_ID());
    if ($image_id && get_post_meta($image_id, '_mxc_demo_asset', true)) {
        echo '<span class="demo-badge">' . esc_html__('DEMO · Minh họa', 'mam-xanh') . '</span>';
    }
}
function mx_featured_query($args = []) {
    // All products receive a default featured flag; LEFT JOIN also supports old/imported products without the flag.
    $filter = function ($clauses, $query) {
        if (!$query->get('mx_featured_sort')) { return $clauses; }
        global $wpdb;
        $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS mx_featured ON ({$wpdb->posts}.ID = mx_featured.post_id AND mx_featured.meta_key = 'is_featured')";
        $clauses['orderby'] = "COALESCE(CAST(mx_featured.meta_value AS UNSIGNED), 0) DESC, {$wpdb->posts}.menu_order ASC, {$wpdb->posts}.post_date DESC, {$wpdb->posts}.ID DESC";
        return $clauses;
    };
    add_filter('posts_clauses', $filter, 10, 2);
    $query = new WP_Query(array_merge(['post_type' => 'seed_product', 'post_status' => 'publish', 'posts_per_page' => 4, 'no_found_rows' => true, 'mx_featured_sort' => true], $args));
    remove_filter('posts_clauses', $filter, 10);
    return $query;
}
function mx_pagination() {
    echo '<nav class="pagination" aria-label="' . esc_attr__('Phân trang', 'mam-xanh') . '">' . wp_kses_post(paginate_links(['prev_text' => __('Trước', 'mam-xanh'), 'next_text' => __('Tiếp', 'mam-xanh'), 'type' => 'list'])) . '</nav>';
}
