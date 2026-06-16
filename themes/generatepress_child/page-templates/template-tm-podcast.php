<?php
/**
 * Template Name: tm Podcast Landing Page
 */
get_header();

// Collect all episodes from the repeater and sort by episode_date (newest first)
$sorted_episodes = array();
if (have_rows('episodes')) {
    while (have_rows('episodes')) {
        the_row();
        $sorted_episodes[] = array(
            'episode_thumbnail'   => get_sub_field('episode_thumbnail'),
            'episode_title'       => get_sub_field('episode_title'),
            'episode_description' => get_sub_field('episode_description'),
            'episode_duration'    => get_sub_field('episode_duration'),
            'episode_date'        => get_sub_field('episode_date'),
            'listen_url'          => get_sub_field('listen_url'),
            'watch_url'           => get_sub_field('watch_url'),
        );
    }
}

// Sort episodes by episode_date descending (newest first)
// ACF date field returns format d/m/Y
usort($sorted_episodes, function ($a, $b) {
    $date_a = DateTime::createFromFormat('d/m/Y', $a['episode_date']);
    $date_b = DateTime::createFromFormat('d/m/Y', $b['episode_date']);
    if (!$date_a) return 1;
    if (!$date_b) return -1;
    return $date_b <=> $date_a;
});
?>

<style>
/* =========================
   PODCAST HERO
========================= */
.tm-podcast-hero__wrap {
    display: flex;
    gap: 20px;
    align-items: center;
    margin-bottom: 35px;
}

.container {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 15px;
}

.tm-podcast-hero {
    padding-top: 80px;
    padding-bottom: 80px;
}

.tm-podcast-hero__wrap h1 {
    margin: 0px !important;
}

.tm-podcast-hero_inner {
    display: flex;
    gap: 45px;
    align-items: center;
}

.tm-podcast-hero_inner_right .tm-episode_thumnail {
    position: relative;
}

.tm-podcast-hero_inner_right .tm-episode-icon {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    cursor: pointer;
}

/* =========================
   EPISODES SECTION — MATCHING BLOG CARD DESIGN
========================= */
.tm-episodes {
    padding: 45px 0 80px;
    background: #F5F5F5;
}

.tm-episodes h2 {
    margin-bottom: 45px !important;
}

.tm-episodes-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}

/* Card — matches .tm-blog-card */
.tm-episode-card {
    background: #fff;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 2px 16px rgba(0,0,0,0.06);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    cursor: pointer;
    text-decoration: none !important;
    color: inherit !important;
    display: flex;
    flex-direction: column;
}

.tm-episode-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 36px rgba(0,0,0,0.12);
    text-decoration: none !important;
    color: inherit !important;
}

/* Card image — matches .tm-card-image */
.tm-ep-card-image {
    position: relative;
    aspect-ratio: 16/9;
    overflow: hidden;
}

.tm-ep-card-image img.tm-ep-thumb {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

/* Play icon overlay */
.tm-ep-play-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(0,0,0,0.15);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.tm-episode-card:hover .tm-ep-play-overlay {
    opacity: 1;
}

.tm-ep-play-overlay img {
    width: 48px;
    height: 48px;
}

/* Badge — matches .tm-card-badge */

/* Card body — matches .tm-card-body */
.tm-ep-card-body {
    padding: 20px 20px 0;
    flex: 1;
    display: flex;
    flex-direction: column;
}

.tm-ep-card-body h3 {
    font-family: 'Oswald', sans-serif !important;
    font-size: 20px !important;
    font-weight: 500 !important;
    color: #000 !important;
    line-height: 1.35 !important;
    margin-bottom: 10px !important;
    margin-top: 0 !important;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    padding: 0 !important;
}

.tm-ep-card-body p {
    font-family: 'Lato', sans-serif;
    font-size: 15px;
    color: #454545;
    line-height: 26px;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    flex: 1;
    margin: 0;
    padding-bottom: 0;
}

/* Card footer — matches .tm-card-footer */
.tm-ep-card-footer {
    padding: 14px 20px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: 'Lato', sans-serif;
    font-size: 13px;
    font-weight: 400;
    color: #575760;
    border-top: 1px solid #eee;
    margin-top: 16px;
}

.tm-ep-card-footer .tm-dot {
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: #F08B63;
    display: inline-block;
}

/* Episode action links in footer */
.tm-ep-card-actions {
    margin-left: auto;
    display: flex;
    gap: 8px;
}

.tm-ep-card-actions a {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-family: 'Lato', sans-serif;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none !important;
    color: #8b5cf6 !important;
    transition: color 0.3s ease;
}

.tm-ep-card-actions a:hover {
    color: #6d28d9 !important;
}

/* =========================
   SUBSCRIBE
========================= */
.tm-podcast-subscribe {
    text-align: center;
    padding-top: 80px;
}

input.wpcf7-form-control.wpcf7-submit {
    background-color: #8c52ff;
    color: #fff !important;
    border: none;
    padding: 12px 30px;
    border-radius: 30px !important;
    font-weight: bold;
    font-size: 14px;
    text-transform: uppercase;
    cursor: pointer;
    transition: background 0.3s ease;
}

form.wpcf7-form p {
    padding-bottom: 0px !important;
}

@media (max-width: 1300px) {
    .container {
        max-width: 95% !important;
    }
}

/* =========================
   RESPONSIVE
========================= */
@media screen and (max-width: 1024px) {
    .tm-podcast-hero_inner {
        display: block;
    }
    .tm-podcast-hero {
        padding-top: 60px;
        padding-bottom: 60px;
    }
    .tm-podcast-hero__wrap h1 {
        padding: 0px !important;
    }
    .tm-podcast-hero__wrap {
        margin-bottom: 20px;
    }
    .tm-episodes {
        padding-top: 60px;
        padding-bottom: 60px;
    }
    .tm-episodes h2 {
        margin: 0px 0px 30px !important;
    }
    .tm-episodes h3 {
        padding: 0px !important;
    }
    .tm-podcast-subscribe {
        padding-top: 60px;
    }
    .tm-episodes-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .tm-episodes-grid {
        grid-template-columns: 1fr;
    }
    .tm-podcast-hero h1 {
        font-size: 32px;
    }
    .tm-podcast-hero {
        padding-top: 45px;
        padding-bottom: 45px;
    }
    .tm-episodes {
        padding-top: 45px;
        padding-bottom: 45px;
    }
    .tm-podcast-subscribe {
        padding-top: 45px;
    }
    .tm-episodes h2 {
        padding-bottom: 20px;
    }
    .tm-podcast-hero__wrap {
        justify-content: center;
    }
}

@media (max-width: 640px) {
    .tm-ep-card-body h3 {
        font-size: 18px !important;
    }
}
</style>

<main class="tm-podcast">

  <!-- HERO -->
  <section class="tm-podcast-hero">
    <div class="container">
    <div class="tm-podcast-hero_inner">
      <div class="tm-podcast-hero_inner_left">
      <div class="tm-podcast-hero__wrap">
        <img class="tm-podcast-icon"
             src="<?php the_field('hero_logo'); ?>"
             alt="Podcast Icon">
      </div>
      <div class="tm-podcast-hero_description">
      <p><?php the_field('hero_description'); ?></p>
      </div>
      </div>
      <div class="tm-podcast-hero_inner_right">
        <?php if (!empty($sorted_episodes)): ?>
            <?php $first_ep = $sorted_episodes[0]; ?>
            <div class="tm-episode_thumnail">
                <img class="tm-episode-image"
                     src="<?php echo esc_url($first_ep['episode_thumbnail']); ?>"
                     alt="">

                <?php if (!empty($first_ep['watch_url'])): ?>
                    <a href="<?php echo esc_url($first_ep['watch_url']); ?>" target="_blank">
                        <img class="tm-episode-icon"
                             src="/wp-content/themes/generatepress_child/assets/images/episode_icon.png"
                             alt="">
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
      </div>
    </div>
    </div>
  </section>

  <!-- EPISODES -->
  <section class="tm-episodes">
    <div class="container">
      <h2>Episodes</h2>
      <div class="tm-episodes-grid">

        <?php if (!empty($sorted_episodes)): ?>
          <?php foreach ($sorted_episodes as $episode):
            // Format the date for display (d/m/Y -> M j, Y)
            $date_obj = DateTime::createFromFormat('d/m/Y', $episode['episode_date']);
            $formatted_date = $date_obj ? $date_obj->format('M j, Y') : '';

            // Calculate duration display
            $duration_display = '';
            $duration = $episode['episode_duration'];
            if ($duration) {
              $parts = explode(':', $duration);
              if (count($parts) >= 2) {
                $hours = (int) $parts[0];
                $mins = (int) $parts[1];
                $secs = isset($parts[2]) ? (int) $parts[2] : 0;
                $totalMinutes = ($hours * 60) + $mins;
                if ($totalMinutes > 0) {
                  $duration_display = $totalMinutes . ' min';
                } else {
                  $totalSeconds = ($hours * 3600) + ($mins * 60) + $secs;
                  $duration_display = $totalSeconds . ' sec';
                }
              }
            }

            // Determine card link
            $card_link = !empty($episode['watch_url']) ? $episode['watch_url'] : (!empty($episode['listen_url']) ? $episode['listen_url'] : '#');
          ?>

            <a class="tm-episode-card" href="<?php echo esc_url($card_link); ?>" target="_blank">
              <div class="tm-ep-card-image">
                <img class="tm-ep-thumb"
                     src="<?php echo esc_url($episode['episode_thumbnail']); ?>"
                     alt="<?php echo esc_attr($episode['episode_title']); ?>"
                     loading="lazy" />

                <div class="tm-ep-play-overlay">
                  <img src="/wp-content/themes/generatepress_child/assets/images/episode_icon.png" alt="Play">
                </div>

              </div>

              <div class="tm-ep-card-body">
                <h3><?php echo esc_html($episode['episode_title']); ?></h3>
                <p><?php echo esc_html($episode['episode_description']); ?></p>
              </div>

              <div class="tm-ep-card-footer">
                <?php if ($formatted_date): ?>
                  <span><?php echo esc_html($formatted_date); ?></span>
                <?php endif; ?>
                <?php if ($formatted_date && $duration_display): ?>
                  <span class="tm-dot"></span>
                <?php endif; ?>
                <?php if ($duration_display): ?>
                  <span><?php echo esc_html($duration_display); ?></span>
                <?php endif; ?>

                <span class="tm-ep-card-actions">
                  <?php if (!empty($episode['listen_url'])): ?>
                    <span>🎧 Listen</span>
                  <?php endif; ?>
                  <?php if (!empty($episode['watch_url'])): ?>
                    <span>▶ Watch</span>
                  <?php endif; ?>
                </span>
              </div>
            </a>

          <?php endforeach; ?>
        <?php endif; ?>

      </div>
    </div>
  </section>

  <!-- SUBSCRIBE -->
  <section class="tm-podcast-subscribe" style="max-width: 800px;margin: auto;">
    <div class="container">
      <h2>Subscribe & Stay Updated</h2>
      <p>
        Get notified when new episodes are released.
        Join higher education marketing professionals who tune in weekly.
      </p>

      <?php echo do_shortcode('[contact-form-7 id="35e4063" title="Subscribe – tm Research / Podcast"]'); ?>
    </div>
  </section>

</main>

<?php get_footer(); ?>
