<?php
/** Run with wp eval-file on a local/staging instance. Restores all changed values. */
if (!defined('ABSPATH')) { exit; }
if (!in_array(wp_get_environment_type(), ['local', 'development', 'staging'], true)) { WP_CLI::error('Use a local/staging site.'); }
$home = mxc_home_page_id();
$admin = get_users(['role' => 'administrator', 'number' => 1])[0] ?? null;
if (!$home || !$admin) { WP_CLI::error('Requires a front page and administrator.'); }
$keys = ['mxc_home_slides', 'mxc_page_home_hero_caption'];
$snapshot = [];
foreach ($keys as $key) { $snapshot[$key] = ['exists' => metadata_exists('post', $home, $key), 'value' => get_post_meta($home, $key, true)]; }
$options = get_option('mxc_settings', []);
$user = get_current_user_id();
$original_post = $_POST;
$count = 0;
$check = static function ($condition, $label) use (&$count) { if (!$condition) { throw new RuntimeException($label); } $count++; };
try {
    $legacy = mxc_home_slides($home);
    $check(is_array($legacy), 'Existing banners remain available');
    $image = get_posts(['post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids'])[0] ?? 0;
    $clean = mxc_sanitize_home_slides([['enabled' => 1, 'title' => '<b>Banner</b>', 'text' => '<p>Hello</p><script>alert(1)</script>', 'cta_url' => 'javascript:alert(1)', 'image' => $home, 'mobile_image' => $image]]);
    $check($clean[0]['title'] === 'Banner' && !str_contains($clean[0]['text'], '<script'), 'Banner copy is sanitized');
    $check($clean[0]['cta_url'] === '' && $clean[0]['image'] === 0 && $clean[0]['mobile_image'] === $image, 'Unsafe URLs/non-image attachments rejected');
    $check(count(mxc_sanitize_home_slides(array_fill(0, 12, ['title' => 'Banner']))) === 10, 'Banner limit enforced');
    wp_set_current_user($admin->ID);
    $_POST = ['mxc_home_slides' => [['title' => 'Unauthorized']]];
    mxc_save_home_page($home);
    $check(mxc_home_slides($home) === $legacy, 'Missing nonce cannot change banners');
    $_POST['mxc_home_slides_nonce'] = 'invalid';
    mxc_save_home_page($home);
    $check(mxc_home_slides($home) === $legacy, 'Invalid nonce cannot change banners');
    $_POST['mxc_home_slides_nonce'] = wp_create_nonce('mxc_home_slides_save');
    $_POST['mxc_home_slides'] = wp_slash([['title' => "Garden's banner", 'enabled' => 1, 'text' => '<p>New copy</p>'], ['title' => 'Hidden', 'enabled' => 0]]);
    wp_set_current_user(0);
    mxc_save_home_page($home);
    $check(mxc_home_slides($home) === $legacy, 'Logged-out save blocked');
    wp_set_current_user($admin->ID);
    $_POST['mxc_home_slides_nonce'] = wp_create_nonce('mxc_home_slides_save');
    mxc_save_home_page($home);
    $saved = mxc_home_slides($home);
    $check($saved[0]['title'] === "Garden's banner" && !$saved[1]['enabled'], 'Page-owned banners save in order with enabled state');
    $_POST = ['mxc_home_slides_nonce' => wp_create_nonce('mxc_home_slides_save')];
    mxc_save_home_page($home);
    $check(mxc_home_slides($home) === [], 'Removing all rows does not resurrect legacy slides');
    $_POST = ['mxc_home_settings_nonce' => wp_create_nonce('mxc_home_settings_save'), 'mxc_settings' => ['tagline' => '<b>New tagline</b>', 'maps_embed' => 'https://example.com/maps/embed', 'hotline' => '0123<script>', 'show_email' => 1]];
    mxc_save_home_page($home);
    $saved_options = get_option('mxc_settings');
    $check($saved_options['tagline'] === 'New tagline' && $saved_options['maps_embed'] === '', 'Page settings sanitized and map allowlist enforced');
    $check(!$saved_options['show_phone'] && !$saved_options['show_zalo'] && $saved_options['show_email'], 'Unchecked contact toggles stay off');
    $check(($saved_options['about_text'] ?? '') === ($options['about_text'] ?? ''), 'Legacy about fallback preserved');
    update_post_meta($home, 'mxc_page_home_hero_caption', '');
    $check(mx_page_value($home, 'home_hero_caption', 'Fallback') === '', 'Clearing home copy is respected');
} finally {
    foreach ($snapshot as $key => $row) {
        if ($row['exists']) { update_post_meta($home, $key, wp_slash($row['value'])); }
        else { delete_post_meta($home, $key); }
    }
    update_option('mxc_settings', $options);
    wp_set_current_user($user);
    $_POST = $original_post;
}
WP_CLI::success($count . ' home editor assertions passed; original data restored.');
