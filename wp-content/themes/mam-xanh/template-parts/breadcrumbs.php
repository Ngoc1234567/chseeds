<?php
if (!defined('ABSPATH') || is_front_page()) { return; }
$items = [['url' => home_url('/'), 'name' => __('Trang chủ', 'mam-xanh')]];
if (is_singular('seed_product') || is_tax('seed_category')) {
    $items[] = ['url' => mx_archive_url(), 'name' => __('Hạt giống', 'mam-xanh')];
    $term = is_tax('seed_category') ? get_queried_object() : null;
    if (!$term) { $terms = get_the_terms(get_the_ID(), 'seed_category'); $term = $terms && !is_wp_error($terms) ? $terms[0] : null; }
    if ($term) {
        foreach (array_reverse(get_ancestors($term->term_id, 'seed_category', 'taxonomy')) as $ancestor) { $parent = get_term($ancestor, 'seed_category'); if (!is_wp_error($parent)) { $items[] = ['url' => get_term_link($parent), 'name' => $parent->name]; } }
        $items[] = ['url' => is_tax() ? '' : get_term_link($term), 'name' => $term->name];
    }
}
if (!is_tax('seed_category')) { $items[] = ['url' => '', 'name' => is_search() ? __('Tìm kiếm', 'mam-xanh') : (is_404() ? __('Không tìm thấy trang', 'mam-xanh') : (is_post_type_archive('seed_product') ? __('Hạt giống', 'mam-xanh') : get_the_title()))]; }
?>
<nav class="breadcrumbs container" aria-label="<?php esc_attr_e('Đường dẫn', 'mam-xanh'); ?>"><ol><?php foreach ($items as $item) : ?><li><?php if ($item['url'] && !is_wp_error($item['url'])) : ?><a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['name']); ?></a><?php else : ?><span aria-current="page"><?php echo esc_html($item['name']); ?></span><?php endif; ?></li><?php endforeach; ?></ol></nav>
