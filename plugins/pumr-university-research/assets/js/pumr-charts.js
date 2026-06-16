(function () {
    'use strict';

    var COLORS = {
        primary: '#1b3a73',
        accent: '#e67e22',
        green: '#27ae60',
        red: '#e74c3c',
        blue: '#3498db',
        purple: '#8e44ad',
        teal: '#1abc9c',
        yellow: '#f39c12',
        grey: '#e0e4ea'
    };

    function scoreColor(val) {
        if (val >= 80) return COLORS.green;
        if (val >= 60) return COLORS.blue;
        if (val >= 40) return COLORS.accent;
        return COLORS.red;
    }

    function initCharts() {
        var el = document.querySelector('.pumr-full-v2');
        if (!el || typeof Chart === 'undefined') return;

        var d = el.dataset;
        var admission = parseFloat(d.chartAdmission) || 0;
        var aiVis = parseFloat(d.chartAi) || 0;
        var lhPerf = parseFloat(d.chartLhPerf) || 0;
        var lhSeo = parseFloat(d.chartLhSeo) || 0;
        var lhA11y = parseFloat(d.chartLhA11y) || 0;
        var lhBp = parseFloat(d.chartLhBp) || 0;
        var contentComp = parseFloat(d.chartContentComp) || 0;
        var contentDepth = parseFloat(d.chartContentDepth) || 0;
        var uxNav = parseFloat(d.chartUxNav) || 0;
        var techExc = parseFloat(d.chartTechExc) || 0;

        /* ── Helper: create doughnut gauge ── */
        function createDoughnut(canvasId, value, label) {
            var ctx = document.getElementById(canvasId);
            if (!ctx) return;
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    datasets: [{
                        data: [value, Math.max(0, 100 - value)],
                        backgroundColor: [scoreColor(value), COLORS.grey],
                        borderWidth: 0,
                        cutout: '78%'
                    }]
                },
                options: {
                    responsive: false,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { enabled: false } },
                    animation: { animateRotate: true, duration: 1200 }
                }
            });
        }

        /* ── Admission Doughnut ── */
        createDoughnut('pumr-chart-admission', admission, 'Admission');

        /* ── AI Visibility Doughnut ── */
        createDoughnut('pumr-chart-ai', aiVis, 'AI Visibility');

        /* ── Lighthouse Gauge Doughnuts ── */
        createDoughnut('pumr-gauge-perf', lhPerf, 'Performance');
        createDoughnut('pumr-gauge-seo', lhSeo, 'SEO');
        createDoughnut('pumr-gauge-a11y', lhA11y, 'Accessibility');
        createDoughnut('pumr-gauge-bp', lhBp, 'Best Practices');

        /* ── Dimensions Radar ── */
        var dimCtx = document.getElementById('pumr-chart-dimensions');
        if (dimCtx) {
            new Chart(dimCtx, {
                type: 'radar',
                data: {
                    labels: ['Content Completeness', 'Content Depth', 'UX & Navigation', 'Technical Excellence'],
                    datasets: [{
                        label: 'Score',
                        data: [contentComp, contentDepth, uxNav, techExc],
                        backgroundColor: 'rgba(27, 58, 115, 0.15)',
                        borderColor: COLORS.primary,
                        borderWidth: 2.5,
                        pointBackgroundColor: COLORS.primary,
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        r: {
                            beginAtZero: true,
                            max: 100,
                            ticks: { stepSize: 20, font: { size: 11 }, backdropColor: 'transparent' },
                            grid: { color: 'rgba(0,0,0,0.06)' },
                            angleLines: { color: 'rgba(0,0,0,0.06)' },
                            pointLabels: { font: { size: 12, weight: '600' }, color: '#374151' }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) { return ctx.label + ': ' + ctx.raw + '/100'; }
                            }
                        }
                    }
                }
            });
        }

        /* ── Lighthouse Horizontal Bar ── */
        var lhCtx = document.getElementById('pumr-chart-lighthouse');
        if (lhCtx) {
            var lhLabels = ['Performance', 'SEO', 'Accessibility', 'Best Practices'];
            var lhValues = [lhPerf, lhSeo, lhA11y, lhBp];
            var lhColors = lhValues.map(function (v) { return scoreColor(v); });

            new Chart(lhCtx, {
                type: 'bar',
                data: {
                    labels: lhLabels,
                    datasets: [{
                        data: lhValues,
                        backgroundColor: lhColors,
                        borderRadius: 6,
                        barThickness: 32
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { min: 0, max: 100, grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { font: { size: 12 } } },
                        y: { grid: { display: false }, ticks: { font: { size: 13, weight: '600' }, color: '#374151' } }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) { return ctx.raw + '/100'; }
                            }
                        }
                    }
                }
            });
        }

        /* ── Competitor Comparison Bar Chart ── */
        var compCtx = document.getElementById('pumr-chart-competitors');
        if (compCtx && d.chartCompetitors) {
            try {
                var compData = JSON.parse(d.chartCompetitors);
                var allNames = [compData.universityName].concat(compData.names);
                var allScores = [compData.universityScore].concat(compData.scores);
                var allColors = allScores.map(function (s, i) {
                    return i === 0 ? COLORS.primary : scoreColor(s);
                });

                new Chart(compCtx, {
                    type: 'bar',
                    data: {
                        labels: allNames,
                        datasets: [{
                            label: 'Admission Score',
                            data: allScores,
                            backgroundColor: allColors,
                            borderRadius: 6,
                            barThickness: 10
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { min: 0, max: 100, grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { font: { size: 12 } } },
                            y: { grid: { display: false }, ticks: { font: { size: 12, weight: '600' }, color: '#374151' } }
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) { return ctx.raw + '/100'; }
                                }
                            }
                        }
                    }
                });
            } catch (e) {
                // Invalid competitor data
            }
        }
    }

    /* Run on DOM ready and also when PUMR injects full report via AJAX */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCharts);
    } else {
        initCharts();
    }

    /* Observe for dynamically injected full report (AJAX unlock flow) */
    var observer = new MutationObserver(function (mutations) {
        for (var i = 0; i < mutations.length; i++) {
            var nodes = mutations[i].addedNodes;
            for (var j = 0; j < nodes.length; j++) {
                if (nodes[j].nodeType === 1 && (nodes[j].classList.contains('pumr-full-v2') || nodes[j].querySelector('.pumr-full-v2'))) {
                    setTimeout(initCharts, 100);
                    return;
                }
            }
        }
    });

    var target = document.querySelector('.pumr-full-content') || document.body;
    observer.observe(target, { childList: true, subtree: true });
})();
