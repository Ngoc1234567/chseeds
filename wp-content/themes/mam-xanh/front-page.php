<?php
if (!defined('ABSPATH')) { exit; }
$page_id = is_page() ? get_queried_object_id() : 0;
$show_content = false;
get_header();
?>
<main id="main">
<?php if ($page_id && post_password_required($page_id)) : ?>
    <?php if (have_posts()) : the_post(); ?>
        <article class="container section content-prose"><h1><?php the_title(); ?></h1><?php the_content(); ?></article>
    <?php endif; ?>
<?php else : ?>
    <?php get_template_part('template-parts/hero-slider', null, ['page_id' => $page_id]); ?>
    <?php if ($page_id && have_posts()) : the_post(); ?>
        <?php $show_content = mx_page_value($page_id, 'body') !== '' || get_the_content() !== ''; ?>
        <?php if ($show_content) : ?>
            <div class="container section content-prose"><?php mx_page_content($page_id); ?></div>
        <?php endif; ?>
    <?php endif; ?>

    <?php $terms = array_filter(mx_terms(), static fn ($term) => !$term->parent); ?>
    <?php if ($terms && !mx_page_value($page_id, 'home_hide_categories')) : ?>
        <section class="section category-section"><div class="container">
            <div class="section-heading"><div>
                <span class="eyebrow"><?php echo esc_html(mx_page_value($page_id, 'home_category_eyebrow', __('GIEO ĐIỀU BẠN YÊU', 'mam-xanh'))); ?></span>
                <h2><?php echo esc_html(mx_page_value($page_id, 'home_category_title', __('Khu vườn của bạn bắt đầu từ đây', 'mam-xanh'))); ?></h2>
            </div><p><?php echo esc_html(mx_page_value($page_id, 'home_category_text', __('Tìm hạt giống cho từng góc vườn, từng mùa xanh.', 'mam-xanh'))); ?></p></div>
            <div class="category-grid">
                <?php foreach ($terms as $term) : ?>
                    <a class="category-card" href="<?php echo esc_url(get_term_link($term)); ?>">
                        <span class="category-image"><?php $image = get_term_meta($term->term_id, 'image_id', true); echo $image ? wp_get_attachment_image($image, 'medium', false, ['loading' => 'lazy']) : mx_icon('seed'); ?></span>
                        <h3><?php echo esc_html($term->name); ?></h3>
                        <span><?php echo esc_html(sprintf(_n('%d sản phẩm', '%d sản phẩm', $term->count, 'mam-xanh'), $term->count)); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div></section>
    <?php endif; ?>

    <?php
    $sections = mx_setting('sections', []);
    usort($terms, function ($a, $b) use ($sections) { return ((int) ($sections[$a->term_id]['order'] ?? get_term_meta($a->term_id, 'display_order', true)) <=> (int) ($sections[$b->term_id]['order'] ?? get_term_meta($b->term_id, 'display_order', true))) ?: ($a->term_id <=> $b->term_id); });
    $visible = 0;
    $banner_title = mx_page_value($page_id, 'home_banner_title', mx_setting('banner_title'));
    $show_banner = $banner_title !== '' && !mx_page_value($page_id, 'home_hide_banner');
    foreach ($terms as $term) :
        $config = $sections[$term->term_id] ?? ['enabled' => true, 'limit' => $term->slug === 'rau-mam' ? 4 : 8];
        if (empty($config['enabled'])) { continue; }
        $query = mx_featured_query(['posts_per_page' => max(1, min(8, (int) $config['limit'])), 'tax_query' => [['taxonomy' => 'seed_category', 'field' => 'term_id', 'terms' => $term->term_id]]]);
        if (!$query->have_posts()) { continue; }
        $visible++;
        ?>
        <section class="section products-section <?php echo $visible % 2 ? 'soft-section' : ''; ?>"><div class="container">
            <div class="section-heading"><div>
                <span class="eyebrow"><?php echo esc_html(mx_page_value($page_id, 'home_product_eyebrow', __('TỪ HẠT GIỐNG ĐẾN KHU VƯỜN', 'mam-xanh'))); ?></span>
                <h2><?php echo esc_html(str_starts_with(mb_strtolower($term->name), 'hạt giống') ? $term->name : sprintf(__('Hạt giống %s', 'mam-xanh'), mb_strtolower($term->name))); ?></h2>
                <p><?php echo esc_html(wp_strip_all_tags($term->description)); ?></p>
            </div>
            <?php if ($term->count > (int) $config['limit']) : ?>
                <a class="text-link" href="<?php echo esc_url(get_term_link($term)); ?>"><?php echo esc_html(mx_page_value($page_id, 'home_product_label', __('Xem tất cả', 'mam-xanh'))); ?></a>
            <?php endif; ?>
            </div>
            <?php get_template_part('template-parts/product-grid', null, ['query' => $query]); ?>
        </div></section>
        <?php if ($visible === 3 && $show_banner) : ?>
            <?php get_template_part('template-parts/home-banner', null, ['page_id' => $page_id, 'title' => $banner_title]); ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($visible < 3 && $show_banner) : ?>
        <?php get_template_part('template-parts/home-banner', null, ['page_id' => $page_id, 'title' => $banner_title]); ?>
    <?php endif; ?>

    <?php
    $about_title = mx_page_value($page_id, 'home_about_title', mx_setting('about_title'));
    $about_text = mx_page_value($page_id, 'home_about_text', mx_setting('about_text'));
    $show_about = ($about_title !== '' || $about_text !== '') && !mx_page_value($page_id, 'home_hide_about');
    if ($show_about) :
        $image = mx_page_value($page_id, 'home_about_image', mx_setting('about_image'));
        $about = mx_page_value($page_id, 'home_about_url', mx_page_url('page-about.php'));
        ?>
        <section class="section about-section"><div class="container about-grid">
            <div class="about-visual">
                <?php echo $image ? wp_get_attachment_image($image, 'large', false, ['loading' => 'lazy']) : mx_icon('seed'); ?>
                <span class="about-stamp"><?php echo mx_icon('seed'); ?><span><?php echo esc_html(mx_page_value($page_id, 'home_about_stamp', __('Ươm mầm một cuộc sống xanh', 'mam-xanh'))); ?></span></span>
            </div>
            <div class="about-copy">
                <span class="eyebrow"><?php echo esc_html(mx_page_value($page_id, 'home_about_eyebrow', sprintf(__('CÂU CHUYỆN %s', 'mam-xanh'), mb_strtoupper(mx_setting('brand', get_bloginfo('name')))))); ?></span>
                <h2><?php echo esc_html($about_title); ?></h2>
                <p><?php echo nl2br(esc_html($about_text)); ?></p>
                <?php if ($about) : ?>
                    <a class="text-link" href="<?php echo esc_url($about); ?>"><?php echo esc_html(mx_page_value($page_id, 'home_about_label', __('Tìm hiểu về chúng tôi', 'mam-xanh'))); ?></a>
                <?php endif; ?>
            </div>
        </div></section>
    <?php endif; ?>
    <?php if (!$terms && !$show_about && !$show_banner && !$show_content) : ?>
        <section class="container section"><h2><?php echo esc_html(get_bloginfo('name')); ?></h2><p><?php esc_html_e('Nội dung khu vườn đang được chuẩn bị. Hãy quay lại sau nhé.', 'mam-xanh'); ?></p></section>
    <?php endif; ?>
    <?php if (!mx_page_value($page_id, 'home_hide_benefits')) { get_template_part('template-parts/benefits'); } ?>
<?php endif; ?>
</main>
<?php get_footer(); ?>
