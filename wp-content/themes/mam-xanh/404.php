<?php
if (!defined('ABSPATH')) { exit; }
$copy_id = mx_site_copy_page_id();
get_header();
?>
<main id="main">
    <?php get_template_part('template-parts/breadcrumbs'); ?>
    <section class="container section empty-state">
        <span class="eyebrow">404</span>
        <h1><?php echo esc_html(mx_page_value($copy_id, 'not_found_title', __('Có vẻ bạn đã lạc khỏi khu vườn', 'mam-xanh'))); ?></h1>
        <p><?php echo esc_html(mx_page_value($copy_id, 'not_found_text', __('Trang bạn tìm không còn ở đây. Cùng trở về và tìm một mầm xanh khác nhé.', 'mam-xanh'))); ?></p>
        <a class="button" href="<?php echo esc_url(mx_page_value($copy_id, 'not_found_url', mx_archive_url())); ?>"><?php echo esc_html(mx_page_value($copy_id, 'not_found_label', __('Khám phá hạt giống', 'mam-xanh'))); ?></a>
    </section>
</main>
<?php get_footer(); ?>
