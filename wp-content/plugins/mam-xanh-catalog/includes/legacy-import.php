<?php
if (!defined('ABSPATH')) { exit; }

class MXC_Legacy_Importer {
    private const SOURCE_META = '_mxc_chseeds_source_id';
    private const PENDING_META = '_mxc_chseeds_image_pending';
    private const IMAGE_BYTES = 10 * 1024 * 1024;
    private const CSV_BYTES = 1024 * 1024;
    private const MIMES = ['jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];

    public static function read_csv(string $path, bool $english = false): array {
        $size = filesize($path);
        if (!$size || $size > self::CSV_BYTES || !($file = fopen($path, 'rb'))) {
            throw new RuntimeException(__('File CSV phải có dữ liệu và không quá 1 MB.', 'mam-xanh-catalog'));
        }
        try {
            if (fread($file, 3) !== "\xEF\xBB\xBF") {
                rewind($file);
            }
            $header = fgetcsv($file, 0, ',', '"', '') ?: [];
            $required = $english ? ['link1', 'data1'] : ['link1', 'image1', 'data1'];
            if (array_diff($required, $header) || count($header) !== count(array_unique($header))) {
                throw new RuntimeException($english
                    ? __('CSV tiếng Anh cần có cột link1 và data1.', 'mam-xanh-catalog')
                    : __('CSV cần có ba cột link1, image1 và data1.', 'mam-xanh-catalog'));
            }
            $rows = [];
            $seen = [];
            for ($line = 2; ($columns = fgetcsv($file, 0, ',', '"', '')) !== false; $line++) {
                if ($columns === [null]) {
                    continue;
                }
                if (count($columns) !== count($header)) {
                    throw new RuntimeException(sprintf(__('Sai số cột ở dòng %d.', 'mam-xanh-catalog'), $line));
                }
                $row = array_combine($header, $columns);
                try {
                    $data = self::product_data($row['link1'], $row['data1']);
                } catch (RuntimeException $error) {
                    throw new RuntimeException(sprintf(__('Dòng %1$d: %2$s', 'mam-xanh-catalog'), $line, $error->getMessage()));
                }
                if (isset($seen[$data['id']])) {
                    throw new RuntimeException(sprintf(__('Mã nguồn %1$s bị lặp ở dòng %2$d.', 'mam-xanh-catalog'), $data['id'], $line));
                }
                $seen[$data['id']] = true;
                $rows[] = $data + ['image' => $english ? '' : trim($row['image1'])];
            }
            if (!$rows) {
                throw new RuntimeException(__('CSV chưa có dòng sản phẩm.', 'mam-xanh-catalog'));
            }
            return $rows;
        } finally {
            fclose($file);
        }
    }

    private static function source_path(string $url): string {
        $parts = wp_parse_url(trim($url));
        if (!in_array(strtolower($parts['host'] ?? ''), ['chseeds.vn', 'www.chseeds.vn'], true)
            || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return '';
        }
        return $parts['path'] ?? '';
    }

    private static function product_data(string $link, string $title): array {
        $title = sanitize_text_field($title);
        if ($title === '' || !preg_match('~^/sanpham/([0-9]{1,20})/[^/]+$~D', self::source_path($link), $match)) {
            throw new RuntimeException(__('Cần tên sản phẩm và đường dẫn sản phẩm hợp lệ từ chseeds.vn.', 'mam-xanh-catalog'));
        }
        return ['id' => $match[1], 'link' => trim($link), 'title' => $title];
    }

    public static function image_url(string $url): string {
        $path = self::source_path($url);
        if (!preg_match('~^/sanpham_images/[0-9]+/([^/]+)$~D', $path, $match)) {
            return '';
        }
        $filename = rawurldecode($match[1]);
        if (!preg_match('/\.(jpe?g|png|webp|gif)$/iD', $filename) || strpbrk($filename, "/\\\x00") !== false) {
            return '';
        }
        // Encode the filename once, including spaces and legacy non-ASCII names.
        return strtolower(wp_parse_url($url, PHP_URL_SCHEME)) . '://' . strtolower(wp_parse_url($url, PHP_URL_HOST))
            . dirname($path) . '/' . rawurlencode($filename);
    }

    private static function find_product(string $source_id, string $language = ''): int {
        $ids = get_posts([
            'post_type' => 'seed_product',
            'post_status' => array_values(get_post_stati()),
            'numberposts' => $language === '' ? 1 : -1,
            'fields' => 'ids',
            'lang' => '',
            'meta_key' => self::SOURCE_META,
            'meta_value' => $source_id,
        ]);
        foreach ($ids as $id) {
            if ($language === '' || pll_get_post_language($id) === $language) {
                return (int) $id;
            }
        }
        return 0;
    }

    private static function find_product_by_title_in_category(string $title, int $term_id): int {
        $products = get_posts([
            'post_type' => 'seed_product',
            'post_status' => array_values(get_post_stati()),
            'numberposts' => -1,
            'lang' => '',
            'title' => wp_slash($title),
            'tax_query' => [[
                'taxonomy' => 'seed_category',
                'field' => 'term_id',
                'terms' => [$term_id],
                'include_children' => false,
            ]],
        ]);
        // Keep Vietnamese accents significant even on accent-insensitive database collations.
        $pattern = '~^' . preg_quote($title, '~') . '$~iuD';
        foreach ($products as $product) {
            if (preg_match($pattern, $product->post_title)) {
                return (int) $product->ID;
            }
        }
        return 0;
    }

    private static function category(string $selection, string $name): int {
        if ($selection !== 'new') {
            $term = ctype_digit($selection) && (int) $selection > 0
                ? get_term((int) $selection, 'seed_category')
                : null;
            if (!$term instanceof WP_Term) {
                throw new RuntimeException(__('Hãy chọn một nhóm hạt giống.', 'mam-xanh-catalog'));
            }
            return (int) $term->term_id;
        }
        if (!current_user_can(get_taxonomy('seed_category')->cap->manage_terms)) {
            throw new RuntimeException(__('Bạn không có quyền tạo nhóm hạt giống.', 'mam-xanh-catalog'));
        }
        $name = sanitize_text_field($name);
        if ($name === '') {
            throw new RuntimeException(__('Hãy nhập tên nhóm hạt giống mới.', 'mam-xanh-catalog'));
        }
        $result = wp_insert_term($name, 'seed_category');
        if (is_wp_error($result)) {
            if ($result->get_error_code() === 'term_exists') {
                return (int) $result->get_error_data('term_exists');
            }
            throw new RuntimeException($result->get_error_message());
        }
        return (int) $result['term_id'];
    }

    public static function import_row(string $link, string $title, string $image, ?array $upload, string $category, string $category_name): array {
        $row = self::product_data($link, $title);
        return self::with_import_lock(function () use ($row, $image, $upload, $category, $category_name) {
            return self::save_product($row, $image, $upload, $category, $category_name);
        });
    }

    public static function can_import_english(): bool {
        return function_exists('pll_languages_list')
            && function_exists('pll_save_post_translations')
            && pll_is_translated_post_type('seed_product')
            && !array_diff(['vi', 'en'], pll_languages_list());
    }

    public static function import_english(string $link, string $title): array {
        if (!self::can_import_english()) {
            throw new RuntimeException(__('Hãy bật Polylang cho Hạt giống và cấu hình Tiếng Việt (vi) cùng English (en).', 'mam-xanh-catalog'));
        }
        $row = self::product_data($link, $title);
        return self::with_import_lock(function () use ($row) {
            return self::save_english($row);
        });
    }

    private static function with_import_lock(callable $save): array {
        global $wpdb;
        // Use the same site lock as the demo importer to serialize category creation.
        $lock = 'mxc_demo_' . md5(DB_NAME . ':' . $wpdb->prefix);
        if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $lock)) !== 1) {
            throw new RuntimeException(__('Đang có lượt nhập khác. Hãy thử lại sau.', 'mam-xanh-catalog'));
        }
        try {
            return $save();
        } finally {
            $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
        }
    }

    private static function save_english(array $row): array {
        $source_id = self::find_product($row['id'], 'vi');
        if (!$source_id || get_post_status($source_id) === 'trash') {
            throw new RuntimeException(sprintf(__('Không tìm thấy bản tiếng Việt cho mã %s. Hãy kiểm tra link1 và ngôn ngữ của bản gốc.', 'mam-xanh-catalog'), $row['id']));
        }
        if (!current_user_can('edit_post', $source_id)) {
            throw new RuntimeException(__('Bạn không có quyền chỉnh sửa sản phẩm tiếng Việt này.', 'mam-xanh-catalog'));
        }
        $translations = pll_get_post_translations($source_id);
        if (!empty($translations['en'])) {
            return ['id' => (int) $translations['en'], 'status' => 'skipped_translation'];
        }
        $image_id = get_post_thumbnail_id($source_id);
        if (!$image_id || !wp_attachment_is_image($image_id)) {
            throw new RuntimeException(__('Bản tiếng Việt chưa có ảnh đại diện. Hãy bổ sung ảnh rồi nhập lại dòng này.', 'mam-xanh-catalog'));
        }
        $source_terms = wp_get_object_terms($source_id, 'seed_category', ['fields' => 'ids']);
        if (is_wp_error($source_terms)) {
            throw new RuntimeException($source_terms->get_error_message());
        }
        $english_terms = [];
        foreach ($source_terms as $term_id) {
            $english_term = pll_get_term($term_id, 'en');
            if ($english_term) {
                $english_terms[] = (int) $english_term;
            }
        }

        $id = wp_insert_post(wp_slash([
            'post_type' => 'seed_product',
            'post_status' => 'draft',
            'post_title' => $row['title'],
        ]), true);
        if (is_wp_error($id)) {
            throw new RuntimeException($id->get_error_message());
        }
        try {
            pll_set_post_language($id, 'en');
            if (pll_get_post_language($id) !== 'en') {
                throw new RuntimeException(__('Không gán được ngôn ngữ English trong Polylang.', 'mam-xanh-catalog'));
            }
            $terms = wp_set_object_terms($id, $english_terms, 'seed_category');
            if (is_wp_error($terms)) {
                throw new RuntimeException($terms->get_error_message());
            }
            if (!set_post_thumbnail($id, $image_id)) {
                throw new RuntimeException(__('Không gắn được ảnh đại diện từ bản tiếng Việt.', 'mam-xanh-catalog'));
            }
            $translations['vi'] = $source_id;
            $translations['en'] = $id;
            pll_save_post_translations($translations);
            if (pll_get_post($source_id, 'en') !== $id) {
                throw new RuntimeException(__('Không liên kết được hai bản trong Polylang.', 'mam-xanh-catalog'));
            }
        } catch (RuntimeException $error) {
            wp_delete_post($id, true);
            throw $error;
        }
        return ['id' => $id, 'status' => 'translated'];
    }

    private static function save_product(array $row, string $image, ?array $upload, string $category, string $category_name): array {
        $id = self::find_product($row['id']);
        if ($id && !current_user_can('edit_post', $id)) {
            throw new RuntimeException(__('Bạn không có quyền sửa sản phẩm này.', 'mam-xanh-catalog'));
        }
        $created = !$id;
        if ($created) {
            $term_id = self::category($category, $category_name);
            $duplicate = self::find_product_by_title_in_category($row['title'], $term_id);
            if ($duplicate) {
                return ['id' => $duplicate, 'status' => 'skipped_name'];
            }
            $id = wp_insert_post(wp_slash([
                'post_type' => 'seed_product',
                'post_status' => 'draft',
                'post_title' => $row['title'],
                'meta_input' => [self::SOURCE_META => $row['id'], self::PENDING_META => '1'],
            ]), true);
            if (is_wp_error($id)) {
                throw new RuntimeException($id->get_error_message());
            }
            if (function_exists('pll_languages_list')) {
                $language = pll_get_term_language($term_id);
                if (!$language && in_array('vi', pll_languages_list(), true)) {
                    $language = 'vi';
                    pll_set_term_language($term_id, $language);
                }
                if ($language) {
                    pll_set_post_language($id, $language);
                }
            }
            $terms = wp_set_object_terms($id, [$term_id], 'seed_category');
            if (is_wp_error($terms)) {
                wp_delete_post($id, true);
                throw new RuntimeException($terms->get_error_message());
            }
        }

        if (get_post_status($id) === 'trash' || !get_post_meta($id, self::PENDING_META, true)) {
            return ['id' => $id, 'status' => 'skipped'];
        }
        if (has_post_thumbnail($id)) {
            delete_post_meta($id, self::PENDING_META);
            return ['id' => $id, 'status' => 'skipped'];
        }

        try {
            $attachment = self::import_image($id, get_the_title($id), trim($image), $upload);
            if (!set_post_thumbnail($id, $attachment)) {
                wp_delete_attachment($attachment, true);
                throw new RuntimeException(__('Không gắn được ảnh đại diện.', 'mam-xanh-catalog'));
            }
            delete_post_meta($id, self::PENDING_META);
            return ['id' => $id, 'status' => $created ? 'created' : 'repaired'];
        } catch (RuntimeException $error) {
            return ['id' => $id, 'status' => 'missing', 'message' => $error->getMessage()];
        }
    }

    private static function import_image(int $id, string $title, string $url, ?array $upload): int {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $options = ['test_form' => false, 'mimes' => self::MIMES];
        if ($upload !== null) {
            $file = $upload;
            $local = true;
        } else {
            $file = self::download_image($url);
            $local = false;
        }
        try {
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_file($file['tmp_name'])
                || filesize($file['tmp_name']) > self::IMAGE_BYTES) {
                throw new RuntimeException(__('Không đọc được ảnh hoặc ảnh vượt quá 10 MB.', 'mam-xanh-catalog'));
            }
            if (!in_array(wp_get_image_mime($file['tmp_name']), self::MIMES, true)) {
                throw new RuntimeException(__('Ảnh phải là JPEG, PNG, WebP hoặc GIF hợp lệ.', 'mam-xanh-catalog'));
            }
            if ($local) {
                $attachment = media_handle_upload('mxc_image', $id, ['post_title' => $title], $options);
            } else {
                $attachment = media_handle_sideload($file, $id, $title);
            }
            if (is_wp_error($attachment)) {
                throw new RuntimeException($attachment->get_error_message());
            }
            update_post_meta($attachment, '_wp_attachment_image_alt', wp_slash($title));
            return $attachment;
        } finally {
            if (!$local && is_file($file['tmp_name'])) {
                unlink($file['tmp_name']);
            }
        }
    }

    private static function download_image(string $url): array {
        $url = self::image_url($url);
        if ($url === '') {
            throw new RuntimeException(__('Thiếu URL ảnh hợp lệ từ chseeds.vn. Hãy chọn ảnh từ máy.', 'mam-xanh-catalog'));
        }
        $filename = rawurldecode(basename(wp_parse_url($url, PHP_URL_PATH)));
        $temp = wp_tempnam($filename);
        if (!$temp) {
            throw new RuntimeException(__('Không tạo được file ảnh tạm.', 'mam-xanh-catalog'));
        }
        $downloaded = false;
        try {
            for ($attempt = 0; $attempt < 3; $attempt++) {
                $response = wp_safe_remote_get($url, [
                    'timeout' => 8,
                    'redirection' => 0,
                    'stream' => true,
                    'filename' => $temp,
                    'limit_response_size' => self::IMAGE_BYTES + 1,
                ]);
                if (is_wp_error($response)) {
                    throw new RuntimeException($response->get_error_message());
                }
                $code = (int) wp_remote_retrieve_response_code($response);
                if ($code === 200) {
                    $downloaded = true;
                    return ['name' => $filename, 'tmp_name' => $temp];
                }
                $location = wp_remote_retrieve_header($response, 'location');
                if (!in_array($code, [301, 302, 303, 307, 308], true) || !is_string($location) || $location === '') {
                    throw new RuntimeException(sprintf(__('Máy chủ ảnh trả về HTTP %d.', 'mam-xanh-catalog'), $code));
                }
                $url = self::image_url(WP_Http::make_absolute_url($location, $url));
                if ($url === '') {
                    break;
                }
            }
            throw new RuntimeException(__('Không theo được chuyển hướng của ảnh nguồn.', 'mam-xanh-catalog'));
        } finally {
            if (!$downloaded && is_file($temp)) {
                unlink($temp);
            }
        }
    }
}
