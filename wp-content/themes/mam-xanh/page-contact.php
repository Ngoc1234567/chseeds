<?php
/** Template Name: Liên hệ Mầm Xanh */
if (!defined('ABSPATH')) { exit; }
get_header();
?>
<main id="main">
    <?php get_template_part('template-parts/breadcrumbs'); ?>
    <?php while (have_posts()) : the_post(); $page_id = get_the_ID(); ?>
        <div class="catalog-intro"><div class="container">
            <?php if (!post_password_required()) : ?>
                <span class="eyebrow"><?php echo esc_html(mx_page_value($page_id, 'eyebrow', __('CHÚNG MÌNH CÙNG GIEO TRỒNG', 'mam-xanh'))); ?></span>
            <?php endif; ?>
            <h1><?php the_title(); ?></h1>
            <div><?php mx_page_content($page_id); ?></div>
        </div></div>
        <?php if (post_password_required()) { continue; } ?>
        <?php
        $details = [
            'contact_name' => __('Người liên hệ', 'mam-xanh'),
            'address' => __('Địa chỉ', 'mam-xanh'),
            'hotline' => __('Hotline', 'mam-xanh'),
            'email' => __('Email', 'mam-xanh'),
            'hours' => __('Giờ làm việc', 'mam-xanh'),
        ];
        $values = ['contact_name' => mx_page_value($page_id, 'contact_name', mx_setting('contact_name'))];
        foreach (['address', 'hotline', 'email', 'hours', 'zalo', 'maps_embed', 'maps_link'] as $key) {
            $values[$key] = mx_page_value($page_id, 'contact_' . $key, mx_setting($key));
        }
        $embed = function_exists('mxc_allowed_map_url') ? mxc_allowed_map_url($values['maps_embed']) : '';
        ?>
        <div class="container section contact-grid">
            <section class="contact-info">
                <h2><?php echo esc_html(mx_page_value($page_id, 'contact_heading', mx_setting('brand', get_bloginfo('name')))); ?></h2>
                <dl>
                    <?php foreach ($details as $key => $label) : $value = $values[$key]; if (!$value) { continue; } ?>
                        <div><dt><?php echo esc_html($label); ?></dt><dd>
                            <?php if ($key === 'hotline' || $key === 'email') : ?>
                                <a href="<?php echo esc_url($key === 'hotline' ? mx_phone_href($value) : 'mailto:' . sanitize_email($value)); ?>"><?php echo mx_icon($key === 'email' ? 'mail' : 'phone') . esc_html($value); ?></a>
                            <?php else : if ($key === 'address') { echo mx_icon('pin'); } echo esc_html($value); endif; ?>
                        </dd></div>
                    <?php endforeach; ?>
                </dl>
                <?php if ($values['zalo']) : ?>
                    <a class="button" href="<?php echo esc_url($values['zalo']); ?>"><?php echo mx_icon('chat'); ?> <?php echo esc_html(mx_page_value($page_id, 'contact_zalo_label', __('Nhắn tin qua Zalo', 'mam-xanh'))); ?></a>
                <?php endif; ?>
                <?php if (!$values['hotline'] && !$values['email'] && !$values['address']) : ?>
                    <p class="notice-inline"><?php esc_html_e('Website mẫu — thông tin liên hệ chính thức sẽ được cập nhật tại đây.', 'mam-xanh'); ?></p>
                <?php endif; ?>
            </section>
            <section class="contact-map" aria-label="<?php esc_attr_e('Bản đồ', 'mam-xanh'); ?>">
                <?php if ($embed) : ?>
                    <iframe src="<?php echo esc_url($embed); ?>" title="<?php esc_attr_e('Bản đồ địa chỉ doanh nghiệp', 'mam-xanh'); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                <?php else : ?>
                    <div class="map-placeholder">
                        <?php echo mx_icon('seed'); ?>
                        <h2><?php echo esc_html(mx_page_value($page_id, 'contact_map_title', __('Hẹn gặp ở một mùa xanh', 'mam-xanh'))); ?></h2>
                        <p><?php echo esc_html(mx_page_value($page_id, 'contact_map_text', __('Bản đồ sẽ hiển thị khi địa chỉ được xác nhận.', 'mam-xanh'))); ?></p>
                    </div>
                <?php endif; ?>
                <?php if ($values['maps_link']) : ?>
                    <a class="text-link" href="<?php echo esc_url($values['maps_link']); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Mở Google Maps', 'mam-xanh'); ?></a>
                <?php endif; ?>
            </section>
        </div>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
