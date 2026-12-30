<?php
if (!defined('ABSPATH')) { exit; }
get_template_part('template-parts/breadcrumbs');
global $wp_query;
$term = is_tax('seed_category') ? get_queried_object() : null;
$copy_id = mx_site_copy_page_id();
$default_text = __('Khám phá những hạt giống nhỏ cho một cuộc sống thêm xanh.', 'mam-xanh');
if (is_search()) {
    $title = sprintf(__('Kết quả cho “%s”', 'mam-xanh'), get_search_query(false));
    $text = mx_page_value($copy_id, 'search_text', $default_text);
} elseif ($term) {
    $title = $term->name;
    $text = wp_strip_all_tags($term->description);
} else {
    $title = mx_page_value($copy_id, 'catalog_title', __('Hạt giống cho mọi khu vườn', 'mam-xanh'));
    $text = mx_page_value($copy_id, 'catalog_text', $default_text);
}
?>
<div class="catalog-intro"><div class="container">
    <span class="eyebrow"><?php echo esc_html(mx_page_value($copy_id, 'catalog_eyebrow', __('CHỌN HẠT GIỐNG, GIEO CẢM HỨNG', 'mam-xanh'))); ?></span>
    <h1><?php echo esc_html($title); ?></h1>
    <p><?php echo esc_html($text); ?></p>
</div></div>
<div class="container catalog-layout section"><?php get_template_part('template-parts/category-sidebar'); ?><div class="catalog-content"><div class="catalog-toolbar"><button class="button button-outline filter-open" aria-expanded="false" aria-controls="catalog-filter"><?php esc_html_e('Nhóm hạt giống', 'mam-xanh'); ?></button><p><?php echo esc_html(sprintf(_n('%d sản phẩm', '%d sản phẩm', (int) $wp_query->found_posts, 'mam-xanh'), (int) $wp_query->found_posts)); ?></p><form method="get" action="<?php echo esc_url(is_search() ? home_url('/') : ($term ? get_term_link($term) : mx_archive_url())); ?>"><?php if (is_search()) : ?><input type="hidden" name="s" value="<?php echo esc_attr(get_search_query(false)); ?>"><input type="hidden" name="post_type" value="seed_product"><?php endif; ?><label for="seed-sort" class="screen-reader-text"><?php esc_html_e('Sắp xếp sản phẩm', 'mam-xanh'); ?></label><select id="seed-sort" name="seed_sort"><option value="newest"><?php esc_html_e('Mới nhất', 'mam-xanh'); ?></option><option value="name" <?php selected(isset($_GET['seed_sort']) && sanitize_key(wp_unslash($_GET['seed_sort'])) === 'name'); ?>><?php esc_html_e('Tên A–Z', 'mam-xanh'); ?></option></select><button class="sort-submit" type="submit"><?php esc_html_e('Áp dụng', 'mam-xanh'); ?></button></form></div><?php get_template_part('template-parts/product-grid'); mx_pagination(); ?></div></div>
