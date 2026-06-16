<?php
/**
 * The template for displaying Author Archive pages.
 *
 * @package GeneratePress-child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

get_header(); ?>

<style>
    .author-profile-card-container-inner {
    display: flex;
    position: relative;
    }
    .author-profile-card-inner {
    background: linear-gradient(73.86deg, #02010F 10.11%, #490F81 46.28%, #02010F 87.9%);
}
.container {
    max-width: 1280px;
}
.author-profile-image {
    position: absolute;
    max-width: 322px;
    top: 64px;
}
.author-profile-content {
    padding: 73px 0px 43px 370px;
}
h1.author-name, h2.author-name, .author-title h5, .author-website a, .author-social-links i {
    color: #fff !important;
    text-decoration: none;
}
.author-social-links a {
    color: transparent;
}
.author-about-section-inner {
    margin-top: 132px;
}
.author-profile-image img {
    border-radius: 23px;
}
.author-bio {
    line-height: 1.6;
}
.author-bio p {
    padding-bottom: 1em;
    margin-bottom: 0px;
}
.author-bio p:last-child {
    margin-bottom: 0;
}
.author-articles {
    margin-top: 30px;
    text-align: left;
}
.author-articles-button {
    display: inline-block;
}

@media only screen and (max-width: 768px) {
    .author-profile-image {
    position: relative;
    top: 0;
    width: 100%;
    max-height: 345px;
}
.author-profile-card-container-inner {
    flex-direction: column;
    align-items: center;
    padding: 45px 36px;
}
.author-profile-content {
    padding: 0;
    width: 100%;
}
h2.author-name {
    margin: 24px 0px 0px 0px !important;
    text-align: left;
}
.author-title h5 {
    margin-top: 0px !important;
    margin-bottom: 24px !important;
    text-align: left;
}
.author-website {
    text-align: left;
}
body div#primary {
        padding: 0px;
    }
    .author-about-section-inner {
    margin-top: 45px;
}
a.author-articles-button {
    margin-left: 25px;
}
}
</style>

<div <?php generate_do_attr( 'content' ); ?>>
    <main <?php generate_do_attr( 'main' ); ?>>
        <?php
        do_action( 'generate_before_main_content' );

        // Get author data
        $author = get_queried_object();
        if ($author && isset($author->ID)) {
            $author_id = $author->ID;
            $author_profile = get_author_profile_by_user($author_id);
            ?>

            <div class="author-profile-card">
                <div class="author-profile-card-inner">
                    <div class="container">
                        <div class="author-profile-card-container-inner">
                            <div class="author-profile-image">
                                <?php 
                                if ($author_profile && !empty($author_profile['avatar'])) {
                                    echo '<img src="' . esc_url($author_profile['avatar']) . '" alt="' . esc_attr($author->display_name) . '" />';
                                } else {
                                    echo get_avatar($author_id, 322);
                                }
                                ?>
                            </div>
                            <div class="author-profile-content">
                                <h1 class="author-name"><?php echo esc_html($author->display_name); ?></h1>
                                
                                <?php if ($author_profile && !empty($author_profile['job_title'])) : ?>
                                    <div class="author-title"><h5><?php echo esc_html($author_profile['job_title']); ?></h5></div>
                                <?php endif; ?>
                                
                                <?php if ($author_profile && !empty($author_profile['website'])) : ?>
                                    <div class="author-website">
                                        <a href="<?php echo esc_url($author_profile['website']); ?>" target="_blank" rel="noopener noreferrer">
                                            <?php echo esc_url($author_profile['website']); ?>
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <div class="author-social-links">
                                    <?php if ($author_profile && !empty($author_profile['linkedin'])) : ?>
                                        <a href="<?php echo esc_url($author_profile['linkedin']); ?>" target="_blank" rel="noopener noreferrer" class="social-link linkedin">
                                            <i class="fa fa-linkedin-square"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($author_profile && !empty($author_profile['twitter'])) : ?>
                                        <a href="<?php echo esc_url($author_profile['twitter']); ?>" target="_blank" rel="noopener noreferrer" class="social-link twitter">
                                            <i class="fa fa-twitter"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($author_profile && !empty($author_profile['instagram'])) : ?>
                                        <a href="<?php echo esc_url($author_profile['instagram']); ?>" target="_blank" rel="noopener noreferrer" class="social-link instagram">
                                            <i class="fa fa-instagram"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="author-about-section-outer">
    <div class="container">
        <div class="author-about-section-inner">
            <?php if ($author_profile && !empty($author_profile['bio'])) : ?>
                <div class="author-about-section">
                    <h2>About the Author</h2>
                    <div class="author-bio">
                        <?php 
                        // Convert line breaks to paragraphs and preserve formatting
                        echo wpautop(wp_kses_post($author_profile['bio'])); 
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        
            <div class="author-articles">
                <a href="<?php echo esc_url('/posts-by-author/?author=' . urlencode($author->display_name)); ?>" class="author-articles-button">
                    Articles by author
                </a>
            </div>
        
            </div>
            </div>
            </div>
        <?php }

        do_action( 'generate_after_main_content' );
        ?>
    </main>
</div>

<?php
do_action( 'generate_after_primary_content_area' );
generate_construct_sidebars();
get_footer(); 