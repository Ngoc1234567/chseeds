<?php
/** Template Name: Giới thiệu Mầm Xanh */
if (!defined('ABSPATH')) { exit; } get_header(); ?>
<main id="main">
    <?php get_template_part('template-parts/breadcrumbs'); ?>
    <?php while (have_posts()) : the_post(); $page_id = get_the_ID(); ?>
        <div class="catalog-intro"><div class="container">
            <?php if (!post_password_required()) : ?>
                <span class="eyebrow"><?php echo esc_html(mx_page_value($page_id, 'eyebrow', __('TỪ NHỮNG ĐIỀU NHỎ BÉ', 'mam-xanh'))); ?></span>
            <?php endif; ?>
            <h1><?php the_title(); ?></h1>
        </div></div>
        <article class="container section about-page content-prose">
            <?php if (!post_password_required()) : ?>
                <?php
                $image = mx_page_value($page_id, 'about_image', get_post_thumbnail_id($page_id));
                if ($image) { echo wp_get_attachment_image($image, 'large', false, ['class' => 'about-page-image']); }
                ?>
            <?php endif; ?>
            <?php mx_page_content($page_id); ?>
            <?php if (!post_password_required()) : ?>
                <div class="product-ctas">
                    <a class="button" href="<?php echo esc_url(mx_page_value($page_id, 'about_catalog_url', mx_archive_url())); ?>"><?php echo esc_html(mx_page_value($page_id, 'about_catalog_label', __('Khám phá hạt giống', 'mam-xanh'))); ?></a>
                    <?php $contact = mx_page_value($page_id, 'about_contact_url', mx_page_url('page-contact.php')); ?>
                    <?php if ($contact) : ?>
                        <a class="button button-outline" href="<?php echo esc_url($contact); ?>"><?php echo esc_html(mx_page_value($page_id, 'about_contact_label', __('Kết nối với chúng tôi', 'mam-xanh'))); ?></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </article>
        <?php if (!post_password_required() && !mx_page_value($page_id, 'about_hide_benefits')) { get_template_part('template-parts/benefits'); } ?>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
