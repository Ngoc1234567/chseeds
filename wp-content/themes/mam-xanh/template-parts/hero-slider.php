<?php
if (!defined('ABSPATH')) { exit; }
$page_id = $args['page_id'] ?? 0;
$slides = function_exists('mxc_home_slides') ? array_values(array_filter(mxc_home_slides($page_id), static fn ($slide) => !empty($slide['enabled']) && wp_attachment_is_image($slide['image'] ?? 0))) : [];
if (!$slides) { return; }
$count = count($slides);
?><section class="hero hero-image-only" aria-roledescription="<?php esc_attr_e('Trình chiếu', 'mam-xanh'); ?>" aria-label="<?php esc_attr_e('Cảm hứng gieo trồng', 'mam-xanh'); ?>" data-slider><div class="hero-slides"><?php foreach ($slides as $index => $slide) : ?>
<div class="hero-slide" data-slide <?php if ($index > 0) { echo 'hidden'; } ?> role="group" aria-roledescription="<?php esc_attr_e('Trang chiếu', 'mam-xanh'); ?>" aria-label="<?php echo esc_attr(sprintf(__('%1$d trên %2$d', 'mam-xanh'), $index + 1, $count)); ?>">
<?php if (!empty($slide['image'])) : ?><picture class="hero-art"><?php if (!empty($slide['mobile_image'])) : ?><source media="(max-width: 600px)" srcset="<?php echo esc_url(wp_get_attachment_image_url($slide['mobile_image'], 'large')); ?>"><?php endif; ?><?php echo wp_get_attachment_image($slide['image'], 'mx-banner', false, ['loading' => $index === 0 ? 'eager' : 'lazy', 'fetchpriority' => $index === 0 ? 'high' : 'low', 'sizes' => '100vw']); ?></picture><?php endif; ?>
</div>
<?php endforeach; ?></div><?php if ($count > 1) : ?><div class="container hero-controls"><div class="slide-dots"><?php for ($i = 0; $i < $count; $i++) : ?><button data-slide-to="<?php echo absint($i); ?>" aria-label="<?php echo esc_attr(sprintf(__('Đến banner %d', 'mam-xanh'), $i + 1)); ?>" aria-pressed="<?php echo $i === 0 ? 'true' : 'false'; ?>"></button><?php endfor; ?></div><div class="slide-actions"><button class="icon-button" data-prev aria-label="<?php esc_attr_e('Banner trước', 'mam-xanh'); ?>"><?php echo mx_icon('prev'); ?></button><button class="icon-button" data-next aria-label="<?php esc_attr_e('Banner tiếp', 'mam-xanh'); ?>"><?php echo mx_icon('next'); ?></button></div></div><?php endif; ?></section>
