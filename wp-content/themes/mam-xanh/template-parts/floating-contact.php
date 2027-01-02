<?php
if (!defined('ABSPATH')) { exit; }
$links = [];
if (mx_setting('show_phone') && mx_setting('hotline')) { $links[] = ['href' => mx_phone_href(mx_setting('hotline')), 'icon' => 'phone', 'label' => __('Gọi ngay', 'mam-xanh')]; }
if (mx_setting('show_zalo') && mx_setting('zalo')) { $links[] = ['href' => mx_setting('zalo'), 'icon' => 'chat', 'label' => __('Chat Zalo', 'mam-xanh')]; }
if (mx_setting('show_email') && mx_setting('email')) { $links[] = ['href' => 'mailto:' . mx_setting('email'), 'icon' => 'mail', 'label' => __('Gửi email', 'mam-xanh')]; }
if (!$links) { return; }
?><nav class="floating-contact floating-contact-left" aria-label="<?php esc_attr_e('Liên hệ nhanh', 'mam-xanh'); ?>"><?php foreach ($links as $link) : ?><a class="contact-<?php echo esc_attr($link['icon']); ?>" href="<?php echo esc_url($link['href']); ?>" aria-label="<?php echo esc_attr($link['label']); ?>"><?php if ($link['icon'] === 'chat') : ?><b class="zalo-wordmark" aria-hidden="true">Zalo</b><?php else : echo mx_icon($link['icon']); endif; ?><span><?php echo esc_html($link['label']); ?></span></a><?php endforeach; ?></nav>
