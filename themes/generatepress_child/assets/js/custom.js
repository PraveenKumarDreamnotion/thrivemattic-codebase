jQuery(document).ready(function($) {
    // Check if we're on a single post page
    if ($('body.single-post').length) {
        // Get the content from the post-meta-line
        var metaContent = $('body.single.single-post main .post-meta-line span.category-links').html();
        var tagContent = $('body.single.single-post main .post-meta-line span.tag-links').html();
        
        // Replace the content in the footer meta
        if (metaContent) {
            $('body.single.single-post main footer.entry-meta span.cat-links').html(metaContent);
        }
        
        // Replace the content in the footer meta tags
        if (tagContent) {
            $('body.single.single-post main footer.entry-meta span.tags-links').html(tagContent);
        }

        // Get theme directory URL from PHP
        // var themeUrl = document.querySelector('body').getAttribute('data-theme-url');
        
        // Replace nav-previous content with back icon
        $('body.single.single-post main footer.entry-meta nav#nav-below .nav-previous span.gp-icon').html(
            '<span class="category-links"><img src="/wp-content/themes/generatepress_child/assets/images/back.png" alt="Back Icon"></span>'
        );
        $('body.single.single-post main footer.entry-meta nav#nav-below .nav-next span.gp-icon').html(
            '<span class="category-links"><img src="/wp-content/themes/generatepress_child/assets/images/arrow_2.png" alt="Back Icon"></span>'
        );
    }
}); 

document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('wpcf7submit', function (event) {
      // Remove loading state after submission
      const submitButton = event.target.querySelector('.cf7-submit');
      if (submitButton) {
        submitButton.classList.remove('loading');
      }
    });
  
    document.querySelectorAll('.wpcf7 form').forEach(function (form) {
      const submitButton = form.querySelector('.cf7-submit');
      if (submitButton) {
        form.addEventListener('submit', function () {
          submitButton.classList.add('loading');
        });
      }
    });
  });
  