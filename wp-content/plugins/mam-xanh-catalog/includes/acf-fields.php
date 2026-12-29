<?php
if (!defined('ABSPATH')) { exit; }

add_action('acf/init', function () {
    $fields = [];
    foreach (mxc_product_fields() as $name => $label) {
        $field = [
            'key'   => 'field_mxc_' . $name,
            'label' => $label,
            'name'  => $name,
            'type'  => 'text',
            'wrapper' => ['width' => '50'],
        ];
        if (in_array($name, ['product_price', 'minimum_order', 'supply_capacity'], true)) {
            $field['placeholder'] = __('Liên hệ', 'mam-xanh-catalog');
        }
        $fields[] = $field;
    }
    $fields[] = [
        'key'   => 'field_mxc_is_featured',
        'label' => __('Sản phẩm nổi bật', 'mam-xanh-catalog'),
        'name'  => 'is_featured',
        'type'  => 'true_false',
        'ui'    => 1,
    ];

    acf_add_local_field_group([
        'key'      => 'group_mxc_product',
        'title'    => __('Thông tin hạt giống', 'mam-xanh-catalog'),
        'fields'   => $fields,
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'seed_product']]],
        'position' => 'normal',
    ]);
});

function mxc_has_acf_product_fields(): bool {
    return function_exists('acf_get_local_field_group') && (bool) acf_get_local_field_group('group_mxc_product');
}
