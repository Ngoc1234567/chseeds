<?php
if (!defined('ABSPATH')) { exit; }
$benefits = mx_setting('benefits', []);
if (!$benefits || !array_filter(array_column($benefits, 'title'))) { return; }
?><section class="benefits section"><div class="container benefits-grid"><?php foreach ($benefits as $benefit) : if (empty($benefit['title'])) { continue; } ?><div class="benefit"><span class="benefit-icon"><?php echo mx_icon($benefit['icon'] ?? 'leaf'); ?></span><div><h3><?php echo esc_html(function_exists('pll__') ? pll__($benefit['title']) : $benefit['title']); ?></h3><p><?php echo esc_html(function_exists('pll__') ? pll__($benefit['text']) : $benefit['text']); ?></p></div></div><?php endforeach; ?></div></section>
