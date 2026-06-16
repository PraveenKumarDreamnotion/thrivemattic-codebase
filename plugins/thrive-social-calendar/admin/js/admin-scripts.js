jQuery(document).ready(function($) {
    $('#tsc_openai_api_key').on('change', function() {
        const apiKey = $(this).val();
        const statusDiv = $('#tsc-api-key-status');
        
        if (!apiKey) {
            statusDiv.html('<div class="notice notice-error inline"><p>API key cannot be empty</p></div>');
            return;
        }

        statusDiv.html('<div class="notice notice-info inline"><p>Verifying API key...</p></div>');
        
        console.log('OpenAI API Key Verification Request:', {
            action: 'tsc_verify_api_key',
            api_key: apiKey.substring(0, 5) + '...'
        });
        
        $.ajax({
            url: tscAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'tsc_verify_api_key',
                nonce: tscAdmin.nonce,
                api_key: apiKey
            },
            success: function(response) {
                if (response.success && response.data.valid) {
                    statusDiv.html('<div class="notice notice-success inline"><p>API key is valid!</p></div>');
                } else {
                    statusDiv.html('<div class="notice notice-error inline"><p>Invalid API key</p></div>');
                }
            },
            error: function() {
                statusDiv.html('<div class="notice notice-error inline"><p>Error verifying API key</p></div>');
            }
        });
    });
}); 