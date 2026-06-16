/**
 * Thrivemattic Embed System
 *
 * Makes charts, graphs, and tables embeddable on external websites.
 *
 * USAGE:
 * Wrap any chart/graph/table with:
 *   <div data-embed-id="unique-id" data-embed-title="My Chart">
 *     ...chart or table content...
 *   </div>
 *
 * Optional attributes:
 *   data-embed-width="800"    (default: 700)
 *   data-embed-height="500"   (default: 450)
 *   data-embed-align="right"  (default: left — options: left, center, right)
 *
 * The script auto-adds an "Embed" button below each wrapper.
 * When the page is loaded with ?tm_embed=unique-id, it renders
 * only that chart in a clean frame for iframe embedding.
 */
(function () {
    'use strict';

    var EMBED_PARAM = 'tm_embed';
    var SITE_NAME = 'Thrivemattic';

    // Detect mode
    var params = new URLSearchParams(window.location.search);
    var embedId = params.get(EMBED_PARAM);

    if (embedId) {
        initEmbedMode(embedId);
    } else {
        initNormalMode();
    }

    // ================================================================
    //  EMBED MODE — renders a single chart inside an iframe
    // ================================================================
    function initEmbedMode(id) {
        injectCSS(
            '#tm-embed-overlay{position:fixed;top:0;left:0;width:100%;height:100%;' +
            'background:#fff;z-index:999999;overflow:auto;display:flex;flex-direction:column;' +
            'align-items:center;justify-content:flex-start;padding:20px;box-sizing:border-box;}' +
            '#tm-embed-overlay [data-embed-id]{max-width:100%;width:100%;display:block!important;' +
            'visibility:visible!important;opacity:1!important;}' +
            '#tm-embed-overlay canvas{max-width:100%;}' +
            '#tm-embed-overlay table{width:100%;border-collapse:collapse;}' +
            '.tm-embed-attribution{text-align:center;padding:12px 0 4px;font-size:12px;' +
            'color:#6b7280;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;' +
            'border-top:1px solid #e5e7eb;margin-top:auto;width:100%;}' +
            '.tm-embed-attribution a{color:#2563eb;text-decoration:none;font-weight:500;}' +
            '.tm-embed-attribution a:hover{text-decoration:underline;}' +
            '#wpadminbar{display:none!important;}' +
            'html{margin-top:0!important;}'
        );

        window.addEventListener('load', function () {
            var el = document.querySelector('[data-embed-id="' + cssEscape(id) + '"]');

            if (!el) {
                document.body.innerHTML =
                    '<div style="text-align:center;padding:60px 20px;' +
                    'font-family:-apple-system,sans-serif;color:#6b7280;">' +
                    '<p style="font-size:16px;">Chart not found.</p>' +
                    '<a href="' + htmlEscape(pageUrl()) + '" style="color:#2563eb;">' +
                    'Visit ' + SITE_NAME + '</a></div>';
                return;
            }

            // Remove any embed button that was injected in normal-mode CSS
            var sibling = el.nextElementSibling;
            if (sibling && sibling.classList.contains('tm-embed-btn-wrap')) {
                sibling.remove();
            }

            // Build overlay
            var overlay = document.createElement('div');
            overlay.id = 'tm-embed-overlay';
            overlay.appendChild(el);

            // Attribution link
            var attr = document.createElement('div');
            attr.className = 'tm-embed-attribution';
            attr.innerHTML =
                'Source: <a href="' + htmlEscape(pageUrl()) +
                '" target="_blank" rel="noopener">' + SITE_NAME + '</a>';
            overlay.appendChild(attr);

            document.body.appendChild(overlay);

            // Update tab title
            var title = el.getAttribute('data-embed-title');
            if (title) document.title = title + ' \u2014 ' + SITE_NAME;
        });
    }

    // ================================================================
    //  NORMAL MODE — adds Share buttons + single shared modal
    // ================================================================
    var modal = null; // single shared modal element
    var currentIframeCode = ''; // track current embed code for copy

    function initNormalMode() {
        injectCSS(
            /* Share button */
            'button.tm-embed-btn{background:#000!important;color:#fff!important;' +
            'padding:10px 20px!important;border-radius:40px!important;display:inline-flex;align-items:center;' +
            'gap:5px;font-size:12px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;' +
            'border:1px solid #000;cursor:pointer;transition:all .2s;line-height:1;}' +
            'button.tm-embed-btn:hover{background:#fff!important;color:#000!important;}' +
            'button.tm-embed-btn:focus{color:#fff!important;background-color:#000!important;}' +
            '.tm-embed-btn svg{width:14px;height:14px;flex-shrink:0;}' +
            '.tm-embed-btn-wrap{margin-top:20px!important;text-align:left;position:relative;}' +
            '.tm-embed-btn-wrap{margin-top:20px !important;}' +
            '.tm-embed-btn-wrap button.tm-embed-btn{font-size:18px!important;line-height:18px!important;}' +
            '@media screen and (max-width:980px){.tm-embed-btn-wrap button.tm-embed-btn{font-size:16px!important;line-height:16px!important;}}' +

            /* Modal backdrop */
            '.tm-modal-backdrop{display:none;position:fixed;top:0;left:0;width:100%;height:100%;' +
            'background:rgba(0,0,0,0.5);z-index:999999;align-items:center;justify-content:center;' +
            'padding:20px;box-sizing:border-box;}' +
            '.tm-modal-backdrop.tm-open{display:flex;}' +

            /* Modal box */
            '.tm-modal{background:#fff;border-radius:8px;width:100%;max-width:480px;' +
            'box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);overflow:hidden;' +
            'position:relative;max-height:90vh;overflow-y:auto;' +
            'font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;}' +

            /* Preview header */
            '.tm-modal-preview{display:flex;align-items:flex-start;gap:15px;padding:20px 20px 15px;' +
            'border-bottom:1px solid #e5e7eb;}' +
            '.tm-modal-thumb{width:80px;height:60px;min-width:80px;border-radius:4px;' +
            'background:#f3f4f6;overflow:hidden;display:flex;align-items:center;justify-content:center;}' +
            '.tm-modal-thumb img{width:100%;height:100%;object-fit:cover;}' +
            '.tm-modal-thumb svg{width:40px;height:40px;color:#9ca3af;}' +
            '.tm-modal-info{flex:1;padding-right:10px;}' +
            '.tm-modal-page-title{font-size:11px;font-weight:500;color:#6b7280;margin:0 0 4px;line-height:1.3;}' +
            '.tm-modal-title{font-size:14px;font-weight:600;color:#1f2937;margin:0;line-height:1.4;}' +
            '.tm-modal-close{background:none!important;border:none!important;color:#9ca3af!important;' +
            'font-size:22px!important;cursor:pointer;padding:0!important;line-height:1!important;' +
            'width:32px;height:32px;display:flex;align-items:center;justify-content:center;' +
            'border-radius:4px;transition:all .2s;flex-shrink:0;}' +
            '.tm-modal-close:hover{color:#374151!important;background:#f3f4f6!important;}' +

            /* Share section */
            '.tm-modal-share{padding:18px 20px;border-bottom:1px solid #e5e7eb;}' +
            '.tm-modal-label{font-size:11px;font-weight:700;color:#6b7280;margin:0 0 12px;' +
            'text-transform:uppercase;letter-spacing:0.5px;}' +
            '.tm-modal-social{display:flex;gap:8px;}' +
            '.tm-modal-social a{display:inline-flex;align-items:center;justify-content:center;' +
            'padding:10px 0;border-radius:4px;border:none;cursor:pointer;' +
            'font-size:13px;font-weight:600;color:#fff!important;transition:opacity .2s;' +
            'gap:6px;flex:1;text-decoration:none!important;}' +
            '.tm-modal-social a:hover{opacity:0.85;}' +
            '.tm-modal-social a svg{width:16px;height:16px;flex-shrink:0;}' +
            '.tm-modal-social .tm-fb{background:#3b5998;}' +
            '.tm-modal-social .tm-li{background:#0077b5;}' +
            '.tm-modal-social .tm-tw{background:#1da1f2;}' +
            '.tm-modal-social .tm-em{background:#7f8c8d;}' +

            /* Embed section */
            '.tm-modal-embed{padding:18px 20px 20px;}' +
            '.tm-modal textarea.tm-modal-code{margin:0!important;' +
            'border:1px solid #d1d5db!important;padding:10px!important;width:100%;min-height:80px;' +
            'font-size:11px;font-family:"SFMono-Regular",Consolas,"Liberation Mono",Menlo,monospace;' +
            'color:#1f2937;background:#f9fafb;border-radius:4px;resize:vertical;box-sizing:border-box;line-height:1.5;}' +
            '.tm-modal-copy{background:#000!important;color:#fff!important;' +
            'padding:8px 16px!important;border-radius:4px!important;display:inline-flex;align-items:center;' +
            'gap:5px;font-size:12px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;' +
            'border:none;cursor:pointer;transition:all .2s;line-height:1;margin-top:10px;}' +
            '.tm-modal-copy:hover{background:#374151!important;}' +
            '.tm-modal-copy.tm-copied{background:#059669!important;}' +

            '@media screen and (max-width:480px){.tm-modal-social{flex-wrap:wrap;}' +
            '.tm-modal-social a{flex:1 1 45%;}}'
        );

        function setup() {
            if (!modal) createModal();
            var wrappers = document.querySelectorAll('[data-embed-id]');
            for (var i = 0; i < wrappers.length; i++) {
                var w = wrappers[i];
                var next = w.nextElementSibling;
                if (next && next.classList.contains('tm-embed-btn-wrap')) continue;
                addShareButton(w);
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', setup);
        } else {
            setup();
        }

        new MutationObserver(function () { setup(); })
            .observe(document.body, { childList: true, subtree: true });
    }

    // ── Build the single shared modal (appended to body once) ──
    function createModal() {
        var backdrop = document.createElement('div');
        backdrop.className = 'tm-modal-backdrop';
        backdrop.id = 'tm-share-modal';

        backdrop.innerHTML =
            '<div class="tm-modal">' +
                '<div class="tm-modal-preview">' +
                    '<div class="tm-modal-thumb" id="tm-modal-thumb"></div>' +
                    '<div class="tm-modal-info">' +
                        '<p class="tm-modal-page-title" id="tm-modal-page-title"></p>' +
                        '<p class="tm-modal-title" id="tm-modal-title"></p>' +
                    '</div>' +
                    '<button class="tm-modal-close" type="button" aria-label="Close">&#10005;</button>' +
                '</div>' +
                '<div class="tm-modal-share">' +
                    '<p class="tm-modal-label">Share this</p>' +
                    '<div class="tm-modal-social">' +
                        '<a class="tm-fb" id="tm-modal-fb" href="#" target="_blank" rel="noopener noreferrer">' +
                            '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg>' +
                            '<span>Facebook</span></a>' +
                        '<a class="tm-li" id="tm-modal-li" href="#" target="_blank" rel="noopener noreferrer">' +
                            '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg>' +
                            '<span>LinkedIn</span></a>' +
                        '<a class="tm-tw" id="tm-modal-tw" href="#" target="_blank" rel="noopener noreferrer">' +
                            '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>' +
                            '<span>Twitter</span></a>' +
                        '<a class="tm-em" id="tm-modal-em" href="#">' +
                            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>' +
                            '<span>Email</span></a>' +
                    '</div>' +
                '</div>' +
                '<div class="tm-modal-embed">' +
                    '<p class="tm-modal-label">Embed this</p>' +
                    '<textarea class="tm-modal-code" id="tm-modal-code" readonly spellcheck="false"></textarea>' +
                    '<button class="tm-modal-copy" id="tm-modal-copy" type="button">' +
                        '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                        '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>' +
                        '<path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>' +
                        ' Copy to Clipboard</button>' +
                '</div>' +
            '</div>';

        document.body.appendChild(backdrop);
        modal = backdrop;

        // Close on backdrop click
        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) closeModal();
        });

        // Close button
        backdrop.querySelector('.tm-modal-close').addEventListener('click', closeModal);

        // Copy button
        backdrop.querySelector('#tm-modal-copy').addEventListener('click', function () {
            var copyBtn = this;
            var textarea = document.getElementById('tm-modal-code');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(currentIframeCode).then(function () {
                    flashCopied(copyBtn);
                });
            } else {
                textarea.select();
                document.execCommand('copy');
                flashCopied(copyBtn);
            }
        });

        // Close on Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('tm-open')) {
                closeModal();
            }
        });
    }

    function openModal(data) {
        currentIframeCode = data.iframeCode;

        // Page title
        document.getElementById('tm-modal-page-title').textContent = document.title;

        // Title
        document.getElementById('tm-modal-title').textContent = data.title;

        // Thumbnail
        var thumbEl = document.getElementById('tm-modal-thumb');
        thumbEl.innerHTML = data.thumbHTML;

        // Social links
        var shareUrl = data.shareUrl;
        var shareText = data.title + ' \u2014 ' + SITE_NAME;
        document.getElementById('tm-modal-fb').href =
            'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(shareUrl);
        var liEl = document.getElementById('tm-modal-li');
        var liShareUrl = 'https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(shareUrl);
        liEl.href = liShareUrl;
        if (liEl._tmHandler) liEl.removeEventListener('click', liEl._tmHandler);
        liEl._tmHandler = function (e) {
            if (navigator.share) {
                e.preventDefault();
                e.stopImmediatePropagation();
                navigator.share({ title: shareText, text: 'Check this out on LinkedIn', url: shareUrl }).catch(function () {});
                return false;
            }
        };
        liEl.removeAttribute('target');
        liEl.addEventListener('click', liEl._tmHandler, true);
        document.getElementById('tm-modal-tw').href =
            'https://twitter.com/intent/tweet?url=' + encodeURIComponent(shareUrl) + '&text=' + encodeURIComponent(shareText);
        document.getElementById('tm-modal-em').href =
            'mailto:?subject=' + encodeURIComponent(shareText) + '&body=' + encodeURIComponent('Check this out: ' + shareUrl);

        // Embed code
        document.getElementById('tm-modal-code').value = data.iframeCode;

        // Reset copy button
        var copyBtn = document.getElementById('tm-modal-copy');
        copyBtn.innerHTML =
            '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
            '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>' +
            '<path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>' +
            ' Copy to Clipboard';
        copyBtn.classList.remove('tm-copied');

        // Show
        modal.classList.add('tm-open');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        if (modal) {
            modal.classList.remove('tm-open');
            document.body.style.overflow = '';
        }
    }

    // ── Build a thumbnail HTML string from the wrapper ──
    function getThumbnailHTML(wrapper) {
        var canvasEl = wrapper.querySelector('canvas');
        var imgEl = wrapper.querySelector('img');
        var svgEl = wrapper.querySelector('svg');
        if (canvasEl) {
            try {
                return '<img src="' + canvasEl.toDataURL('image/png') + '" style="width:100%;height:100%;object-fit:cover;">';
            } catch (e) { /* fall through */ }
        }
        if (imgEl) {
            return '<img src="' + htmlEscape(imgEl.src) + '" style="width:100%;height:100%;object-fit:cover;">';
        }
        if (svgEl) {
            try {
                var clone = svgEl.cloneNode(true);
                clone.style.cssText = 'width:100%;height:100%;';
                var tmp = document.createElement('div');
                tmp.appendChild(clone);
                return tmp.innerHTML;
            } catch (e) { /* fall through */ }
        }
        // Placeholder
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" ' +
            'stroke-linecap="round" stroke-linejoin="round">' +
            '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>' +
            '<line x1="8" y1="15" x2="8" y2="9"/>' +
            '<line x1="12" y1="15" x2="12" y2="6"/>' +
            '<line x1="16" y1="15" x2="16" y2="11"/></svg>';
    }

    function addShareButton(wrapper) {
        var id = wrapper.getAttribute('data-embed-id');
        var title = wrapper.getAttribute('data-embed-title') || 'Chart';
        var width = wrapper.getAttribute('data-embed-width') || '700';
        var height = wrapper.getAttribute('data-embed-height') || '450';
        var align = wrapper.getAttribute('data-embed-align') || 'left';

        var embedUrl = pageUrl() + '?' + EMBED_PARAM + '=' + encodeURIComponent(id);
        var shareUrl = pageUrl();

        var iframeCode =
            '<!-- ' + SITE_NAME + ' Embed: ' + title + ' -->\n' +
            '<iframe src="' + embedUrl + '"\n' +
            '  width="' + width + '" height="' + height + '"\n' +
            '  frameborder="0" loading="lazy"\n' +
            '  style="border:1px solid #e5e7eb;border-radius:8px;max-width:100%;">\n' +
            '</iframe>';

        var wrap = document.createElement('div');
        wrap.className = 'tm-embed-btn-wrap';
        if (align === 'center' || align === 'right') {
            wrap.style.textAlign = align;
        }

        var btn = document.createElement('button');
        btn.className = 'tm-embed-btn';
        btn.type = 'button';
        btn.innerHTML =
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" ' +
            'stroke-linecap="round" stroke-linejoin="round">' +
            '<circle cx="18" cy="5" r="3"></circle>' +
            '<circle cx="6" cy="12" r="3"></circle>' +
            '<circle cx="18" cy="19" r="3"></circle>' +
            '<line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>' +
            '<line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg> Share';
        btn.setAttribute('aria-label', 'Share ' + title);

        wrap.appendChild(btn);
        wrapper.parentNode.insertBefore(wrap, wrapper.nextSibling);

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            openModal({
                title: title,
                shareUrl: shareUrl,
                iframeCode: iframeCode,
                thumbHTML: getThumbnailHTML(wrapper)
            });
        });
    }

    // ================================================================
    //  Helpers
    // ================================================================
    function flashCopied(btn) {
        btn.innerHTML =
            '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
            '<polyline points="20 6 9 17 4 12"/></svg> Copied!';
        btn.classList.add('tm-copied');
        setTimeout(function () {
            btn.innerHTML =
                '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>' +
                '<path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>' +
                ' Copy to Clipboard';
            btn.classList.remove('tm-copied');
        }, 2000);
    }

    function pageUrl() {
        return window.location.origin + window.location.pathname;
    }

    function injectCSS(css) {
        var s = document.createElement('style');
        s.textContent = css;
        document.head.appendChild(s);
    }

    function htmlEscape(str) {
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(str));
        return d.innerHTML;
    }

    function cssEscape(str) {
        if (window.CSS && CSS.escape) return CSS.escape(str);
        // Fallback: escape anything that's not alphanumeric or hyphen
        return str.replace(/([^\w-])/g, '\\$1');
    }
})();
