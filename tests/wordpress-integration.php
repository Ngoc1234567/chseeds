<?php
/** Run only on an isolated demo site: wp eval-file tests/wordpress-integration.php */
if (!defined('ABSPATH') || !defined('WP_CLI')) { exit(1); }
if (!in_array(wp_get_environment_type(), ['local', 'development', 'staging'], true)) { WP_CLI::error('Tests require an isolated local/staging site.'); }
$passed = 0;
$check = function ($condition, $message) use (&$passed) { if (!$condition) { WP_CLI::error('FAIL: ' . $message); } $passed++; WP_CLI::log('PASS: ' . $message); };
$products = get_posts(['post_type' => 'seed_product', 'post_status' => 'publish', 'numberposts' => 60, 'meta_key' => '_mxc_demo', 'meta_value' => 'v1']);
$check(count($products) === 55, '55 published demo products');
$expected = ['rau-mam' => 6, 'rau-gia-vi' => 9, 'rau-an-la' => 12, 'rau-an-cu' => 8, 'rau-an-qua' => 12, 'hat-giong-hoa' => 8];
foreach ($expected as $slug => $count) { $term = get_term_by('slug', $slug, 'seed_category'); $check($term && (int) $term->count === $count && wp_attachment_is_image(get_term_meta($term->term_id, 'image_id', true)), 'Category count and attachment: ' . $slug); }
foreach ($products as $product) { $check(has_post_thumbnail($product) && get_post_meta($product->ID, 'product_price', true) === 'Liên hệ' && count(wp_get_object_terms($product->ID, 'seed_category')) === 1, 'Image, price, category: ' . $product->post_name); }
$check(count(get_posts(['post_type' => 'seed_slide', 'numberposts' => 10, 'post_status' => 'publish'])) === 3, 'Three published slides');
$check((bool) get_option('page_on_front'), 'Static home configured');
$check(has_nav_menu('primary') && has_nav_menu('footer'), 'Native primary and footer menus configured');
$check(mxc_allowed_map_url('https://www.google.com/maps/embed?pb=test') !== '', 'Allowed Google Maps embed');
foreach (['javascript:alert(1)', 'https://www.google.com.evil.test/maps/embed', 'https://evil.test/maps/embed', 'https://www.google.com/search?q=test'] as $bad) { $check(mxc_allowed_map_url($bad) === '', 'Reject unsafe map URL'); }
$check(mxc_attachment_ids([0, -1, 987654, $products[0]->ID, get_post_thumbnail_id($products[0])]) === [get_post_thumbnail_id($products[0])], 'Gallery accepts only image attachment IDs');
$options = mxc_sanitize_settings(['brand' => '<script>alert(1)</script>Mầm Xanh', 'hotline' => 'javascript:bad', 'email' => 'bad', 'maps_embed' => 'https://evil.test', 'per_page' => 500, 'benefits' => [['icon' => '<script>']]]);
$check(!str_contains($options['brand'], '<') && $options['email'] === '' && $options['hotline'] === '' && $options['maps_embed'] === '' && $options['per_page'] === 48 && $options['benefits'][0]['icon'] === 'leaf', 'Settings sanitation, URL validation and limits');
$target = $products[0]->ID; $previous = get_post_meta($target, 'product_price', true); $original_user = get_current_user_id();
$_POST = ['mxc_product' => ['product_price' => 'UNAUTHORIZED']]; wp_set_current_user(0); do_action('save_post_seed_product', $target);
$check(get_post_meta($target, 'product_price', true) === $previous, 'Unauthenticated metadata write rejected');
$admins = get_users(['role' => 'administrator', 'number' => 1]); wp_set_current_user($admins[0]->ID); do_action('save_post_seed_product', $target);
$check(get_post_meta($target, 'product_price', true) === $previous, 'Admin metadata write without nonce rejected');
$_POST['mxc_product_nonce'] = 'invalid'; do_action('save_post_seed_product', $target);
$check(get_post_meta($target, 'product_price', true) === $previous, 'Invalid nonce rejected');
$_POST = ['mxc_product_nonce' => wp_create_nonce('mxc_product_save'), 'mxc_product' => ['product_price' => '<b>TEST</b>', 'gallery_ids' => '987654']];
$fixture = wp_insert_post(['post_type' => 'seed_product', 'post_status' => 'draft', 'post_title' => 'Temporary test fixture']);
$check(get_post_meta($fixture, 'product_price', true) === 'TEST' && get_post_meta($fixture, 'gallery_ids', true) === [], 'Authorized nonce write sanitizes metadata');
$_POST = []; wp_delete_post($fixture, true); wp_set_current_user($original_user);
$featured = mx_featured_query(['posts_per_page' => 8]);
$check($featured->post_count === 8 && (bool) get_post_meta($featured->posts[0]->ID, 'is_featured', true), 'Featured products sorted first'); wp_reset_postdata();
$related = mx_featured_query(['posts_per_page' => 8, 'post__not_in' => [$target], 'tax_query' => [['taxonomy' => 'seed_category', 'terms' => wp_get_object_terms($target, 'seed_category', ['fields' => 'ids'])]]]);
$check(!in_array($target, wp_list_pluck($related->posts, 'ID'), true), 'Related query excludes current product'); wp_reset_postdata();
WP_CLI::success("{$passed} integration checks passed.");
