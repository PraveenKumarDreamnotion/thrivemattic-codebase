<!-- Lead Capture Form Section -->
<div class="prompt-optimizer-lead-form" id="prompt-optimizer-lead-form">
    <?php echo do_shortcode('[contact-form-7 id="a06bcef" title="Prompt Optimizer"]'); ?>
</div>

<!-- Tool Section (hidden until form is submitted) -->
<div class="prompt-optimizer-tool" id="prompt-optimizer-tool" style="display: none;">
    <div class="prompt-input-section">
        <h2><?php esc_html_e('Enter Your Prompt', 'prompt-optimizer'); ?></h2>
        <textarea id="prompt-input" rows="10" class="large-text"></textarea>
        <button id="analyze-prompt" class="button button-primary">
            <?php esc_html_e('Analyze Prompt', 'prompt-optimizer'); ?>
        </button>
    </div>

    <div class="prompt-analysis-section" style="display: none;">
        <h2><?php esc_html_e('Analysis Results', 'prompt-optimizer'); ?></h2>
        <div id="analysis-results"></div>
    </div>
</div>
