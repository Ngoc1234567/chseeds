<?php
if (!defined('ABSPATH')) { exit; }

add_action('admin_menu', function () {
    $hook = add_submenu_page(
        'edit.php?post_type=seed_product',
        __('Nhập CSV Chseeds', 'mam-xanh-catalog'),
        __('Nhập CSV Chseeds', 'mam-xanh-catalog'),
        'manage_options',
        'mxc-legacy-import',
        'mxc_render_legacy_import'
    );
    if ($hook) {
        add_action('load-' . $hook, function () {
            wp_enqueue_script('mxc-legacy-import', MXC_URL . 'assets/legacy-import.js', [], '1.2.0', true);
        });
    }
});

function mxc_can_import_legacy(): bool {
    return current_user_can('manage_options') && current_user_can('edit_posts') && current_user_can('upload_files');
}

add_action('wp_ajax_mxc_import_legacy_row', function () {
    if (!mxc_can_import_legacy()) {
        wp_send_json_error(['message' => __('Bạn không có quyền nhập sản phẩm và ảnh.', 'mam-xanh-catalog')], 403);
    }
    check_ajax_referer('mxc_import_legacy_row');
    foreach (['link', 'title'] as $field) {
        if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
            wp_send_json_error(['message' => __('Thiếu dữ liệu sản phẩm.', 'mam-xanh-catalog')], 400);
        }
    }
    $english = ($_POST['mode'] ?? '') === 'english';
    $link = wp_unslash($_POST['link']);
    $title = wp_unslash($_POST['title']);
    try {
        if ($english) {
            $result = MXC_Legacy_Importer::import_english($link, $title);
        } else {
            if (!isset($_POST['category']) || !is_string($_POST['category']) || $_POST['category'] === '') {
                throw new RuntimeException(__('Hãy chọn một nhóm hạt giống.', 'mam-xanh-catalog'));
            }
            $result = MXC_Legacy_Importer::import_row(
                $link, $title,
                is_string($_POST['image'] ?? null) ? wp_unslash($_POST['image']) : '',
                $_FILES['mxc_image'] ?? null,
                wp_unslash($_POST['category']),
                is_string($_POST['category_name'] ?? null) ? wp_unslash($_POST['category_name']) : ''
            );
        }
        $result['edit'] = get_edit_post_link($result['id'], 'raw');
        wp_send_json_success($result);
    } catch (RuntimeException $error) {
        wp_send_json_error(['message' => $error->getMessage()], 400);
    }
});

function mxc_render_legacy_import(): void {
    if (!mxc_can_import_legacy()) {
        wp_die(esc_html__('Bạn không có quyền nhập sản phẩm và ảnh.', 'mam-xanh-catalog'), '', ['response' => 403]);
    }
    $rows = [];
    $error_message = '';
    $can_import_english = MXC_Legacy_Importer::can_import_english();
    $english = false;
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        check_admin_referer('mxc_preview_legacy_csv');
        $file = $_FILES['mxc_csv'] ?? [];
        $english = ($_POST['mode'] ?? '') === 'english';
        try {
            if ($english && !$can_import_english) {
                throw new RuntimeException(__('Hãy bật Polylang cho Hạt giống và cấu hình Tiếng Việt (vi) cùng English (en).', 'mam-xanh-catalog'));
            }
            if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                throw new RuntimeException(__('Không tải được file CSV. Hãy chọn lại file.', 'mam-xanh-catalog'));
            }
            $rows = MXC_Legacy_Importer::read_csv($file['tmp_name'], $english);
        } catch (RuntimeException $error) {
            $error_message = $error->getMessage();
        }
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Nhập CSV Chseeds', 'mam-xanh-catalog'); ?></h1>
        <p><?php esc_html_e('Sản phẩm mới được lưu dưới dạng bản nháp trong nhóm hạt giống đã chọn.', 'mam-xanh-catalog'); ?></p>
        <?php if ($error_message !== '') : ?>
            <div class="notice notice-error"><p><?php echo esc_html($error_message); ?></p></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" id="mxc-legacy-preview">
            <?php wp_nonce_field('mxc_preview_legacy_csv'); ?>
            <label for="mxc_csv"><?php esc_html_e('File CSV Chseeds', 'mam-xanh-catalog'); ?></label>
            <input type="file" id="mxc_csv" name="mxc_csv" accept=".csv,text/csv" required>
            <button class="button" type="submit" name="mode" value="product"><?php esc_html_e('Xem trước sản phẩm', 'mam-xanh-catalog'); ?></button>
            <button class="button" type="submit" name="mode" value="english" <?php disabled(!$can_import_english); ?>><?php esc_html_e('Xem trước bản tiếng Anh', 'mam-xanh-catalog'); ?></button>
            <?php if (!$can_import_english) : ?>
                <p><?php esc_html_e('Để nhập bản tiếng Anh, bật Polylang cho Hạt giống và thêm Tiếng Việt (vi) cùng English (en).', 'mam-xanh-catalog'); ?></p>
            <?php endif; ?>
        </form>
        <?php if ($rows) :
            if (!$english) {
                $categories = get_terms(['taxonomy' => 'seed_category', 'hide_empty' => false, 'lang' => '']);
                $can_create_category = current_user_can(get_taxonomy('seed_category')->cap->manage_terms);
            }
            ?>
            <h2><?php echo esc_html(sprintf($english ? __('Xem trước %d bản tiếng Anh', 'mam-xanh-catalog') : __('Xem trước %d sản phẩm', 'mam-xanh-catalog'), count($rows))); ?></h2>
            <p><?php if ($english) {
                esc_html_e('Mỗi bản nháp English được liên kết theo mã trong link1 và dùng lại ảnh đại diện của bản tiếng Việt. Nhóm tiếng Anh được lấy từ bản dịch của nhóm tiếng Việt nếu có.', 'mam-xanh-catalog');
            } else {
                esc_html_e('Ảnh đại diện được tải từ URL trong CSV. Chọn ảnh từ máy ở dòng tương ứng nếu muốn dùng ảnh khác hoặc nhập lại dòng bị lỗi.', 'mam-xanh-catalog');
            } ?></p>
            <div id="mxc-legacy-import" data-mode="<?php echo $english ? 'english' : 'product'; ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('mxc_import_legacy_row')); ?>">
                <?php if (!$english) : ?>
                <p>
                    <label for="mxc-legacy-category"><?php esc_html_e('Nhóm hạt giống cho file này', 'mam-xanh-catalog'); ?></label>
                    <select id="mxc-legacy-category" required>
                        <option value=""><?php esc_html_e('Chọn nhóm hạt giống', 'mam-xanh-catalog'); ?></option>
                        <?php foreach (is_wp_error($categories) ? [] : $categories as $category) :
                            $name = $category->parent
                                ? get_term_parents_list($category->term_id, 'seed_category', ['link' => false, 'separator' => ' / '])
                                : $category->name;
                            ?>
                            <option value="<?php echo esc_attr($category->term_id); ?>"><?php echo esc_html(is_wp_error($name) ? $category->name : rtrim($name, ' /')); ?></option>
                        <?php endforeach; ?>
                        <?php if ($can_create_category) : ?>
                            <option value="new"><?php esc_html_e('Tạo nhóm mới', 'mam-xanh-catalog'); ?></option>
                        <?php endif; ?>
                    </select>
                </p>
                <p id="mxc-legacy-new-category" hidden>
                    <label for="mxc-legacy-category-name"><?php esc_html_e('Tên nhóm mới', 'mam-xanh-catalog'); ?></label>
                    <input type="text" id="mxc-legacy-category-name" class="regular-text" maxlength="200">
                </p>
                <?php endif; ?>
                <p>
                    <button type="button" class="button button-primary" disabled><?php esc_html_e('Nhập các dòng đã chọn', 'mam-xanh-catalog'); ?></button>
                    <span role="status"></span>
                </p>
                <table class="widefat striped">
                    <thead><tr>
                        <th scope="col"><?php esc_html_e('Chọn', 'mam-xanh-catalog'); ?></th>
                        <th scope="col"><?php esc_html_e('Sản phẩm', 'mam-xanh-catalog'); ?></th>
                        <?php if (!$english) : ?>
                            <th scope="col"><?php esc_html_e('Ảnh từ máy (tùy chọn)', 'mam-xanh-catalog'); ?></th>
                        <?php endif; ?>
                        <th scope="col"><?php esc_html_e('Kết quả', 'mam-xanh-catalog'); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row) : ?>
                        <tr data-link="<?php echo esc_attr($row['link']); ?>" data-title="<?php echo esc_attr($row['title']); ?>" data-image="<?php echo esc_attr(MXC_Legacy_Importer::image_url($row['image'])); ?>">
                            <td><input type="checkbox" checked aria-label="<?php echo esc_attr(sprintf(__('Chọn mã %s', 'mam-xanh-catalog'), $row['id'])); ?>"></td>
                            <td><?php echo esc_html($row['title']); ?> <small>(<?php echo esc_html($row['id']); ?>)</small></td>
                            <?php if (!$english) : ?>
                                <td><input type="file" accept="image/jpeg,image/png,image/webp,image/gif" aria-label="<?php echo esc_attr(sprintf(__('Ảnh cho mã %s', 'mam-xanh-catalog'), $row['id'])); ?>"></td>
                            <?php endif; ?>
                            <td class="mxc-legacy-result"></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php
            wp_localize_script('mxc-legacy-import', 'mxcLegacyLabels', [
                'running' => __('Đang nhập %1$d/%2$d. Giữ trang này mở.', 'mam-xanh-catalog'),
                'done' => __('Đã xử lý %1$d dòng, %2$d dòng cần kiểm tra.', 'mam-xanh-catalog'),
                'created' => __('Đã tạo bản nháp và gắn ảnh', 'mam-xanh-catalog'),
                'repaired' => __('Đã bổ sung ảnh', 'mam-xanh-catalog'),
                'skipped' => __('Sản phẩm đã có', 'mam-xanh-catalog'),
                'skipped_name' => __('Bỏ qua vì trùng tên trong cùng nhóm hạt giống', 'mam-xanh-catalog'),
                'translated' => __('Đã liên kết bản nháp English và dùng lại ảnh', 'mam-xanh-catalog'),
                'skipped_translation' => __('Đã có bản English trong Polylang', 'mam-xanh-catalog'),
                'missing' => __('Sản phẩm đang thiếu ảnh', 'mam-xanh-catalog'),
                'failed' => __('Không nhập được dòng này', 'mam-xanh-catalog'),
            ]);
            ?>
        <?php endif; ?>
    </div>
    <?php
}
