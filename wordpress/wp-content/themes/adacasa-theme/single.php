<?php
/** Blog yazısı */
if (!defined('ABSPATH')) {
    exit;
}
the_post();
$plang = function_exists('ec_post_lang') ? ec_post_lang() : 'tr';
ae_seo([
    'title' => get_the_title(),
    'description' => wp_strip_all_tags(get_the_excerpt()),
    'canonical' => get_permalink(),
    'alternates' => function_exists('ec_blog_siblings') ? ec_blog_siblings() : [],
    'image' => get_the_post_thumbnail_url(null, 'large') ?: '',
    'article' => ['published' => get_the_date('c'), 'modified' => get_the_modified_date('c')],
    'jsonld' => [
        '@context' => 'https://schema.org',
        '@graph' => [
            array_filter([
                '@type' => 'BlogPosting',
                'headline' => get_the_title(),
                'description' => wp_strip_all_tags(get_the_excerpt()),
                'url' => get_permalink(),
                'mainEntityOfPage' => get_permalink(),
                'inLanguage' => $plang,
                'datePublished' => get_the_date('c'),
                'dateModified' => get_the_modified_date('c'),
                'image' => get_the_post_thumbnail_url(null, 'full') ?: null,
                'articleSection' => $plang === 'tr' ? (wp_list_pluck(get_the_category(), 'name') ?: null) : null,
                'author' => ['@id' => home_url('/#org')],
                'publisher' => ['@id' => home_url('/#org')],
            ]),
            ae_org_ld(),
            ae_breadcrumb_ld([[ae_t('home'), ec_url_home()], [ae_t('blog'), ae_blog_url()], [get_the_title(), get_permalink()]]),
        ],
    ],
]);
$recent = get_posts(array_filter(['numberposts' => 3, 'post__not_in' => [get_the_ID()], 'meta_query' => function_exists('ec_blog_lang_mq') ? ec_blog_lang_mq($plang) : null]));
get_header();
?>
<main id="main" class="main article">
  <nav class="crumbs" aria-label="breadcrumb"><a href="<?php echo esc_url(ec_url_home()); ?>"><?php ae_e('home'); ?></a> › <a href="<?php echo esc_url(ae_blog_url()); ?>"><?php ae_e('blog'); ?></a></nav>
  <article <?php post_class('panel prose'); ?>>
    <h1><?php the_title(); ?></h1>
    <div class="sub"><?php echo esc_html(ae_date((int) get_post_timestamp())); ?></div>
    <?php if (has_post_thumbnail()) : ?><figure class="hero-img"><?php the_post_thumbnail('large', ['sizes' => '(max-width: 860px) 100vw, 860px', 'alt' => get_the_title(), 'fetchpriority' => 'high']); ?></figure><?php endif; ?>
    <div class="entry"><?php the_content(); ?></div>
  </article>
  <?php if ($recent) : ?>
    <div class="sechead"><h2 class="sec"><?php ae_e('from_blog'); ?></h2><a href="<?php echo esc_url(ae_blog_url()); ?>"><?php ae_e('all_posts'); ?> →</a></div>
    <div class="grid posts"><?php foreach ($recent as $r) : ?>
      <article class="card post"><a class="cardlink" href="<?php echo esc_url(get_permalink($r)); ?>" aria-label="<?php echo esc_attr(get_the_title($r)); ?>"></a>
        <div class="img"><?php echo get_the_post_thumbnail($r, 'medium_large', ['loading' => 'lazy', 'alt' => get_the_title($r)]) ?: AE_ICON; ?></div>
        <div class="body"><div class="sub"><?php echo esc_html(ae_date((int) get_post_timestamp($r))); ?></div><h3 class="ttl"><?php echo esc_html(get_the_title($r)); ?></h3></div>
      </article>
    <?php endforeach; ?></div>
  <?php endif; ?>
</main>
<?php
get_footer();
