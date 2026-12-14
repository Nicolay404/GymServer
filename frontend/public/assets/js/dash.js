/**
 * Dashboard (CLIENTE): animaciones de gráficos y conteo de importes. Solo visual.
 */
(function () {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
        return;
    }
    document.documentElement.classList.add('js-dash');

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('drawn');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.25 });
    document.querySelectorAll('[data-draw]').forEach(function (el) { observer.observe(el); });

    // Importes que cuentan hasta su valor real
    var format = function (n) {
        return '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };
    document.querySelectorAll('[data-money]').forEach(function (el) {
        var target = parseFloat(el.getAttribute('data-money')) || 0;
        var start = null;
        var step = function (now) {
            start = start || now;
            var p = Math.min(1, (now - start) / 1100);
            el.textContent = format(target * (1 - Math.pow(1 - p, 3)));
            if (p < 1) { window.requestAnimationFrame(step); }
        };
        window.requestAnimationFrame(step);
    });
})();
