<?php
/**
 * Plugin Name: Mầm Xanh Catalogue
 * Description: Danh mục hạt giống, thiết lập website và dữ liệu mẫu qua WordPress Admin hoặc WP-CLI.
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 8.0
 * Text Domain: mam-xanh-catalog
 */
if (!defined('ABSPATH')) { exit; }
define('MXC_PATH', plugin_dir_path(__FILE__));
define('MXC_URL', plugin_dir_url(__FILE__));
foreach (['post-types', 'settings', 'meta-boxes', 'acf-fields', 'acf-pages', 'home-editor', 'demo-import', 'admin-import', 'legacy-import', 'admin-legacy-import'] as $module) { require_once MXC_PATH . 'includes/' . $module . '.php'; }
register_activation_hook(__FILE__, function () { mxc_register_types(); flush_rewrite_rules(); });
register_deactivation_hook(__FILE__, function () { unregister_post_type('seed_product'); unregister_post_type('seed_slide'); unregister_taxonomy('seed_category'); flush_rewrite_rules(); });
add_action('init', function () { load_plugin_textdomain('mam-xanh-catalog', false, dirname(plugin_basename(__FILE__)) . '/languages'); });
