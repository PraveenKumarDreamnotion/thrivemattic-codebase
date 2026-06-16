/* ============================================================
   Thrivemattic homepage — hero Discoverability Radar + Halo
   dashboard reveal/count-up. Ported from the source design,
   namespaced with tmhp- so it cannot affect any other page.
   Enqueued only on the static front page (see functions.php).
   ============================================================ */
(function () {

  /* ---- Halo dashboard: reveal + count-up KPI values on scroll ---- */
  (function () {
    var dash = document.querySelector('.tmhp-halo-dash[data-reveal]');
    if (!dash) return;
    var prm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function countUp(el) {
      var target = parseFloat(el.getAttribute('data-count')) || 0;
      var dec = parseInt(el.getAttribute('data-dec') || '0', 10);
      var suffix = el.getAttribute('data-suffix') || '';
      if (prm) { el.textContent = target.toFixed(dec) + suffix; return; }
      var start = null, dur = 1100;
      function tick(t) {
        if (!start) start = t;
        var p = Math.min(1, (t - start) / dur);
        var eased = 1 - Math.pow(1 - p, 3);
        el.textContent = (target * eased).toFixed(dec) + suffix;
        if (p < 1) requestAnimationFrame(tick); else el.textContent = target.toFixed(dec) + suffix;
      }
      requestAnimationFrame(tick);
    }
    function reveal() {
      dash.classList.add('is-revealed');
      dash.querySelectorAll('[data-count]').forEach(function (el) { countUp(el); });
    }
    if (prm || !('IntersectionObserver' in window)) { reveal(); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) { if (entry.isIntersecting) { reveal(); io.unobserve(entry.target); } });
    }, { threshold: 0.25 });
    io.observe(dash);
  })();

  /* ---- Discoverability Radar hero visual: place + phase chips ---- */
  (function () {
    var CX = 250, CY = 250, R = 185;
    var PERIOD = 4.6; // seconds, matches CSS sweep period
    var chips = [
      { label: "Google",     angle: 18,  anchor: "start" },
      { label: "ChatGPT",    angle: 90,  anchor: "start" },
      { label: "Perplexity", angle: 162, anchor: "start" },
      { label: "Gemini",     angle: 234, anchor: "end" },
      { label: "Reddit",     angle: 306, anchor: "end" }
    ];
    function polar(angleDeg, radius) {
      var a = (angleDeg - 90) * Math.PI / 180;
      return { x: CX + radius * Math.cos(a), y: CY + radius * Math.sin(a) };
    }
    var ns = "http://www.w3.org/2000/svg";
    var group = document.getElementById("tmhp-chips");
    if (!group) return;
    var reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    chips.forEach(function (c) {
      var p = polar(c.angle, R);
      var ping = document.createElementNS(ns, "circle");
      ping.setAttribute("cx", p.x); ping.setAttribute("cy", p.y); ping.setAttribute("r", 16);
      ping.setAttribute("class", "tmhp-chip__ping" + (reduce ? "" : " tmhp-chip__ping--anim"));
      var dot = document.createElementNS(ns, "circle");
      dot.setAttribute("cx", p.x); dot.setAttribute("cy", p.y); dot.setAttribute("r", 6.5);
      dot.setAttribute("class", "tmhp-chip__dot" + (reduce ? "" : " tmhp-chip__dot--anim"));
      var lp = polar(c.angle, R + 16);
      var label = document.createElementNS(ns, "text");
      label.setAttribute("x", lp.x); label.setAttribute("y", lp.y);
      label.setAttribute("text-anchor", c.anchor);
      label.setAttribute("class", "tmhp-chip__label" + (reduce ? "" : " tmhp-chip__label--anim"));
      label.textContent = c.label;
      if (!reduce) {
        var d = (c.angle / 360) * PERIOD - PERIOD;
        ping.style.animationDelay = d + "s";
        dot.style.animationDelay = d + "s";
        label.style.animationDelay = d + "s";
      }
      group.appendChild(ping); group.appendChild(dot); group.appendChild(label);
    });
  })();

  /* ---- Status-quo accordions (Education / B2B): auto-rotate + click ---- */
  function tmhpInitAccordion(containerId) {
    var box = document.getElementById(containerId);
    if (!box) return;
    var items = box.querySelectorAll('.tmhp-sq-acc');
    var dots = box.querySelectorAll('.tmhp-sq-dot');
    if (!items.length) return;

    function activate(index) {
      items.forEach(function (item, i) { item.classList.toggle('is-active', i === index); });
      dots.forEach(function (dot, i) { dot.classList.toggle('is-active', i === index); });
    }

    items.forEach(function (item, i) {
      item.addEventListener('click', function () { activate(i); });
    });
    dots.forEach(function (dot, i) {
      dot.addEventListener('click', function () { activate(i); });
    });

    var prm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prm) return;

    var current = 1;
    var timer = null;
    var userStopped = false;

    function start() {
      if (timer || userStopped) return;
      timer = setInterval(function () {
        current = (current + 1) % items.length;
        activate(current);
      }, 5000);
    }
    function stop() {
      if (timer) { clearInterval(timer); timer = null; }
    }

    /* A click is an explicit user choice — stop auto-rotating for good. */
    box.addEventListener('click', function () { userStopped = true; stop(); });

    /* Only auto-rotate while the accordion is on screen. Animating it off-screen
       causes the browser's scroll-anchoring to nudge the scroll position, which
       reads as the page "fluctuating" once you have scrolled past the section. */
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) { start(); } else { stop(); }
        });
      }, { threshold: 0.2 });
      io.observe(box);
    } else {
      start();
    }
  }

  tmhpInitAccordion('tmhpEduAcc');
  tmhpInitAccordion('tmhpB2bAcc');

})();
