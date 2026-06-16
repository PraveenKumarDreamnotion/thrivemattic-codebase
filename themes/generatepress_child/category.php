<?php
/**
 * Category Archive Template
 *
 * Displays blog posts filtered by category with the same design as the blog archive.
 *
 * @package GeneratePress Child
 */

if (!defined('ABSPATH')) {
    exit;
}

// Aggressively disable Divi Builder output for this template
remove_filter('the_content', 'et_builder_render_layout');
remove_action('wp_head', 'et_builder_preprint_font');
if (function_exists('et_builder_set_post_type')) {
    remove_filter('the_content', 'et_builder_render_layout', 10);
    remove_filter('the_content', 'et_builder_render_layout', 1);
}
// Prevent Divi from wrapping content in et-boc divs
add_filter('et_builder_should_wrap_styles', '__return_false');
add_filter('et_pb_should_wrap_outer_content', '__return_false');

get_header();

// Remove Divi wrappers that may have been added by get_header
remove_action('wp_footer', 'et_builder_maybe_wrap_css_in_boc');

$current_cat    = get_queried_object();
$current_cat_id = $current_cat->term_id;
$cat_name       = $current_cat->name;
$cat_slug       = $current_cat->slug;

// Categories to exclude from pills
$excluded_cat_slugs = array('uncategorized', 'notes');
$excluded_cat_ids   = array();
foreach ($excluded_cat_slugs as $slug) {
    $cid = get_cat_ID($slug);
    if ($cid) {
        $excluded_cat_ids[] = $cid;
    }
}

// Helper: get read time from post content (strips Divi/shortcode markup)
if (!function_exists('tm_get_read_time')) {
    function tm_get_read_time($post_id) {
        $post = get_post($post_id);
        if (!$post) return 1;
        $content = $post->post_content;
        $content = preg_replace('/\[et_pb_[^\]]*\]/', '', $content);
        $content = preg_replace('/\[\/et_pb_[^\]]*\]/', '', $content);
        $content = preg_replace('/\[[^\]]*\]/', '', $content);
        $content = wp_strip_all_tags($content);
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

// Count total posts in this category to handle single-post categories
$cat_post_count = intval($current_cat->count);

// ── Hero: Latest Post from THIS category ──
$hero_query = new WP_Query(array(
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => 1,
    'cat'            => $current_cat_id,
));

$hero_post_id = 0;
if ($hero_query->have_posts()) :
    $hero_query->the_post();
    $hero_post_id = get_the_ID();
    $hero_thumb   = tm_get_post_image(get_the_ID(), 'full');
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
            <span class="tm-blog-hero__label">Blog &rsaquo; <?php echo esc_html($cat_name); ?></span>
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

// ── Category Filter Pills ──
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
            <a href="<?php echo esc_url(home_url('/blog/')); ?>" class="tm-filter-pill">All</a>
            <?php foreach ($categories as $fcat) : ?>
                <a href="<?php echo esc_url(get_category_link($fcat->term_id)); ?>" class="tm-filter-pill<?php echo ($fcat->term_id === $current_cat_id) ? ' tm-filter-pill--active' : ''; ?>"><?php echo esc_html($fcat->name); ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php
// ── Blog Grid: posts from this category ──
// If category has only 1 post, include it in grid too (don't exclude hero)
$exclude_from_grid = ($cat_post_count <= 1) ? array() : array($hero_post_id);

$paged = get_query_var('paged') ? get_query_var('paged') : 1;
$grid_query = new WP_Query(array(
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => 9,
    'paged'          => $paged,
    'cat'            => $current_cat_id,
    'post__not_in'   => $exclude_from_grid,
));
?>
<section class="tm-blog-grid-section">
    <div class="tm-blog-container">
        <?php if ($grid_query->have_posts()) : ?>
        <div class="tm-blog-grid">
            <?php
            while ($grid_query->have_posts()) :
                $grid_query->the_post();
                $cats     = get_the_category();
                $card_cat = null;
                if (!empty($cats)) {
                    foreach ($cats as $c) {
                        if (!in_array($c->term_id, $excluded_cat_ids)) {
                            $card_cat = $c;
                            break;
                        }
                    }
                }
                $cname = $card_cat ? $card_cat->name : '';
                $cslug = $card_cat ? $card_cat->slug : '';
                $thumb = tm_get_post_image(get_the_ID(), 'medium_large');
                $rt    = tm_get_read_time(get_the_ID());
                $title = get_the_title();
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
                        <div class="tm-card-image__placeholder tm-gradient--<?php echo esc_attr($cslug); ?>"></div>
                    <?php endif; ?>
                    <?php if ($card_cat) : ?>
                        <span class="tm-card-badge tm-badge--<?php echo esc_attr($cslug); ?>"><?php echo esc_html($cname); ?></span>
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
            <?php endwhile; ?>
        </div>
        <?php else : ?>
        <div class="tm-blog-empty">
            <p>No posts found in this category.</p>
        </div>
        <?php endif; ?>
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
    'name'        => $cat_name . ' — thrivemattic Insights',
    'description' => 'Articles about ' . $cat_name . ' from Thrivemattic.',
    'url'         => get_category_link($current_cat_id),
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
        array('@type' => 'ListItem', 'position' => 3, 'name' => $cat_name, 'item' => get_category_link($current_cat_id)),
    ),
);
?>
<script type="application/ld+json"><?php echo wp_json_encode($schema_collection, JSON_UNESCAPED_SLASHES); ?></script>
<script type="application/ld+json"><?php echo wp_json_encode($schema_breadcrumb, JSON_UNESCAPED_SLASHES); ?></script>

<?php
get_footer();
?>
