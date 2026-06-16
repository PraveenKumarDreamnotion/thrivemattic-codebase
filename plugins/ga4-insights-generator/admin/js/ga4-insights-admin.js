(function($) {
    'use strict';

    // Initialize when document is ready
    $(document).ready(function() {
        console.log('GA4 Insights: Admin script initialized');

        try {
            // Use event delegation for the generate report button
            $(document).on('click', '#ga4-insights-generate-report', function(e) {
                e.preventDefault();
                console.log('GA4 Insights: Generate Report button clicked');
                
                try {
                    // Get form data if it exists
                    const formData = $(this).closest('form').serializeArray();
                    
                    // Convert formData to a more readable object for logging
                    const requestData = {
                        action: 'ga4_insights_generate_report',
                        nonce: ga4_insights_admin.nonce
                    };
                    
                    formData.forEach(item => {
                        requestData[item.name] = item.value;
                    });

                    // Log the request data in a formatted way
                    console.log('GA4 Insights - AJAX Request Data:', {
                        action: requestData.action,
                        nonce: requestData.nonce,
                        property_id: requestData.property_id || null,
                        property_name: requestData.property_name || null,
                        days: requestData.days || null,
                        comparison: requestData.comparison || false
                    });

                    // Make the AJAX request
                    $.ajax({
                        url: ga4_insights_admin.ajax_url,
                        type: 'POST',
                        data: requestData,
                        beforeSend: function() {
                            console.log('GA4 Insights: Sending AJAX request for report generation');
                        },
                        success: function(response) {
                            console.log('GA4 Insights: AJAX request successful', response);
                            if (response.success) {
                                console.log('GA4 Insights: Report generated successfully');
                            } else {
                                console.error('GA4 Insights: Report generation failed', response.data);
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('GA4 Insights: AJAX request failed', {
                                status: status,
                                error: error,
                                response: xhr.responseText
                            });
                        }
                    });
                } catch (error) {
                    console.error('GA4 Insights: Error processing form data:', error);
                }
            });

            // Handle view report button click
            $('.view-report').on('click', function() {
                var reportId = $(this).data('report-id');
                viewReport(reportId);
            });

            // Handle delete report button click
            $('.delete-report').on('click', function() {
                if (!confirm(ga4_insights_admin.i18n.confirm_delete)) {
                    return;
                }

                var reportId = $(this).data('report-id');
                var row = $(this).closest('tr');

                $.ajax({
                    url: ga4_insights_admin.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'ga4_insights_delete_report',
                        report_id: reportId,
                        nonce: ga4_insights_admin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            row.fadeOut(400, function() {
                                $(this).remove();
                                if ($('tbody tr').length === 0) {
                                    location.reload();
                                }
                            });
                        } else if (response.data) {
                            alert(response.data);
                        }
                    },
                    error: function(xhr) {
                        var message = xhr.responseJSON && xhr.responseJSON.data ? 
                                    xhr.responseJSON.data : 
                                    ga4_insights_admin.i18n.error;
                        alert(message);
                    }
                });
            });

            // Handle modal close button
            $('.ga4-insights-modal-close').on('click', function() {
                $('#ga4-insights-report-modal').hide();
            });

            // Close modal when clicking outside
            $(window).on('click', function(event) {
                var modal = $('#ga4-insights-report-modal');
                if (event.target === modal[0]) {
                    modal.hide();
                }
            });

            // Initialize report interactions
            function initReportInteractions() {
                // Add any interactive features for the report here
                $('.metric-card').hover(
                    function() {
                        $(this).addClass('hover');
                    },
                    function() {
                        $(this).removeClass('hover');
                    }
                );

                // Initialize tooltips or other interactive elements
                if (typeof tippy !== 'undefined') {
                    tippy('[data-tippy-content]');
                }
            }

            // Handle API key validation
            $('#validate-openai-key').on('click', function() {
                var button = $(this);
                var apiKey = $('#ga4_insights_openai_api_key').val();

                if (!apiKey) {
                    alert('Please enter an API key first.');
                    return;
                }

                button.prop('disabled', true)
                      .text('Validating...');

                $.ajax({
                    url: ga4_insights_admin.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'ga4_insights_validate_openai_key',
                        api_key: apiKey,
                        nonce: ga4_insights_admin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('API key is valid!');
                        } else {
                            alert('Invalid API key: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Failed to validate API key. Please try again.');
                    },
                    complete: function() {
                        button.prop('disabled', false)
                              .text('Validate API Key');
                    }
                });
            });

            function viewReport(reportId) {
                var modal = jQuery('#ga4-insights-report-modal');
                var content = jQuery('#ga4-insights-report-content');
                
                content.html('<p class="loading">Loading report...</p>');
                modal.show();

                jQuery.ajax({
                    url: ga4_insights_admin.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'ga4_insights_get_report',
                        report_id: reportId,
                        nonce: ga4_insights_admin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            content.html(response.data);
                        } else {
                            content.html('<p class="error">' + (response.data || 'Failed to load report') + '</p>');
                        }
                    },
                    error: function(xhr) {
                        content.html('<p class="error">Failed to load report. Please try again.</p>');
                    }
                });
            }
        } catch (error) {
            console.error('GA4 Insights: Error initializing admin script:', error);
        }
    });
})(jQuery); 