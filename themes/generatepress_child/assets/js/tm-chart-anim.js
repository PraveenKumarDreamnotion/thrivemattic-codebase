/**
 * TM Chart scroll-in animations (site-wide, singular only).
 * Scoped to chart wrappers [data-embed-id] so it never touches non-chart content.
 *  - bar grow:   inline width:% fills (1..99%, no canvas inside) grow from 0
 *  - count-up:   large numeric stat text counts 0 -> value (exact original restored)
 *  - canvas:     *__canvas Chart.js charts replay entry animation (reset+update)
 *  - card fade:  .ig / .tm-bars / *__canvas cards fade-up (covers scatter, etc.)
 * Safe: skips embed mode, reduced-motion, and no-IntersectionObserver. No layout shift
 * (bar tracks + canvas wraps have fixed height). Page tm/chart canvases (no class) and
 * post 4800 (#ig1Chart, no .ig/.tm-bars/__canvas card) keep their own animation.
 *
 * Section 5 (report-page parity) is gated to /indian-colleges-digital-readiness-*-report/ only and
 * reproduces the reference report's .reveal scroll-in + [data-count] count-up behaviour
 * for the design-system stat classes (.hero-stat__value/.stat-box__value) and content
 * blocks. It never runs on any other page.
 */
(function () {
  if (location.search.indexOf('tm_embed') !== -1) return;
  if (!('IntersectionObserver' in window)) return;
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  var EASE = 'cubic-bezier(.22,.61,.36,1)';

  function makeIO(cb, margin, threshold) {
    return new IntersectionObserver(function (entries) {
      entries.forEach(function (e) { if (e.isIntersecting) { cb(e.target); this.unobserve(e.target); } }, this);
    }, { rootMargin: margin || '0px 0px -8% 0px', threshold: threshold || 0.01 });
  }

  /* ---------------- 1. BAR GROW ---------------- */
  var barIO = makeIO(function (bar) {
    requestAnimationFrame(function () { bar.style.width = bar.getAttribute('data-tm-w'); });
  });
  var widthRe = /^(\d{1,2}(?:\.\d+)?)%$/;   // 0..99(.x)% only — excludes 100%
  [].forEach.call(document.querySelectorAll('[data-embed-id] [style*="width"]'), function (el) {
    var w = (el.style.width || '').trim();
    if (!widthRe.test(w)) return;
    if (el.querySelector('canvas')) return;            // not a chart container
    el.setAttribute('data-tm-w', w);
    el.style.transition = 'width .9s ' + EASE;
    el.style.width = '0';
    barIO.observe(el);
  });

  /* ---------------- 2. COUNT-UP ---------------- */
  /* Whole text must be a pure number token (optional ₹/$/+ prefix, optional %/+ suffix).
     Anchored + no letters allowed, so sentences/titles containing a number are NOT matched. */
  var numRe = /^([₹$]?\+?)(\d[\d,]*(?:\.\d+)?)([%+]?)$/;   // prefix, number, suffix
  function fmt(n, decimals, comma) {
    var s = n.toFixed(decimals);
    if (comma) { var parts = s.split('.'); parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ','); s = parts.join('.'); }
    return s;
  }
  var countIO = makeIO(function (el) {
    var target = parseFloat(el.getAttribute('data-tm-n'));
    var decimals = parseInt(el.getAttribute('data-tm-dec'), 10) || 0;
    var comma = el.getAttribute('data-tm-comma') === '1';
    var pre = el.getAttribute('data-tm-pre') || '';
    var suf = el.getAttribute('data-tm-suf') || '';
    var orig = el.getAttribute('data-tm-orig');
    var dur = 1100, t0 = null;
    function step(ts) {
      if (t0 === null) t0 = ts;
      var p = Math.min((ts - t0) / dur, 1);
      var eased = 1 - Math.pow(1 - p, 3);                 // easeOutCubic
      el.textContent = pre + fmt(target * eased, decimals, comma) + suf;
      if (p < 1) requestAnimationFrame(step);
      else el.textContent = orig;                         // exact original at end
    }
    requestAnimationFrame(step);
  });
  [].forEach.call(document.querySelectorAll('[data-embed-id] *'), function (el) {
    if (el.children.length) return;                       // leaf only
    if (el.hasAttribute('data-tm-orig')) return;          // already claimed
    var txt = (el.textContent || '').trim();
    var m = txt.match(numRe);
    if (!m) return;
    var numStr = m[2];
    var val = parseFloat(numStr.replace(/,/g, ''));
    if (!isFinite(val) || val === 0) return;              // skip non-numbers and plain 0
    if (parseFloat(getComputedStyle(el).fontSize) < 22) return;   // big stats only
    el.setAttribute('data-tm-orig', txt);
    el.setAttribute('data-tm-n', val);
    el.setAttribute('data-tm-dec', (numStr.split('.')[1] || '').length);
    el.setAttribute('data-tm-comma', /,/.test(numStr) ? '1' : '0');
    el.setAttribute('data-tm-pre', m[1] || '');
    el.setAttribute('data-tm-suf', m[3] || '');
    el.textContent = (m[1] || '') + fmt(0, (numStr.split('.')[1] || '').length, false) + (m[3] || '');
    countIO.observe(el);
  });

  /* ---------------- 3. CANVAS (Chart.js) reset+update ---------------- */
  (function canvasGrow() {
    if (!window.Chart || !window.Chart.getChart) return setTimeout(canvasGrow, 80);
    var cIO = makeIO(function (cv) {
      var ch = window.Chart.getChart(cv);
      if (ch) { try { ch.reset(); ch.update(); } catch (e) {} }
    });
    // Skip canvases that defer their own init to IntersectionObserver (data-tmself) —
    // they replay their built-in entry animation on scroll; reset+update would double-fire.
    [].forEach.call(document.querySelectorAll('[data-embed-id] canvas[class*="__canvas"]:not([data-tmself])'), function (cv) { cIO.observe(cv); });
  })();

  /* ---------------- 4. CARD FADE (scatter + general polish) ---------------- */
  var cards = [];
  function add(el) { if (el && cards.indexOf(el) === -1) cards.push(el); }
  [].forEach.call(document.querySelectorAll('.ig, .tm-bars'), add);
  [].forEach.call(document.querySelectorAll('canvas[class*="__canvas"]'), function (cv) {
    var m = cv.className.match(/([\w-]+)__canvas/);
    add(m ? cv.closest('.' + m[1]) : cv.parentElement);
  });
  var fadeIO = makeIO(function (card) { card.style.opacity = '1'; card.style.transform = 'none'; });
  cards.forEach(function (card) {
    card.style.opacity = '0';
    card.style.transform = 'translateY(14px)';
    card.style.transition = 'opacity .7s ease, transform .7s ' + EASE;
    card.style.willChange = 'opacity, transform';
    fadeIO.observe(card);
  });

  /* ---------------- 5. REPORT-PAGE PARITY (reference .reveal + [data-count]) ----------------
     Scoped strictly to the five NIRF college research report pages by pathname so it can
     never affect any other singular page (e.g. blog posts that also use .wp-block-heading).
     Reproduces the production reference's two behaviours that were dropped when the pages
     were rebuilt as Gutenberg blocks:
       (a) count-up of design-system stat numbers (incl. suffixed: 121/124, 65.6/100, 97.6%, 526 days)
       (b) scroll-in fade-up "reveal" of content blocks. */
  if (/\/indian-colleges-digital-readiness-[a-z0-9-]+-report\/?$/.test(location.pathname)) {
    var root = document.querySelector('.inside-article') || document.querySelector('.entry-content') || document.body;

    // Like makeIO, but also fires for an element that has been scrolled PAST (top above the
    // viewport). Guards against a fast scroll / anchor-jump coalescing the "entering" event and
    // leaving a counter at 0 or a block invisible. Still observed elements below the fold stay
    // pending (correct). Used for count-up + reveal; sections 1–4 keep the entering-only makeIO.
    function makePassIO(cb, margin, threshold) {
      return new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
          if (e.isIntersecting || (e.boundingClientRect && e.boundingClientRect.top < 1)) {
            cb(e.target); this.unobserve(e.target);
          }
        }, this);
      }, { rootMargin: margin || '0px 0px -8% 0px', threshold: threshold || 0.01 });
    }

    /* (a) Count-up for design-system stat values. The number animates; the suffix stays put.
       Two markups occur: a bare leaf ("124", "1.67", "−0.05") OR a leading text node followed
       by a <small> suffix ("121<small>/124</small>", "97.6<small>%</small>"). In the second
       case only the leading number text node is animated, so the <small> suffix is untouched.
       Mirrors the reference data-count/data-suffix behaviour (easeOutCubic, 1100ms). */
    var rangeRe = /\d\s*[–—-]\s*\d/;                    // "45–90" range → not a single stat
    var statRe  = /^([−-]?)(\d[\d,]*(?:\.\d+)?)(.*)$/;  // sign, number, trailing in-text suffix
    function numberNode(el) {
      if (el.children.length === 0) return el;          // whole element holds the number
      var f = el.firstChild;                            // "121<small>/124</small>" → animate "121"
      if (f && f.nodeType === 3 && /\d/.test(f.nodeValue)) return f;
      return null;
    }
    function nodeText(n) { return n.nodeType === 3 ? n.nodeValue : n.textContent; }
    function setNodeText(n, s) { if (n.nodeType === 3) { n.nodeValue = s; } else { n.textContent = s; } }
    function fmtStat(absVal, decimals, comma, signGlyph) {
      var s;
      if (decimals > 0) { s = absVal.toFixed(decimals); }
      else { s = comma ? Math.round(absVal).toLocaleString('en-IN') : String(Math.round(absVal)); }
      return signGlyph + s;
    }
    var statIO = makePassIO(function (el) {
      var node = numberNode(el); if (!node) return;
      var target  = parseFloat(el.getAttribute('data-tm-n'));
      var decimals = parseInt(el.getAttribute('data-tm-dec'), 10) || 0;
      var comma   = el.getAttribute('data-tm-comma') === '1';
      var suf     = el.getAttribute('data-tm-suf') || '';
      var sign    = el.getAttribute('data-tm-sign') || '';
      var orig    = el.getAttribute('data-tm-orig');
      var absT = Math.abs(target), dur = 1100, t0 = null;
      function step(ts) {
        if (t0 === null) t0 = ts;
        var p = Math.min((ts - t0) / dur, 1);
        var eased = 1 - Math.pow(1 - p, 3);                 // easeOutCubic (matches reference)
        setNodeText(node, fmtStat(absT * eased, decimals, comma, sign) + suf);
        if (p < 1) requestAnimationFrame(step);
        else setNodeText(node, orig);                       // exact original at end
      }
      requestAnimationFrame(step);
    }, '0px 0px -10% 0px', 0.35);
    [].forEach.call(root.querySelectorAll('.hero-stat__value, .stat-box__value'), function (el) {
      if (el.hasAttribute('data-tm-orig')) return;          // already claimed by section 2
      var node = numberNode(el); if (!node) return;
      var raw = nodeText(node).trim();
      if (rangeRe.test(raw)) return;                        // ranges like 45–90 — leave static
      var m = raw.match(statRe);
      if (!m) return;
      var inlineSuf = m[3] || '';                           // any suffix sharing the number node
      // A same-node suffix may contain digits only when it is a "/NNN" denominator (e.g. /124).
      if (/\d/.test(inlineSuf) && inlineSuf.charAt(0) !== '/') return;
      var sign = (m[1] === '-' || m[1] === '−') ? '−' : ''; // normalise to minus glyph
      var numStr = m[2];
      var val = parseFloat((sign ? '-' : '') + numStr.replace(/,/g, ''));
      if (!isFinite(val) || val === 0) return;              // plain 0 has nothing to animate
      var dec = (numStr.split('.')[1] || '').length;
      var comma = /,/.test(numStr) || Math.abs(val) >= 1000; // en-IN grouping for large integers
      el.setAttribute('data-tm-orig', raw);
      el.setAttribute('data-tm-n', val);
      el.setAttribute('data-tm-dec', dec);
      el.setAttribute('data-tm-comma', comma ? '1' : '0');
      el.setAttribute('data-tm-suf', inlineSuf);
      el.setAttribute('data-tm-sign', sign);
      setNodeText(node, fmtStat(0, dec, comma, '') + inlineSuf);   // start at 0 (+ any same-node suffix)
      statIO.observe(el);
      // A counter inside a tab pane the page hides (display:none / height:0) simply never
      // intersects until the pane is opened — then the observer fires and it counts up, exactly
      // as in the reference (whose hidden counters are authored as "0" and animate on reveal).
    });

    /* (b) Scroll-in reveal fade-up of content blocks. Progressive enhancement: elements are
       only hidden by JS, so a JS failure or reduced-motion leaves everything visible. */
    var revealSel = '.tm-section-label, .tm-section-title, .tm-section-intro, .finding-kicker, ' +
                    '.finding-body, .stat-box-grid, .scorecard, .win-card, ' +
                    '.dtable, .wp-block-table, .hero-stat, .wp-block-heading';
    var nodes = [].slice.call(root.querySelectorAll(revealSel));
    function hasAncestorInSet(el) {
      var p = el.parentElement;
      while (p) { if (nodes.indexOf(p) !== -1) return true; p = p.parentElement; }
      return false;
    }
    var vh = window.innerHeight || document.documentElement.clientHeight;
    var revealIO = makePassIO(function (el) { el.style.opacity = '1'; el.style.transform = 'none'; }, '0px 0px -8% 0px', 0.05);
    nodes.forEach(function (el) {
      if (el.offsetParent === null) return;                 // skip display:none (inactive tab panes)
      if (el.querySelector('canvas')) return;               // NEVER fade a chart/graph block — the opacity
                                                            // fade would mask the Chart.js entry animation
                                                            // (bars growing / doughnut sweep). Charts animate
                                                            // via their own init instead, fully visible.
      if (hasAncestorInSet(el)) return;                     // avoid nested double-reveal
      var r = el.getBoundingClientRect();
      if (r.top < vh && r.bottom > 0) return;               // already on-screen at load → no flash, no hide
      el.style.opacity = '0';
      el.style.transform = 'translateY(22px)';
      el.style.transition = 'opacity .7s ease, transform .7s ' + EASE;
      el.style.willChange = 'opacity, transform';
      revealIO.observe(el);
    });

    /* (c) Chart entry-animation REPLAY. The report charts are created by their own inline
       IntersectionObserver scripts calling new Chart(). Chart.js v4 SKIPS the entry animation
       when new Chart() runs post-load in an IO callback — which is what happens on the live
       site whenever JS is delayed (logged-in admin bar / builder, heavier real-browser load),
       so the charts pop in fully drawn instead of growing/sweeping. (A fast logged-out load can
       init them early enough to animate, masking it.) Forcing reset()+update() once the chart
       exists and is in view replays a single clean entry animation in every case — the same
       technique section 3 already uses for *__canvas charts (which these report charts are not).
       reset() zeroes whatever the create drew, so there is no double animation. */
    var replayIO = makePassIO(function (cv) {
      function doReplay() {
        var tries = 0;
        (function go() {
          var ch = (window.Chart && window.Chart.getChart) ? window.Chart.getChart(cv) : null;
          if (ch) { try { ch.reset(); ch.update(); } catch (e) {} return; }
          if (tries++ < 40) setTimeout(go, 80);          // wait for the inline script to create it
        })();
      }
      // rAF (and thus Chart.js animation) is paused while the tab is hidden; a replay fired then
      // would just jump to the end (pop). If hidden, defer the replay until the tab is shown so
      // the user actually sees it animate. Covers loading the page in a background tab.
      if (document.hidden) {
        var onVis = function () { if (!document.hidden) { document.removeEventListener('visibilitychange', onVis); doReplay(); } };
        document.addEventListener('visibilitychange', onVis);
      } else {
        doReplay();
      }
    }, '0px 0px -10% 0px', 0.25);
    [].forEach.call(root.querySelectorAll('canvas'), function (cv) {
      if (cv.className && /__canvas/.test(cv.className)) return;   // those are handled by section 3
      replayIO.observe(cv);
    });
  }
})();
