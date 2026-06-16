<?php
/**
 * Single Post Template — Redesigned
 *
 * @package GeneratePress Child
 */

if (!defined('ABSPATH')) {
    exit;
}

// Keep Divi content rendering (posts built with Divi need it)
// but suppress extra wrapper styles
add_filter('et_builder_should_wrap_styles', '__return_false');
add_filter('et_pb_should_wrap_outer_content', '__return_false');

get_header();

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
        return max(1, ceil(str_word_count($content) / 250));
    }
}

if (!function_exists('tm_get_word_count')) {
    function tm_get_word_count($post_id) {
        $post = get_post($post_id);
        if (!$post) return 0;
        $content = $post->post_content;
        $content = preg_replace('/\[et_pb_[^\]]*\]/', '', $content);
        $content = preg_replace('/\[\/et_pb_[^\]]*\]/', '', $content);
        $content = preg_replace('/\[[^\]]*\]/', '', $content);
        $content = wp_strip_all_tags($content);
        $content = preg_replace('/\{[^}]*\}/', '', $content);
        $content = preg_replace('/\s+/', ' ', trim($content));
        return str_word_count($content);
    }
}

if (!function_exists('tm_get_post_image')) {
    function tm_get_post_image($post_id, $size = 'medium_large') {
        $thumb = get_the_post_thumbnail_url($post_id, $size);
        if ($thumb) return $thumb;
        $post = get_post($post_id);
        if ($post && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/', $post->post_content, $matches)) {
            return $matches[1];
        }
        return '';
    }
}

while (have_posts()) : the_post();

$post_id     = get_the_ID();
$author_id   = get_the_author_meta('ID');
$author_name = get_the_author();
$author_bio  = get_the_author_meta('description');
$author_fn   = get_the_author_meta('first_name');
$author_ln   = get_the_author_meta('last_name');
$author_initials = strtoupper(substr($author_fn, 0, 1) . substr($author_ln, 0, 1));
if (strlen($author_initials) < 2) {
    $author_initials = strtoupper(substr($author_name, 0, 2));
}
$author_avatar_url = get_avatar_url($author_id, array('size' => 88));
$author_linkedin   = get_the_author_meta('linkedin');
$author_twitter_raw = get_the_author_meta('twitter');
// Build full X/Twitter URL: handle both plain username and full URL
if ($author_twitter_raw) {
    if (filter_var($author_twitter_raw, FILTER_VALIDATE_URL)) {
        $author_twitter = $author_twitter_raw;
    } else {
        // Strip @ if present, then build URL
        $author_twitter = 'https://x.com/' . ltrim(sanitize_user($author_twitter_raw), '@');
    }
} else {
    $author_twitter = '';
}
$author_url = get_author_posts_url($author_id);

$read_time   = tm_get_read_time($post_id);
$word_count  = tm_get_word_count($post_id);
$word_display = number_format($word_count);

// Only use actual featured image on single post (no content fallback to avoid duplication)
$featured_img = get_the_post_thumbnail_url($post_id, 'full');

// Excluded categories
$excluded_cat_slugs = array('uncategorized', 'notes');
$excluded_cat_ids = array();
foreach ($excluded_cat_slugs as $slug) {
    $cid = get_cat_ID($slug);
    if ($cid) $excluded_cat_ids[] = $cid;
}

$cats = get_the_category();
$primary_cat = null;
foreach ($cats as $c) {
    if (!in_array($c->term_id, $excluded_cat_ids)) {
        $primary_cat = $c;
        break;
    }
}
$cat_name = $primary_cat ? $primary_cat->name : '';
$cat_slug = $primary_cat ? $primary_cat->slug : '';
$cat_link = $primary_cat ? get_category_link($primary_cat->term_id) : '';

$tags = get_the_tags();
?>

<!-- Reading Progress Bar -->
<div class="tm-progress-bar" id="tm-progress"></div>

<main class="tm-article-wrapper">
  <article class="tm-article-card">

    <!-- Header -->
    <div class="tm-article-header">
      <?php
      // Research-series tag shown as an eyebrow above the title (matches reference header).
      $tm_eyebrow      = '';
      $tm_eyebrow_link = '';
      foreach ( ( get_the_tags() ?: array() ) as $tm_t ) {
          if ( in_array( $tm_t->slug, array( 'indian-colleges-digital-readiness', 'digital-presence-foreign-universities', 'digital-state-private-universities' ), true ) ) {
              $tm_eyebrow      = $tm_t->name;
              $tm_eyebrow_link = get_term_link( $tm_t );
              break;
          }
      }
      ?>
      <?php if ($primary_cat) : ?>
        <a href="<?php echo esc_url($cat_link); ?>" class="tm-category-badge tm-badge--<?php echo esc_attr($cat_slug); ?>"><?php echo esc_html($cat_name); ?></a>
      <?php endif; ?>
      <?php if ( $tm_eyebrow ) : ?>
        <div class="tm-eyebrow"><?php if ( ! is_wp_error( $tm_eyebrow_link ) && $tm_eyebrow_link ) : ?><a href="<?php echo esc_url( $tm_eyebrow_link ); ?>"><?php echo esc_html( $tm_eyebrow ); ?></a><?php else : ?><?php echo esc_html( $tm_eyebrow ); ?><?php endif; ?></div>
      <?php endif; ?>

      <h1 class="tm-article-title"><?php the_title(); ?></h1>

      <div class="tm-article-meta">
        <div class="tm-author-avatar">
          <?php if ($author_avatar_url && strpos($author_avatar_url, 'gravatar') === false) : ?>
            <img src="<?php echo esc_url($author_avatar_url); ?>" alt="<?php echo esc_attr($author_name); ?>" />
          <?php else : ?>
            <?php echo esc_html($author_initials); ?>
          <?php endif; ?>
        </div>
        <div class="tm-meta-text">
          <a href="<?php echo esc_url(get_author_posts_url($author_id)); ?>" class="tm-author-link"><?php echo esc_html($author_name); ?></a><br>
          <span class="tm-meta-details"><?php echo get_the_date('M j, Y'); ?> <span class="tm-separator">&middot;</span> <?php echo $read_time; ?> min read <span class="tm-separator">&middot;</span> <?php echo $word_display; ?> words</span>
        </div>
      </div>
    </div>

    <!-- Featured Image -->
    <?php if ($featured_img && ! get_post_meta($post_id, '_tm_hide_featured_image', true)) : ?>
    <div class="tm-featured-image">
      <img src="<?php echo esc_url($featured_img); ?>" alt="<?php echo esc_attr(get_the_title()); ?>" />
    </div>
    <?php endif; ?>

    <!-- Article Body -->
    <div class="tm-article-body entry-content">
      <?php the_content(); ?>

      <?php if ($tags) : ?>
      <div class="tm-article-tags">
        <?php foreach ($tags as $tag) : ?>
          <a href="<?php echo esc_url(get_tag_link($tag->term_id)); ?>"><?php echo esc_html($tag->name); ?></a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Author Box -->
    <div class="tm-author-box">
      <div class="tm-author-box-avatar">
        <?php if ($author_avatar_url && strpos($author_avatar_url, 'gravatar') === false) : ?>
          <img src="<?php echo esc_url($author_avatar_url); ?>" alt="<?php echo esc_attr($author_name); ?>" />
        <?php else : ?>
          <?php echo esc_html($author_initials); ?>
        <?php endif; ?>
      </div>
      <div class="tm-author-box-info">
        <h4><a href="<?php echo esc_url($author_url); ?>" class="tm-author-box-name"><?php echo esc_html($author_name); ?></a></h4>
        <?php if ($author_bio) :
          $bio_limit = 150;
          $bio_truncated = (mb_strlen($author_bio) > $bio_limit);
          if ($bio_truncated) {
              $bio_short = mb_substr($author_bio, 0, $bio_limit);
              // Cut at last space to avoid broken words
              $last_space = mb_strrpos($bio_short, ' ');
              if ($last_space !== false) {
                  $bio_short = mb_substr($bio_short, 0, $last_space);
              }
              $bio_short .= '...';
          } else {
              $bio_short = $author_bio;
          }
        ?>
          <p class="tm-author-bio-truncated"><?php echo esc_html($bio_short); ?></p>
          <a href="<?php echo esc_url($author_url); ?>" class="tm-author-know-more">Know More</a>
        <?php endif; ?>
        <div class="tm-author-socials">
          <?php if ($author_linkedin && filter_var($author_linkedin, FILTER_VALIDATE_URL)) : ?>
            <a href="<?php echo esc_url($author_linkedin); ?>" target="_blank" rel="noopener">LinkedIn</a>
          <?php endif; ?>
          <?php if ($author_twitter) : ?>
            <a href="<?php echo esc_url($author_twitter); ?>" target="_blank" rel="noopener">X / Twitter</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="tm-article-card-bottom"></div>
  </article>
</main>

<!-- Newsletter CTA -->
<div class="tm-cta-banner">
  <h3>Stay Ahead of the Curve</h3>
  <p>Get weekly insights on digital marketing, AI visibility, and higher education strategy.</p>
  <div class="tm-cta-form">
    <?php echo do_shortcode('[contact-form-7 id="1844" title="SUBSCRIBE form"]'); ?>
  </div>
</div>

<!-- Related Posts -->
<?php
// Related posts: only from the same category
$related_args = array(
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => 3,
    'post__not_in'   => array($post_id),
    'tax_query'      => array(
        array(
            'taxonomy' => 'category',
            'field'    => 'term_id',
            'terms'    => $excluded_cat_ids,
            'operator' => 'NOT IN',
        ),
    ),
);
if ($primary_cat) {
    $related_args['cat'] = $primary_cat->term_id;
}
$related_query = new WP_Query($related_args);

if ($related_query->have_posts()) : ?>
<section class="tm-related-section">
  <h3>Related Articles</h3>
  <div class="tm-related-grid">
    <?php while ($related_query->have_posts()) : $related_query->the_post();
      $r_cats = get_the_category();
      $r_cat = null;
      foreach ($r_cats as $rc) {
          if (!in_array($rc->term_id, $excluded_cat_ids)) { $r_cat = $rc; break; }
      }
      $r_thumb = tm_get_post_image(get_the_ID(), 'medium_large');
      $r_cslug = $r_cat ? $r_cat->slug : '';
      $r_cname = $r_cat ? $r_cat->name : '';
    ?>
    <a class="tm-related-card" href="<?php the_permalink(); ?>">
      <div class="tm-related-card-image <?php if (!$r_thumb) echo 'tm-gradient--' . esc_attr($r_cslug); ?>">
        <?php if ($r_thumb) : ?>
          <img src="<?php echo esc_url($r_thumb); ?>" alt="<?php echo esc_attr(get_the_title()); ?>" loading="lazy" />
        <?php endif; ?>
        <?php if ($r_cat) : ?>
          <span class="tm-category-badge tm-badge--<?php echo esc_attr($r_cslug); ?>"><?php echo esc_html($r_cname); ?></span>
        <?php endif; ?>
      </div>
      <div class="tm-related-card-body">
        <h4><?php the_title(); ?></h4>
        <div class="tm-related-date"><?php echo get_the_date('M j, Y'); ?></div>
      </div>
    </a>
    <?php endwhile; ?>
  </div>
</section>
<?php endif; wp_reset_postdata(); ?>

<!-- TOC Sidebar (populated via JS) -->
<aside class="tm-toc-sidebar" id="tm-toc">
  <div class="tm-toc-label">On this page</div>
  <div class="tm-toc-links" id="tm-toc-links"></div>
</aside>

<!-- Reading Progress + TOC Script -->
<script>
(function() {
  // Progress bar
  var progressEl = document.getElementById('tm-progress');
  window.addEventListener('scroll', function() {
    var h = document.documentElement;
    var pct = (h.scrollTop / (h.scrollHeight - h.clientHeight)) * 100;
    progressEl.style.width = pct + '%';
  });

  // Build TOC from h2 headings
  var body = document.querySelector('.tm-article-body');
  if (!body) return;
  var headings = body.querySelectorAll('h2');
  var tocLinks = document.getElementById('tm-toc-links');
  var toc = document.getElementById('tm-toc');

  if (headings.length < 2) {
    toc.style.display = 'none';
    return;
  }

  headings.forEach(function(h, i) {
    if (!h.id) h.id = 'section-' + (i + 1);
    var a = document.createElement('a');
    a.href = '#' + h.id;
    a.textContent = h.textContent;
    tocLinks.appendChild(a);
  });

  // TOC visibility + active state
  var articleBody = body;
  window.addEventListener('scroll', function() {
    var bodyRect = articleBody.getBoundingClientRect();
    var viewH = window.innerHeight;
    // Show TOC only after scrolling into the article body and hide when past it
    var scrollY = window.scrollY || window.pageYOffset;
    var inRange = scrollY > 500 && bodyRect.bottom > 300;
    if (inRange) {
      toc.classList.add('visible');
    } else {
      toc.classList.remove('visible');
    }

    var current = '';
    headings.forEach(function(s) {
      var rect = s.getBoundingClientRect();
      if (rect.top <= 150) current = s.id;
    });
    var links = tocLinks.querySelectorAll('a');
    links.forEach(function(link) {
      link.classList.toggle('active', link.getAttribute('href') === '#' + current);
    });
  });
})();
</script>

<?php
// Structured Data
$schema = array(
    '@context'      => 'https://schema.org',
    '@type'         => 'Article',
    'headline'      => get_the_title($post_id),
    'datePublished' => get_the_date('c', $post_id),
    'dateModified'  => get_the_modified_date('c', $post_id),
    'author'        => array(
        '@type' => 'Person',
        'name'  => get_the_author_meta('display_name', get_post_field('post_author', $post_id)),
    ),
    'publisher'     => array(
        '@type' => 'Organization',
        'name'  => 'Thrivemattic',
        'url'   => home_url('/'),
    ),
    'mainEntityOfPage' => get_permalink($post_id),
);
if ($featured_img) {
    $schema['image'] = $featured_img;
}
?>
<script type="application/ld+json"><?php echo wp_json_encode($schema, JSON_UNESCAPED_SLASHES); ?></script>

<?php endwhile; ?>

<?php get_footer(); ?>
