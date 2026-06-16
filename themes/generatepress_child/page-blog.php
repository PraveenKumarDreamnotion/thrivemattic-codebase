<?php
/**
 * Template Name: Blog
 *
 * Blog archive page with hero, category filters, card grid, and load more.
 *
 * @package GeneratePress Child
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

// Categories to exclude
$excluded_cat_slugs = array('uncategorized', 'notes');
$excluded_cat_ids   = array();
foreach ($excluded_cat_slugs as $slug) {
    $cat_id = get_cat_ID($slug);
    if ($cat_id) {
        $excluded_cat_ids[] = $cat_id;
    }
}

// Build tax_query to exclude Notes
$tax_query_exclude = array(
    array(
        'taxonomy' => 'category',
        'field'    => 'term_id',
        'terms'    => $excluded_cat_ids,
        'operator' => 'NOT IN',
    ),
);

// Helper: get read time from post content (strips Divi/shortcode markup)
if (!function_exists('tm_get_read_time')) {
    function tm_get_read_time($post_id) {
        $post = get_post($post_id);
        if (!$post) return 1;
        $content = $post->post_content;
        // Strip Divi Builder shortcodes
        $content = preg_replace('/\[et_pb_[^\]]*\]/', '', $content);
        $content = preg_replace('/\[\/et_pb_[^\]]*\]/', '', $content);
        // Strip remaining shortcodes
        $content = preg_replace('/\[[^\]]*\]/', '', $content);
        // Strip HTML tags
        $content = wp_strip_all_tags($content);
        // Remove CSS/JS artifacts
        $content = preg_replace('/\{[^}]*\}/', '', $content);
        $content = preg_replace('/\s+/', ' ', trim($content));
        $word_count = str_word_count($content);
        return max(1, ceil($word_count / 250));
    }
}

// Helper: get post image (featured or first content image)
if (!function_exists('tm_get_post_image')) {
    function tm_get_post_image($post_id, $size = 'medium_large') {
        $thumb = get_the_post_thumbnail_url($post_id, $size);
        if ($thumb) return $thumb;
        $post = get_post($post_id);
        if ($post) {
            if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/', $post->post_content, $matches)) {
                return $matches[1];
            }
        }
        return '';
    }
}

// ── Hero: Latest Post (excluding Notes) ──
$hero_query = new WP_Query(array(
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => 1,
    'tax_query'      => $tax_query_exclude,
));

$hero_post_id = 0;
if ($hero_query->have_posts()) :
    $hero_query->the_post();
    $hero_post_id = get_the_ID();
    $hero_thumb   = tm_get_post_image(get_the_ID(), 'full');
    $hero_cats    = get_the_category();
    $hero_cat     = null;
    if (!empty($hero_cats)) {
        foreach ($hero_cats as $hc) {
            if (!in_array($hc->term_id, $excluded_cat_ids)) {
                $hero_cat = $hc;
                break;
            }
        }
    }
    $hero_cat_name = $hero_cat ? $hero_cat->name : '';
    $hero_cat_slug = $hero_cat ? $hero_cat->slug : '';
    $read_time    = tm_get_read_time(get_the_ID());
    $hero_excerpt = wp_trim_words(get_the_excerpt(), 25, '...');
    if (strlen($hero_excerpt) > 160) {
        $hero_excerpt = mb_substr($hero_excerpt, 0, 157) . '...';
    }
?>
<section class="tm-blog-hero"<?php if ($hero_thumb) : ?> style="background-image: url('<?php echo esc_url($hero_thumb); ?>');"<?php endif; ?>>
    <div class="tm-blog-hero__overlay"></div>
    <a href="<?php the_permalink(); ?>" class="tm-blog-hero__link">
        <div class="tm-blog-hero__content">
            <span class="tm-blog-hero__label">Blog</span>
            <?php if ($hero_cat) : ?>
                <span class="tm-blog-hero__badge tm-badge--<?php echo esc_attr($hero_cat_slug); ?>"><?php echo esc_html($hero_cat_name); ?></span>
            <?php endif; ?>
            <h2 class="tm-blog-hero__title"><?php the_title(); ?></h2>
            <p class="tm-blog-hero__excerpt"><?php echo esc_html($hero_excerpt); ?></p>
            <div class="tm-blog-hero__meta">
                <span><?php echo get_the_date('F j, Y'); ?></span>
                <span class="tm-dot"></span>
                <span><?php echo $read_time; ?> min read</span>
            </div>
            <span class="tm-blog-hero__cta">Read Article &rarr;</span>
        </div>
    </a>
</section>
<?php
    wp_reset_postdata();
endif;

// ── Category Filter Pills (excluding Notes + Uncategorized) ──
$categories = get_categories(array(
    'hide_empty' => true,
    'exclude'    => $excluded_cat_ids,
    'orderby'    => 'name',
    'order'      => 'ASC',
));
?>
<section class="tm-blog-filters">
    <div class="tm-blog-container">
        <div class="tm-filter-row">
            <a href="<?php echo esc_url(home_url('/blog/')); ?>" class="tm-filter-pill tm-filter-pill--active">All</a>
            <?php foreach ($categories as $cat) : ?>
                <a href="<?php echo esc_url(get_category_link($cat->term_id)); ?>" class="tm-filter-pill"><?php echo esc_html($cat->name); ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php
// ── Blog Grid (excluding Notes) ──
$paged = get_query_var('paged') ? get_query_var('paged') : 1;
$grid_query = new WP_Query(array(
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => 6,
    'paged'          => $paged,
    'post__not_in'   => array($hero_post_id),
    'tax_query'      => $tax_query_exclude,
));
?>
<section class="tm-blog-grid-section">
    <div class="tm-blog-container">
        <div class="tm-blog-grid">
            <?php
            if ($grid_query->have_posts()) :
                while ($grid_query->have_posts()) :
                    $grid_query->the_post();
                    $cats     = get_the_category();
                    $cat      = null;
                    if (!empty($cats)) {
                        foreach ($cats as $c) {
                            if (!in_array($c->term_id, $excluded_cat_ids)) {
                                $cat = $c;
                                break;
                            }
                        }
                    }
                    $cat_name = $cat ? $cat->name : '';
                    $cat_slug = $cat ? $cat->slug : '';
                    $thumb    = tm_get_post_image(get_the_ID(), 'medium_large');
                    $rt       = tm_get_read_time(get_the_ID());
                    $title    = get_the_title();
                    if (mb_strlen($title) > 70) {
                        $title = mb_substr($title, 0, 67) . '...';
                    }
                    $exc = wp_trim_words(get_the_excerpt(), 25, '...');
                    if (strlen($exc) > 150) {
                        $exc = mb_substr($exc, 0, 147) . '...';
                    }
            ?>
            <a class="tm-blog-card" href="<?php the_permalink(); ?>">
                <div class="tm-card-image">
                    <?php $card_img = tm_get_card_image_html(get_the_ID(), 'medium_large'); ?>
                    <?php if ($card_img) : ?>
                        <?php echo $card_img; ?>
                    <?php else : ?>
                        <div class="tm-card-image__placeholder tm-gradient--<?php echo esc_attr($cat_slug); ?>"></div>
                    <?php endif; ?>
                    <?php if ($cat) : ?>
                        <span class="tm-card-badge tm-badge--<?php echo esc_attr($cat_slug); ?>"><?php echo esc_html($cat_name); ?></span>
                    <?php endif; ?>
                </div>
                <div class="tm-card-body">
                    <h2 class="tm-card-title"><?php echo esc_html($title); ?></h2>
                    <p class="tm-card-excerpt"><?php echo esc_html($exc); ?></p>
                </div>
                <div class="tm-card-footer">
                    <span><?php echo get_the_date('M j, Y'); ?></span>
                    <span class="tm-dot"></span>
                    <span><?php echo $rt; ?> min read</span>
                </div>
            </a>
            <?php
                endwhile;
            endif;
            ?>
        </div>

    </div>
</section>

<?php
// ── Pagination ──
$pagination = paginate_links(array(
    'total'     => $grid_query->max_num_pages,
    'current'   => $paged,
    'prev_text' => '&larr;',
    'next_text' => '&rarr;',
    'mid_size'  => 1,
    'end_size'  => 1,
    'type'      => 'array',
));

if ($pagination) : ?>
<nav class="tm-pagination">
    <?php foreach ($pagination as $link) : ?>
        <?php echo str_replace(
            array('page-numbers', 'current'),
            array('tm-page-btn', 'tm-page-btn--active'),
            $link
        ); ?>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<?php wp_reset_postdata(); ?>

<!-- Newsletter CTA with CF7 Form -->
<section class="tm-newsletter">
    <div class="tm-blog-container">
        <h2>Stay Ahead of the Curve</h2>
        <p class="tm-newsletter__sub">Get weekly insights on digital marketing, AI visibility, and higher education strategy. Join marketing leaders who read thrivemattic.</p>
        <div class="tm-newsletter__form">
            <?php echo do_shortcode('[contact-form-7 id="1844" title="SUBSCRIBE form"]'); ?>
        </div>
        <p class="tm-newsletter__trust">No spam. Unsubscribe anytime.</p>
    </div>
</section>

<!-- Start a Project CTA -->
<section class="tm-project-cta">
    <div class="tm-blog-container">
        <h2>Ready to Transform Your Digital Presence?</h2>
        <p class="tm-project-cta__sub">We help universities and B2B companies build marketing systems that attract, engage, and convert.</p>
        <a href="/contact/" class="tm-project-cta__btn">Schedule a Free Call &rarr;</a>
    </div>
</section>

<?php
// ── Structured Data ──
$schema_collection = array(
    '@context'    => 'https://schema.org',
    '@type'       => 'CollectionPage',
    'name'        => 'thrivemattic Insights',
    'description' => 'Expert insights on university digital marketing, AI visibility, SEO strategy, and admissions optimization.',
    'url'         => home_url('/blog/'),
    'publisher'   => array(
        '@type' => 'Organization',
        'name'  => 'Thrivemattic',
        'url'   => home_url('/'),
    ),
);

$schema_breadcrumb = array(
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => array(
        array('@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url('/')),
        array('@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => home_url('/blog/')),
    ),
);
?>
<script type="application/ld+json"><?php echo wp_json_encode($schema_collection, JSON_UNESCAPED_SLASHES); ?></script>
<script type="application/ld+json"><?php echo wp_json_encode($schema_breadcrumb, JSON_UNESCAPED_SLASHES); ?></script>

<?php
get_footer();
?>
