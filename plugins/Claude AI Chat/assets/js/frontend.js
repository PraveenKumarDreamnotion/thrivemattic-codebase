(function($) {
    'use strict';

    class WPClaudeAssistant {
        constructor() {
            this.form = $('#wp-claude-form');
            this.messages = $('#wp-claude-messages');
            this.input = $('#wp-claude-message');
            this.resetBtn = $('.wp-claude-reset');
            this.container = $('#wp-claude-assistant');
            this.fileInput = $('#wp-claude-file');
            this.fileInfo = $('.wp-claude-file-info');
            this.verifyForm = $('#wp-claude-verify-form');
            this.chatInterface = $('.wp-claude-chat');

            this.bindEvents();
            this.scrollToBottom();
            this.checkStoredUser();
            this.bindVerificationEvents();
            this.setupRecoveryHandler();
        }

        bindEvents() {
            this.form.on('submit', (e) => this.handleSubmit(e));
            this.resetBtn.on('click', () => this.handleReset());
            this.input.on('keydown', (e) => this.handleKeyPress(e));
            this.fileInput.on('change', (e) => this.handleFileSelect(e));
        }

        handleSubmit(e) {
            e.preventDefault();

            const message = this.input.val().trim();
            if (!message) return;

            const formData = new FormData();
            formData.append('action', 'wp_claude_assistant_message');
            formData.append('message', message);
            formData.append('nonce', wpClaudeAssistant.nonce);

            if (this.fileInput[0].files.length > 0) {
                formData.append('file', this.fileInput[0].files[0]);
            }

            this.container.addClass('wp-claude-loading');
            this.input.prop('disabled', true);

            this.appendMessage('user', message);
            this.scrollToBottom();
            this.input.val('');
            this.fileInput.val('');
            this.fileInfo.empty();

            this.sendMessage(formData);
        }

        handleReset() {
            if (confirm('Are you sure you want to reset the chat?')) {
                this.resetChat();
            }
        }

        handleKeyPress(e) {
            if ((e.ctrlKey || e.metaKey) && e.keyCode === 13) {
                this.form.submit();
            }
        }

        handleFileSelect(e) {
            const file = e.target.files[0];
            if (!file) {
                this.fileInfo.empty();
                return;
            }

            if (file.size > 5 * 1024 * 1024) {
                this.fileInfo.html(`<div class="wp-claude-file-error">
                    ${wpClaudeAssistant.i18n.fileTooLarge}
                </div>`);
                this.fileInput.val('');
                return;
            }

            const fileSize = (file.size / 1024).toFixed(1);
            this.fileInfo.html(`
                <span>${file.name}</span>
                <span class="file-size">(${fileSize} KB)</span>
            `);
        }

        sendMessage(formData) {
            $.ajax({
                url: wpClaudeAssistant.ajaxUrl,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: (response) => {
                    if (response.success) {
                        this.appendMessage('assistant', response.data.message);
                    } else {
                        this.appendError(response.data.message);
                    }
                },
                error: () => {
                    this.appendError(wpClaudeAssistant.i18n.error);
                },
                complete: () => {
                    this.container.removeClass('wp-claude-loading');
                    this.input.prop('disabled', false);
                    this.input.focus();
                    this.scrollToBottom();
                }
            });
        }

        resetChat() {
            $.ajax({
                url: wpClaudeAssistant.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'wp_claude_assistant_reset',
                    nonce: wpClaudeAssistant.nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.messages.empty();
                    }
                }
            });
        }

        appendMessage(role, content, timestamp = null) {
            const time = timestamp ? 
                new Date(timestamp * 1000).toLocaleTimeString() : 
                new Date().toLocaleTimeString();

            const html = `
                <div class="wp-claude-message message-${role}">
                    <div class="message-content">${content}</div>
                    <div class="message-time">${time}</div>
                </div>
            `;
            this.messages.append(html);
            
            if (window.Prism) {
                Prism.highlightAllUnder(this.messages[0]);
            }
        }

        appendError(message) {
            const error = `<div class="wp-claude-error">${wpClaudeAssistant.i18n.error} ${message}</div>`;
            this.messages.append(error);
        }

        scrollToBottom() {
            this.messages.scrollTop(this.messages[0].scrollHeight);
        }

        checkStoredUser() {
            // First check if session is already verified
            $.ajax({
                url: wpClaudeAssistant.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'wp_claude_assistant_check_session',
                    nonce: wpClaudeAssistant.nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.showChatInterface();
                    } else {
                        // Try cookie if session not verified
                        const userData = this.getCookie('wp_claude_user');
                        if (userData) {
                            try {
                                const { name, email } = JSON.parse(atob(userData));
                                this.verifyUser(name, email);
                            } catch (e) {
                                this.showVerificationForm();
                            }
                        } else {
                            this.showVerificationForm();
                        }
                    }
                },
                error: () => {
                    this.showVerificationForm();
                }
            });
        }

        bindVerificationEvents() {
            this.verifyForm.on('submit', (e) => this.handleVerification(e));
        }

        handleVerification(e) {
            e.preventDefault();
            
            const name = $('#user-name').val().trim();
            const email = $('#user-email').val().trim();

            // Validate email domain
            if (!email.endsWith('@dreamnotion.com')) {
                this.showVerificationError('Please use your @dreamnotion.com email address');
                return;
            }

            this.verifyUser(name, email);
        }

        verifyUser(name, email, skipAjax = false) {
            if (!skipAjax) {
                $.ajax({
                    url: wpClaudeAssistant.ajaxUrl,
                    method: 'POST',
                    data: {
                        action: 'wp_claude_assistant_verify',
                        name: name,
                        email: email,
                        nonce: wpClaudeAssistant.nonce
                    },
                    success: (response) => {
                        if (response.success) {
                            this.showChatInterface();
                        } else {
                            this.showVerificationError(response.data.message || 'Verification failed');
                        }
                    },
                    error: (xhr, status, error) => {
                        console.error('Verification error:', error);
                        this.showVerificationError('An error occurred during verification. Please try again.');
                    }
                });
            } else {
                this.showChatInterface();
            }
        }

        showChatInterface() {
            $('.wp-claude-verification').hide();
            this.chatInterface.show();
            this.container.addClass('verified');
            this.loadChatHistory();
        }

        showVerificationError(message) {
            const error = `<div class="verification-error">${message}</div>`;
            this.verifyForm.find('.verification-error').remove();
            this.verifyForm.append(error);
        }

        getCookie(name) {
            const match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
            return match ? match[2] : null;
        }

        showVerificationForm() {
            $('.wp-claude-verification').show();
            this.chatInterface.hide();
            this.container.removeClass('verified');
        }

        loadChatHistory() {
            const messages = this.messages;
            messages.empty();
            messages.append('<div class="wp-claude-loading">Loading chat history...</div>');

            $.ajax({
                url: wpClaudeAssistant.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'wp_claude_assistant_get_history',
                    nonce: wpClaudeAssistant.nonce
                },
                success: (response) => {
                    messages.find('.wp-claude-loading').remove();
                    if (response.success && response.data.history) {
                        console.log('Loading chat history:', response.data.history); // Debug log
                        if (response.data.history.length > 0) {
                            response.data.history.forEach(message => {
                                this.appendMessage(
                                    message.role, 
                                    message.content,
                                    message.time
                                );
                            });
                            this.scrollToBottom();
                        }
                    }
                },
                error: (xhr, status, error) => {
                    console.error('Failed to load chat history:', error); // Debug log
                    messages.find('.wp-claude-loading').remove();
                    this.appendError('Failed to load chat history');
                }
            });
        }

        setupRecoveryHandler() {
            // Handle page visibility changes
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    this.recoverSession();
                }
            });

            // Handle online/offline status
            window.addEventListener('online', () => {
                this.recoverSession();
            });
        }

        recoverSession() {
            $.ajax({
                url: wpClaudeAssistant.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'wp_claude_assistant_recover_session',
                    nonce: wpClaudeAssistant.nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.loadChatHistory();
                    } else {
                        this.showVerificationForm();
                    }
                }
            });
        }
    }

    $(document).ready(() => {
        new WPClaudeAssistant();
    });

})(jQuery); 