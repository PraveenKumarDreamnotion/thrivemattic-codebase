jQuery(document).ready(function($) {
    var $commentForm = $('#commentform');
    
    if ($commentForm.length) {
        $commentForm.on('submit', function(e) {
            e.preventDefault();
            
            grecaptcha.ready(function() {
                grecaptcha.execute('6LfLeuQqAAAAAKdfP8UWONW7nTHOXnhpTnfBF3sO', {action: 'submit_comment'})
                    .then(function(token) {
                        $('#comment_recaptcha_response').val(token);
                        $commentForm.off('submit').submit();
                    });
            });
        });
    }
}); 