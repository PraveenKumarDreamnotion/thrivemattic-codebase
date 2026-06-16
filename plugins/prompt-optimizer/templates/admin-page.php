<div class="wrap">
    <h1><?php esc_html_e( 'Prompt Optimizer', 'prompt-optimizer' ); ?></h1>
    
    <div class="prompt-optimizer-container">
        <div class="prompt-input-section">
            <h2><?php esc_html_e( 'Enter Your Prompt', 'prompt-optimizer' ); ?></h2>
            <textarea id="prompt-input" rows="10" class="large-text"></textarea>
            <button id="analyze-prompt" class="button button-primary">
                <?php esc_html_e( 'Analyze Prompt', 'prompt-optimizer' ); ?>
            </button>
        </div>
        
        <div class="prompt-analysis-section" style="display: none;">
            <h2><?php esc_html_e( 'Analysis Results', 'prompt-optimizer' ); ?></h2>
            <div id="analysis-results"></div>
        </div>

        <div class="prompt-history-section">
            <h2><?php esc_html_e( 'Recent Prompts', 'prompt-optimizer' ); ?></h2>
            <div class="prompt-history-list">
                <?php
                $history = $this->get_prompt_history(5);
                if (!empty($history)) :
                    foreach ($history as $item) :
                        $analysis = json_decode($item->analysis, true);
                        ?>
                        <div class="history-item" data-prompt="<?php echo esc_attr($item->prompt); ?>">
                            <div class="history-prompt"><?php echo esc_html(wp_trim_words($item->prompt, 10)); ?></div>
                            <div class="history-score score-<?php echo esc_attr($this->get_score_class($item->score)); ?>">
                                <?php echo esc_html($item->score); ?>/10
                            </div>
                            <button class="button load-prompt">
                                <?php esc_html_e( 'Load', 'prompt-optimizer' ); ?>
                            </button>
                        </div>
                        <?php
                    endforeach;
                else :
                    ?>
                    <p class="no-history"><?php esc_html_e( 'No prompt history yet.', 'prompt-optimizer' ); ?></p>
                    <?php
                endif;
                ?>
            </div>
        </div>
    </div>
</div> 