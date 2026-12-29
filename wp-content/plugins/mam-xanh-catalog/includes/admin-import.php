<?php
if (!defined('ABSPATH')) { exit; }

add_action('admin_menu', function () {
    $hook = add_submenu_page(
        'edit.php?post_type=seed_product',
        __('Nhập dữ liệu mẫu', 'mam-xanh-catalog'),
        __('Nhập dữ liệu mẫu', 'mam-xanh-catalog'),
        'manage_options',
        'mxc-demo-import',
        'mxc_render_demo_import'
    );
    if ($hook) {
        add_action('load-' . $hook, 'mxc_handle_demo_import');
    }
});

function mxc_handle_demo_import(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Bạn không có quyền nhập dữ liệu mẫu.', 'mam-xanh-catalog'), '', ['response' => 403]);
    }
    check_admin_referer('mxc_demo_import');
    $mode = $_POST['mxc_import_mode'] ?? '';
    if (!is_string($mode) || !in_array($mode, ['preview', 'import'], true)) {
        wp_die(esc_html__('Thao tác không hợp lệ.', 'mam-xanh-catalog'), '', ['response' => 400]);
    }

    $preview = $mode === 'preview';
    try {
        $result = (new MXC_Demo_Importer())->run($preview);
        $message = $preview
            ? __('Có %1$d mục chưa có và %2$d mục đã có. Chưa lưu thay đổi.', 'mam-xanh-catalog')
            : __('Đã thêm %1$d mục và giữ nguyên %2$d mục đã có.', 'mam-xanh-catalog');
        add_settings_error('mxc_demo_import', 'mxc_import_result', sprintf($message, $result['created'], $result['skipped']), $preview ? 'info' : 'success');
    } catch (RuntimeException | JsonException $error) {
        add_settings_error('mxc_demo_import', 'mxc_import_error', esc_html($error->getMessage()));
    }
}

function mxc_render_demo_import(): void {
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Nhập dữ liệu mẫu', 'mam-xanh-catalog'); ?></h1>
        <?php settings_errors('mxc_demo_import'); ?>
        <p><?php esc_html_e('Bộ mẫu Mầm Xanh gồm 55 sản phẩm, 6 nhóm hạt giống, 3 trang và 3 banner. Mục đã có được giữ nguyên khi nhập lại.', 'mam-xanh-catalog'); ?></p>
        <p><a href="<?php echo esc_url(admin_url('post-new.php?post_type=seed_product')); ?>"><?php esc_html_e('Thêm sản phẩm thủ công', 'mam-xanh-catalog'); ?></a></p>
        <form method="post">
            <?php wp_nonce_field('mxc_demo_import'); ?>
            <p><button type="submit" class="button" name="mxc_import_mode" value="preview"><?php esc_html_e('Xem trước', 'mam-xanh-catalog'); ?></button>
            <?php if (wp_get_environment_type() !== 'production') : ?>
                <button type="submit" class="button button-primary" name="mxc_import_mode" value="import"><?php esc_html_e('Nhập bộ mẫu', 'mam-xanh-catalog'); ?></button>
            <?php endif; ?></p>
            <?php if (wp_get_environment_type() === 'production') : ?>
                <p><?php esc_html_e('Chức năng nhập bộ mẫu chỉ mở trên môi trường local hoặc staging.', 'mam-xanh-catalog'); ?></p>
            <?php endif; ?>
        </form>
    </div>
    <?php
}
