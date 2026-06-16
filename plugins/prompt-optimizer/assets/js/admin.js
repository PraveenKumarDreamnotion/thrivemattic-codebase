jQuery(document).ready(function($) {
    const $analyzeBtn = $('#analyze-prompt');
    const $promptInput = $('#prompt-input');
    const $analysisSection = $('.prompt-analysis-section');
    const $analysisResults = $('#analysis-results');
    const $leadForm = $('#prompt-optimizer-lead-form');
    const $toolSection = $('#prompt-optimizer-tool');

    // Listen for CF7 form submission events
    // wpcf7mailsent fires when mail succeeds, wpcf7submit fires always after submission
    function handleFormSuccess(event) {
        if (event.detail && event.detail.contactFormId == 4436) {
            // For wpcf7submit, check the status is acceptable
            if (event.type === 'wpcf7submit') {
                var status = event.detail.status;
                if (status !== 'mail_sent' && status !== 'mail_failed') {
                    return; // Validation error etc, don't show tool
                }
            }
            $leadForm.slideUp(400, function() {
                $toolSection.slideDown(400);
            });
        }
    }
    document.addEventListener('wpcf7mailsent', handleFormSuccess, false);
    document.addEventListener('wpcf7submit', handleFormSuccess, false);

    // Analyze button click handler
    $analyzeBtn.on('click', function() {
        const prompt = $promptInput.val().trim();

        if (!prompt) {
            showError(promptOptimizerData.strings.empty);
            return;
        }

        analyzePrompt(prompt);
    });

    function analyzePrompt(prompt) {
        // Show loading indicator
        $analyzeBtn.prop('disabled', true);
        $analysisSection.hide();
        // Remove any previous loader, then add a new one after the button
        $('.prompt-optimizer-loader').remove();
        $analyzeBtn.after(
            '<div class="prompt-optimizer-loader">' +
                '<span class="po-spinner"></span>' +
                '<span>Analyzing your prompt...</span>' +
            '</div>'
        );

        $.ajax({
            url: promptOptimizerData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'analyze_prompt',
                nonce: promptOptimizerData.nonce,
                prompt: prompt
            },
            success: function(response) {
                if (response.success && response.data) {
                    displayResults(response.data.results);
                } else {
                    showError(response.data?.message || promptOptimizerData.strings.error);
                }
            },
            error: function() {
                showError(promptOptimizerData.strings.error);
            },
            complete: function() {
                $analyzeBtn.prop('disabled', false);
                $('.prompt-optimizer-loader').remove();
            }
        });
    }

    function displayResults(analysis) {
        let html = '<div class="analysis-summary">';
        let totalScore = 0;
        let criteriaCount = 0;

        for (const [category, result] of Object.entries(analysis)) {
            totalScore += result.score;
            criteriaCount++;

            html += `
                <div class="analysis-item">
                    <h3>${escapeHtml(capitalize(category))}
                        <span class="analysis-score score-${getScoreClass(result.score)}">
                            ${result.score}/10
                        </span>
                    </h3>
                    <div class="feedback-list">
                        ${result.feedback.length ?
                            '<ul>' + result.feedback.map(item => `<li>${escapeHtml(item)}</li>`).join('') + '</ul>' :
                            '<p class="no-issues">&#10003; No issues found</p>'
                        }
                    </div>
                </div>
            `;
        }

        const averageScore = Math.round(totalScore / criteriaCount);
        html = `
            <div class="overall-score score-${getScoreClass(averageScore)}">
                Overall Score: ${averageScore}/10
            </div>
        ` + html + '</div>';

        $analysisResults.html(html);
        $analysisSection.fadeIn();

        // Scroll to results
        $('html, body').animate({
            scrollTop: $analysisSection.offset().top - 50
        }, 500);
    }

    function showError(message) {
        const html = `
            <div class="notice notice-error">
                <p>${escapeHtml(message)}</p>
            </div>
        `;

        $analysisResults.html(html);
        $analysisSection.fadeIn();
    }

    // Helper functions
    function capitalize(string) {
        return string.charAt(0).toUpperCase() + string.slice(1);
    }

    function getScoreClass(score) {
        if (score >= 8) return 'good';
        if (score >= 5) return 'warning';
        return 'poor';
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
});
