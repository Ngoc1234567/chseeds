<?php if (!defined('ABSPATH')) { exit; } ?>
<aside class="catalog-sidebar" id="catalog-filter" aria-label="<?php esc_attr_e('Lọc danh mục', 'mam-xanh'); ?>"><div class="sidebar-top"><h2><?php esc_html_e('Nhóm hạt giống', 'mam-xanh'); ?></h2><button class="icon-button filter-close" aria-label="<?php esc_attr_e('Đóng bộ lọc', 'mam-xanh'); ?>"><?php echo mx_icon('close'); ?></button></div><?php mx_search_form('sidebar-search'); ?><ul class="category-list"><li><a href="<?php echo esc_url(mx_archive_url()); ?>" <?php if (is_post_type_archive('seed_product')) { echo 'aria-current="page"'; } ?>><?php echo mx_icon('seed'); ?><?php esc_html_e('Tất cả hạt giống', 'mam-xanh'); ?></a></li><?php
$all = mx_terms(false);
$render = function ($parent = 0) use (&$render, $all) {
    foreach ($all as $term) {
        if ((int) $term->parent !== $parent) { continue; }
        $children = array_filter($all, function ($child) use ($term) { return (int) $child->parent === (int) $term->term_id; });
        $current = is_tax('seed_category', $term->term_id);
        $active = is_tax('seed_category') && in_array((int) $term->term_id, get_ancestors(get_queried_object_id(), 'seed_category', 'taxonomy'), true);
        echo '<li>';
        if ($children) { echo '<details ' . ($active || $current ? 'open' : '') . '><summary>' . esc_html($term->name) . '</summary>'; }
        echo '<a href="' . esc_url(get_term_link($term)) . '"' . ($current ? ' aria-current="page"' : '') . '>' . (!$children ? mx_icon('leaf') : '') . esc_html($children ? __('Xem nhóm: ', 'mam-xanh') . $term->name : $term->name) . '<span>' . absint($term->count) . '</span></a>';
        if ($children) { echo '<ul>'; $render((int) $term->term_id); echo '</ul></details>'; }
        echo '</li>';
    }
};
$render(); ?></ul>
<?php if (post_type_exists('seed_product')) : $featured = mx_featured_query(['posts_per_page' => 3, 'meta_query' => [['key' => 'is_featured', 'value' => '1']]]); if ($featured->have_posts()) : ?><div class="sidebar-featured"><h2><?php esc_html_e('Gợi ý cho khu vườn', 'mam-xanh'); ?></h2><?php while ($featured->have_posts()) : $featured->the_post(); ?><a href="<?php the_permalink(); ?>"><?php the_post_thumbnail('thumbnail'); ?><span><?php the_title(); ?><small><?php echo esc_html(get_post_meta(get_the_ID(), 'product_price', true) ?: __('Liên hệ', 'mam-xanh')); ?></small></span></a><?php endwhile; wp_reset_postdata(); ?></div><?php endif; endif; ?></aside>
