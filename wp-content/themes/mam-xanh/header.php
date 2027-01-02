<?php if (!defined('ABSPATH')) { exit; } ?>
<!doctype html><html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e('Đến nội dung chính', 'mam-xanh'); ?></a>
<div class="topbar"><div class="container topbar-inner"><span><?php echo mx_icon('seed'); ?> <?php echo esc_html(mx_setting('tagline', __('Chuyên cung cấp hạt giống cây trồng đảm bảo chất lượng cao, giá thành hợp lý!', 'mam-xanh'))); ?></span><div class="topbar-contact"><?php if (mx_setting('hotline')) : ?><a href="<?php echo esc_url(mx_phone_href(mx_setting('hotline'))); ?>"><?php echo mx_icon('phone') . esc_html(mx_setting('hotline')); ?></a><?php endif; ?><?php if (mx_setting('email')) : ?><a href="<?php echo esc_url('mailto:' . mx_setting('email')); ?>"><?php echo mx_icon('mail') . esc_html(mx_setting('email')); ?></a><?php endif; ?></div></div></div>
<header class="site-header"><div class="container header-inner">
<div class="brand"><?php if (has_custom_logo()) { the_custom_logo(); } else { ?><a class="brand-link" href="<?php echo esc_url(home_url('/')); ?>" rel="home"><span class="brand-mark"><?php echo mx_icon('seed'); ?></span><span class="brand-name"><?php echo esc_html(mx_setting('brand', get_bloginfo('name'))); ?><small><?php esc_html_e('HẠT GIỐNG & CẢM HỨNG XANH', 'mam-xanh'); ?></small></span></a><?php } ?></div>
<button class="icon-button menu-toggle" aria-expanded="false" aria-controls="primary-nav" aria-label="<?php esc_attr_e('Mở menu', 'mam-xanh'); ?>"><?php echo mx_icon('menu'); ?></button>
<nav id="primary-nav" class="primary-nav" aria-label="<?php esc_attr_e('Điều hướng chính', 'mam-xanh'); ?>"><?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'menu_class' => 'main-menu', 'fallback_cb' => false, 'depth' => 3]); ?></nav>
<div class="header-actions">
    <button class="icon-button" data-open-search aria-label="<?php esc_attr_e('Mở tìm kiếm', 'mam-xanh'); ?>"><?php echo mx_icon('search'); ?></button>
    <?php mx_languages(); ?>
</div>
</div></header>
<dialog class="search-dialog" aria-labelledby="search-title"><div class="dialog-top"><h2 id="search-title"><?php esc_html_e('Tìm một mầm xanh', 'mam-xanh'); ?></h2><button class="icon-button" data-close-dialog aria-label="<?php esc_attr_e('Đóng tìm kiếm', 'mam-xanh'); ?>"><?php echo mx_icon('close'); ?></button></div><?php mx_search_form('dialog-search'); ?><p><?php esc_html_e('Tìm theo tên rau, hoa hoặc loại hạt giống bạn yêu thích.', 'mam-xanh'); ?></p></dialog>
