<?php
if (!defined('ABSPATH')) { exit; }
$query = $args['query'] ?? null;
if ($query ? $query->have_posts() : have_posts()) : ?>
<div class="product-grid"><?php while ($query ? $query->have_posts() : have_posts()) : $query ? $query->the_post() : the_post(); get_template_part('template-parts/product-card'); endwhile; ?></div>
<?php else : $copy_id = mx_site_copy_page_id(); ?><div class="empty-state"><?php echo mx_icon('seed'); ?><h2><?php echo esc_html(mx_page_value($copy_id, 'empty_title', __('Chưa tìm thấy hạt giống phù hợp', 'mam-xanh'))); ?></h2><p><?php echo esc_html(mx_page_value($copy_id, 'empty_text', __('Thử một từ khóa khác hoặc khám phá các nhóm hạt giống.', 'mam-xanh'))); ?></p><a class="button" href="<?php echo esc_url(mx_archive_url()); ?>"><?php esc_html_e('Khám phá hạt giống', 'mam-xanh'); ?></a></div><?php endif;
if ($query) { wp_reset_postdata(); }
