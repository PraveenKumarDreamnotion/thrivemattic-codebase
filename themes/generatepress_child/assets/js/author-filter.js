jQuery(document).ready(function($) {
    // Get the author name from URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    const requestAuthor = urlParams.get('author');

    if (requestAuthor && document.getElementById('Posts_By_Author')) {
        // Convert request author to lowercase for case-insensitive comparison
        const requestAuthorLower = decodeURIComponent(requestAuthor).toLowerCase();

        // Get all articles in the Posts_By_Author div
        const articles = $('#Posts_By_Author article');

        // Process each article
        articles.each(function() {
            const postAuthor = $(this).find('p.post-meta span.author.vcard a').text().toLowerCase();
            
            // If author doesn't match, hide the article
            if (postAuthor !== requestAuthorLower) {
                $(this).hide();
            }
        });
    }
}); 