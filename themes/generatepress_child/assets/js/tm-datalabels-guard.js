/**
 * TM datalabels crash guard (site-wide, singular only, HEAD-loaded).
 *
 * Pages with several chart blocks load chartjs-plugin-datalabels and register it
 * globally (display:false). When a chart is created BEFORE that registration runs
 * (a load-time content-html chart racing the bottom-of-page register), the plugin
 * never sets `chart.$datalabels`, yet its globally-registered `afterDatasetsDraw`
 * still fires on the next redraw -> "Cannot read properties of undefined (reading
 * '_labels')" -> the draw loop throws and the charts render blank (no animation).
 *
 * This guard installs a property accessor on window.ChartDataLabels (BEFORE the CDN
 * assigns it, hence HEAD load) and wraps the plugin's per-chart hooks so they bail
 * out safely when `chart.$datalabels` is missing. Charts then render and animate
 * normally. Labels on healthy charts are untouched (those have $datalabels set), and
 * datalabels is display:false on these pages anyway, so there is zero visual change.
 */
(function () {
  var HOOKS = ['beforeDatasetsDraw', 'afterDatasetsDraw', 'beforeDraw', 'afterDraw',
               'beforeUpdate', 'afterUpdate', 'afterEvent', 'beforeDatasetDraw', 'afterDatasetDraw'];

  function guard(dl) {
    if (!dl || dl.__tmGuarded) { return dl; }
    HOOKS.forEach(function (h) {
      if (typeof dl[h] === 'function') {
        var orig = dl[h];
        dl[h] = function (chart) {
          if (!chart || !chart.$datalabels) { return; }   // skip uninitialised charts
          return orig.apply(this, arguments);
        };
      }
    });
    dl.__tmGuarded = true;
    return dl;
  }

  var current = window.ChartDataLabels;
  try {
    Object.defineProperty(window, 'ChartDataLabels', {
      configurable: true,
      enumerable: true,
      get: function () { return current; },
      set: function (v) { current = guard(v); }   // fires when the CDN script assigns it
    });
  } catch (e) { /* property non-configurable in some env: fall through to direct guard */ }

  if (current) { guard(current); }                 // fallback if it was already present
})();
