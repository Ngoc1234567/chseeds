<?php if (!defined('ABSPATH')) { exit; } get_header(); ?>
<main id="main">
    <?php get_template_part('template-parts/breadcrumbs'); ?>
    <?php while (have_posts()) : the_post(); ?>
        <article class="container section content-prose">
            <?php $eyebrow = !post_password_required() ? mx_page_value(get_the_ID(), 'eyebrow') : ''; ?>
            <?php if ($eyebrow !== '') : ?><span class="eyebrow"><?php echo esc_html($eyebrow); ?></span><?php endif; ?>
            <h1><?php the_title(); ?></h1>
            <?php if (has_post_thumbnail()) { the_post_thumbnail('large'); } mx_page_content(get_the_ID()); ?>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
