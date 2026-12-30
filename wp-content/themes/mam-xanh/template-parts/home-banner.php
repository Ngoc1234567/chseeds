<?php
if (!defined('ABSPATH')) { exit; }
$page_id = $args['page_id'];
$image = mx_page_value($page_id, 'home_banner_image', mx_setting('banner_image'));
$url = mx_page_value($page_id, 'home_banner_url', mx_setting('banner_url'));
$label = mx_page_value($page_id, 'home_banner_label', mx_setting('banner_label'));
?>
<section class="garden-banner container">
    <?php if ($image) { echo wp_get_attachment_image($image, 'mx-banner', false, ['class' => 'banner-art', 'loading' => 'lazy']); } ?>
    <div>
        <span class="eyebrow"><?php echo esc_html(mx_page_value($page_id, 'home_banner_eyebrow', __('THÊM MỘT CHÚT XANH CHO MỖI NGÀY', 'mam-xanh'))); ?></span>
        <h2><?php echo esc_html($args['title']); ?></h2>
        <p><?php echo esc_html(mx_page_value($page_id, 'home_banner_text', mx_setting('banner_text'))); ?></p>
        <?php if ($url && $label) : ?>
            <a class="button button-light" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
        <?php endif; ?>
    </div>
</section>
