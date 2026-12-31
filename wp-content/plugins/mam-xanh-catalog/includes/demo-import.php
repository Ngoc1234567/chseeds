<?php
if (!defined('ABSPATH')) { exit; }
/** Imports only missing demo records. Existing content, including previously imported content, is never overwritten. */
class MXC_Demo_Importer {
    private array $images = [];
    private int $created = 0;
    private int $skipped = 0;
    private bool $dry = false;
    private function fail_if_error($result) { if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); } return $result; }
    private function existing($type, $slug) { return get_page_by_path($slug, OBJECT, $type); }
    private function image($filename, $alt) {
        if ($this->dry) { return 0; }
        if (isset($this->images[$filename])) { return $this->images[$filename]; }
        $existing = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'meta_key' => '_mxc_demo_asset', 'meta_value' => $filename]);
        if ($existing) { return $this->images[$filename] = $existing[0]->ID; }
        require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
        $source = MXC_PATH . 'data/images/' . basename($filename);
        if (!is_file($source)) { throw new RuntimeException('Missing bundled demo asset: ' . $filename); }
        $temporary = wp_tempnam($filename);
        if (!$temporary || !copy($source, $temporary)) { throw new RuntimeException('Cannot prepare image: ' . $filename); }
        $id = media_handle_sideload(['name' => basename($filename), 'tmp_name' => $temporary], 0, $alt);
        if (is_wp_error($id)) { @unlink($temporary); throw new RuntimeException($id->get_error_message()); }
        update_post_meta($id, '_mxc_demo', 'v1'); update_post_meta($id, '_mxc_demo_asset', $filename); update_post_meta($id, '_wp_attachment_image_alt', $alt);
        return $this->images[$filename] = $id;
    }
    private function insert($type, $slug, $title, $content, $extra = []) {
        if ($post = $this->existing($type, $slug)) { $this->skipped++; return [$post->ID, false]; }
        $this->created++;
        if ($this->dry) { return [0, true]; }
        $id = $this->fail_if_error(wp_insert_post(array_merge(['post_type' => $type, 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish'], $extra), true));
        update_post_meta($id, '_mxc_demo', 'v1');
        return [$id, true];
    }
    public function run(bool $dry = false): array {
        $this->dry = $dry;
        if (!$dry && wp_get_environment_type() === 'production') {
            throw new RuntimeException(__('Chỉ có thể nhập dữ liệu mẫu trên môi trường local hoặc staging.', 'mam-xanh-catalog'));
        }
        if ($dry) {
            return $this->import_records();
        }

        // Serialize imports from both the admin screen and WP-CLI for this site.
        global $wpdb;
        $lock = 'mxc_demo_' . md5(DB_NAME . ':' . $wpdb->prefix);
        if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $lock)) !== 1) {
            throw new RuntimeException(__('Đang có lượt nhập khác. Hãy thử lại sau.', 'mam-xanh-catalog'));
        }
        try {
            return $this->import_records();
        } finally {
            $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
        }
    }

    private function import_records(): array {
        $data = json_decode(file_get_contents(MXC_PATH . 'data/demo-products.json'), true, 512, JSON_THROW_ON_ERROR);
        if (count($data['products']) !== 55 || count($data['categories']) !== 6) { throw new RuntimeException('Invalid fixture counts.'); }
        $terms = [];
        foreach ($data['categories'] as $index => $category) {
            $term = get_term_by('slug', $category['slug'], 'seed_category');
            if ($term) { $terms[$category['slug']] = $term->term_id; $this->skipped++; continue; }
            $this->created++;
            if ($this->dry) { $terms[$category['slug']] = 0; continue; }
            $image = $this->image($category['image'], 'DEMO — minh họa nhóm ' . $category['name']);
            $result = $this->fail_if_error(wp_insert_term($category['name'], 'seed_category', ['slug' => $category['slug'], 'description' => $category['description']]));
            $id = $result['term_id']; $terms[$category['slug']] = $id;
            update_term_meta($id, '_mxc_demo', 'v1'); update_term_meta($id, 'display_order', $index + 1); update_term_meta($id, 'image_id', $image);
        }
        foreach ($data['products'] as $index => $product) {
            $image = !$this->dry && !$this->existing('seed_product', $product['slug'])
                ? $this->image($product['image'], 'DEMO — ' . $product['title'] . ', minh họa nhóm cây')
                : 0;
            [$id, $new] = $this->insert('seed_product', $product['slug'], $product['title'], '<!-- wp:paragraph --><p>Sản phẩm mẫu để tham khảo bố cục danh mục. Hình minh họa chung cho nhóm cây, không phải ảnh giống hoặc bao bì thực tế.</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">Thông tin gieo trồng</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Cần bổ sung mùa vụ, điều kiện gieo trồng và hướng dẫn đã được xác thực cho từng giống trước khi xuất bản chính thức.</p><!-- /wp:paragraph -->', ['menu_order' => $index, 'post_excerpt' => 'Dữ liệu DEMO — tên cây phổ thông, chưa phải thông tin cung ứng chính thức.']);
            if (!$new || $this->dry) { continue; }
            $this->fail_if_error(wp_set_object_terms($id, [(int) $terms[$product['category']]], 'seed_category'));
            foreach (['product_price' => 'Liên hệ', 'minimum_order' => 'Liên hệ', 'is_featured' => $index % 9 === 0 ? 1 : 0] as $key => $value) { update_post_meta($id, $key, $value); }
            set_post_thumbnail($id, $image);
        }
        [$home, $new_home] = $this->insert('page', 'trang-chu', 'Trang chủ', '');
        $about_image = !$this->dry && !$this->existing('page', 'gioi-thieu')
            ? $this->image('about.jpg', 'DEMO — minh họa khu vườn Mầm Xanh')
            : 0;
        [$about, $new_about] = $this->insert('page', 'gioi-thieu', 'Gieo một hạt nhỏ, nuôi một niềm vui', '<!-- wp:paragraph --><p>Mầm Xanh là thương hiệu giả lập cho bản demo website hạt giống. Chúng tôi lấy cảm hứng từ những khu vườn nhỏ, bữa cơm nhà và niềm vui khi nhìn một hạt giống nảy mầm.</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">Một góc vườn cho riêng bạn</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Khám phá sáu nhóm: rau mầm, rau gia vị, rau ăn lá, rau ăn củ, rau ăn quả và hoa. Danh mục này sử dụng tên cây phổ thông và hình minh họa tự tạo.</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">Cùng viết tiếp câu chuyện xanh</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Đây là nội dung mẫu. Chủ doanh nghiệp cần bổ sung câu chuyện, hình ảnh và dịch vụ đã xác thực trước khi đưa website vào sử dụng chính thức.</p><!-- /wp:paragraph -->');
        [$contact, $new_contact] = $this->insert('page', 'lien-he', 'Kết nối một mùa xanh', '<!-- wp:paragraph --><p>Bạn đang tìm hạt giống cho khu vườn của mình? Thông tin liên hệ chính thức sẽ được cập nhật sau khi xác nhận.</p><!-- /wp:paragraph -->');
        if (!$this->dry) {
            if ($new_about) { update_post_meta($about, '_wp_page_template', 'page-about.php'); set_post_thumbnail($about, $about_image); }
            if ($new_contact) { update_post_meta($contact, '_wp_page_template', 'page-contact.php'); }
            // Configure the home only when the existing site has no front page selection.
            if (!get_option('page_on_front') && $new_home) { update_option('show_on_front', 'page'); update_option('page_on_front', $home); }
        }
        $slide_titles = ['Vườn xanh mỗi ngày', 'Khám phá hạt giống rau', 'Gieo trồng theo mùa'];
        $slide_texts = ['Bắt đầu từ một hạt giống nhỏ. Mang thiên nhiên đến gần hơn, từ góc ban công đến khu vườn của bạn.', 'Rau mầm, rau thơm và những mùa rau quen thuộc. Chọn cảm hứng xanh cho khu vườn của riêng mình.', 'Mỗi mùa là một khởi đầu mới. Tìm hiểu nhóm hạt giống phù hợp trước khi gieo trồng.'];
        foreach ($slide_titles as $i => $title) {
            $slug = 'demo-banner-' . ($i + 1);
            $image = !$this->dry && !$this->existing('seed_slide', $slug)
                ? $this->image('hero-' . ($i + 1) . '.jpg', 'DEMO — minh họa vườn rau nguyên bản')
                : 0;
            [$id, $new] = $this->insert('seed_slide', $slug, $title, '<p>' . esc_html($slide_texts[$i]) . '</p>', ['menu_order' => $i]);
            if ($new && !$this->dry) {
                set_post_thumbnail($id, $image);
                foreach (['cta_label' => 'Khám phá hạt giống', 'cta_url' => get_post_type_archive_link('seed_product'), 'eyebrow' => 'GIEO MẦM XANH · NUÔI DƯỠNG CUỘC SỐNG', 'enabled' => '1'] as $key => $value) { update_post_meta($id, $key, $value); }
            }
        }
        if (!$this->dry && get_option('mxc_settings', null) === null) {
            $sections = [];
            foreach ($data['categories'] as $i => $category) { $sections[$terms[$category['slug']]] = ['enabled' => true, 'limit' => $i === 0 ? 4 : 8, 'order' => $i + 1]; }
            add_option('mxc_settings', [
                'brand' => 'Mầm Xanh', 'tagline' => 'Chuyên cung cấp hạt giống cây trồng đảm bảo chất lượng cao, giá thành hợp lý!', 'footer_intro' => 'Website mẫu giới thiệu hạt giống và cảm hứng gieo trồng. Nội dung cần được xác thực trước khi sử dụng chính thức.',
                'about_title' => 'Từ một hạt giống, đến ngàn điều xanh', 'about_text' => 'Một góc ban công, một mảnh vườn nhỏ, hay đơn giản là niềm vui tự tay gieo trồng. Mầm Xanh mang đến một không gian để bạn khám phá hạt giống và bắt đầu câu chuyện xanh của riêng mình.\n\nNội dung giới thiệu mẫu — hãy thay bằng câu chuyện thật của doanh nghiệp.', 'about_image' => $this->image('about.jpg', 'DEMO — minh họa khu vườn Mầm Xanh'),
                'banner_title' => 'Gieo hôm nay, xanh ngày mai.', 'banner_text' => 'Để mỗi góc nhỏ đều có thể trở thành một khu vườn của riêng bạn.', 'banner_label' => 'Tìm cảm hứng gieo trồng', 'banner_url' => get_permalink($about), 'banner_image' => $this->image('hero-2.jpg', 'DEMO — khu vườn minh họa'),
                'per_page' => 12, 'sections' => $sections, 'show_phone' => false, 'show_zalo' => false, 'show_email' => false,
                'benefits' => [
                    ['icon' => 'leaf', 'title' => 'Chọn giống phù hợp', 'text' => 'Tìm hiểu loại cây cho không gian và mùa vụ.'],
                    ['icon' => 'chat', 'title' => 'Tư vấn gieo trồng', 'text' => 'Thông tin dịch vụ mẫu, cần được xác thực.'],
                    ['icon' => 'seed', 'title' => 'Kết nối cung ứng', 'text' => 'Trao đổi nhu cầu và quy cách trước khi chọn.'],
                    ['icon' => 'truck', 'title' => 'Trao đổi giao nhận', 'text' => 'Thống nhất phương án cho từng nhu cầu.'],
                ],
            ]);
        }
        if (!$this->dry) {
            $locations = get_theme_mod('nav_menu_locations', []);
            foreach (['primary' => 'Mầm Xanh — chính', 'footer' => 'Mầm Xanh — chân trang'] as $location => $name) {
                if (!empty($locations[$location])) { continue; }
                $menu = wp_get_nav_menu_object($name);
                // Do not repopulate a menu someone has edited or removed items from.
                if (!$menu) {
                    $menu_id = $this->fail_if_error(wp_create_nav_menu($name));
                    $this->fail_if_error(wp_update_nav_menu_item($menu_id, 0, ['menu-item-title' => 'Trang chủ', 'menu-item-object' => 'page', 'menu-item-object-id' => $home, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish']));
                    $this->fail_if_error(wp_update_nav_menu_item($menu_id, 0, ['menu-item-title' => 'Giới thiệu', 'menu-item-object' => 'page', 'menu-item-object-id' => $about, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish']));
                    $parent = $this->fail_if_error(wp_update_nav_menu_item($menu_id, 0, ['menu-item-title' => 'Hạt giống cây trồng', 'menu-item-object' => 'seed_product', 'menu-item-type' => 'post_type_archive', 'menu-item-status' => 'publish']));
                    if ($location === 'primary') { foreach ($data['categories'] as $category) { $this->fail_if_error(wp_update_nav_menu_item($menu_id, 0, ['menu-item-title' => $category['name'], 'menu-item-object' => 'seed_category', 'menu-item-object-id' => $terms[$category['slug']], 'menu-item-type' => 'taxonomy', 'menu-item-parent-id' => $parent, 'menu-item-status' => 'publish'])); } }
                    $this->fail_if_error(wp_update_nav_menu_item($menu_id, 0, ['menu-item-title' => 'Liên hệ', 'menu-item-object' => 'page', 'menu-item-object-id' => $contact, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish']));
                } else { $menu_id = $menu->term_id; }
                $locations[$location] = $menu_id;
            }
            set_theme_mod('nav_menu_locations', $locations);
        }
        return ['created' => $this->created, 'skipped' => $this->skipped];
    }
}

if (defined('WP_CLI') && WP_CLI) {
    class MXC_Demo_Command {
        /**
         * Create a Vietnamese demo catalogue on a local/staging site.
         *
         * @subcommand import-demo
         *
         * ## OPTIONS
         * [--dry-run]
         * : Show missing/existing counts without writing any data.
         * [--yes]
         * : Confirm importing demo content.
         *
         * ## EXAMPLES
         *     wp seed-catalog import-demo --dry-run
         *     wp seed-catalog import-demo --yes
         */
        public function import_demo($args, $assoc) {
            $dry = isset($assoc['dry-run']);
            if (!$dry) {
                WP_CLI::confirm('Create demo data on this local/staging site? Existing records and site settings will be preserved.', $assoc);
            }
            try {
                $result = (new MXC_Demo_Importer())->run($dry);
            } catch (RuntimeException | JsonException $error) {
                WP_CLI::error($error->getMessage());
                return;
            }
            WP_CLI::success(($dry ? 'DRY RUN — ' : '') . "Missing/created: {$result['created']}; existing/skipped: {$result['skipped']}. Existing content preserved. Assets/options/menus excluded from record counts.");
        }
    }
    WP_CLI::add_command('seed-catalog', 'MXC_Demo_Command');
}
