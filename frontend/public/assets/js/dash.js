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

    // Lectura instantánea al pasar el cursor por los puntos de ingresos
    var readout = document.querySelector('[data-chart-readout]');
    if (readout) {
        document.querySelectorAll('.area-chart .pay-dot').forEach(function (dot) {
            dot.addEventListener('mouseenter', function () {
                readout.textContent = dot.getAttribute('data-date') + ' · ' + dot.getAttribute('data-val');
                readout.classList.add('is-on');
            });
            dot.addEventListener('mouseleave', function () {
                readout.classList.remove('is-on');
            });
        });
    }

    // Lectura en vivo en el reloj radial de afluencia
    var dial = document.querySelector('[data-dial]');
    if (dial) {
        var big = dial.querySelector('[data-dial-big]');
        var small = dial.querySelector('[data-dial-small]');
        var peakLbl = dial.getAttribute('data-peak-label') || '';
        dial.querySelectorAll('.spoke').forEach(function (spoke) {
            spoke.addEventListener('mouseenter', function () {
                var c = parseInt(spoke.getAttribute('data-count'), 10) || 0;
                if (big) { big.textContent = spoke.getAttribute('data-hour') || peakLbl; }
                if (small) { small.textContent = c + (c === 1 ? ' acceso' : ' accesos'); }
            });
            spoke.addEventListener('mouseleave', function () {
                if (big) { big.textContent = peakLbl; }
                if (small) { small.textContent = 'hora pico'; }
            });
        });
    }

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
