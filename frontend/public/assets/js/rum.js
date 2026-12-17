/** RUM (ADR CS-001): mide LCP, CLS e INP en navegadores reales y los envía al nodo CLIENTE. */
(function () {
    if (!window.PerformanceObserver) {
        return;
    }
    var metrics = { lcp: 0, cls: 0, inp: 0 };
    var watch = function (type, callback, extra) {
        try {
            new PerformanceObserver(function (list) { list.getEntries().forEach(callback); })
                .observe(Object.assign({ type: type, buffered: true }, extra));
        } catch (e) { /* métrica no disponible en este navegador */ }
    };
    watch('largest-contentful-paint', function (entry) { metrics.lcp = Math.round(entry.startTime); });
    watch('layout-shift', function (entry) { if (!entry.hadRecentInput) { metrics.cls += entry.value; } });
    watch('event', function (entry) {
        if (entry.interactionId) { metrics.inp = Math.max(metrics.inp, Math.round(entry.duration)); }
    }, { durationThreshold: 16 });
    var sent = false;
    document.addEventListener('visibilitychange', function () {
        if (!sent && document.visibilityState === 'hidden') {
            sent = true;
            navigator.sendBeacon('/rum', JSON.stringify(Object.assign({ path: location.pathname + location.search }, metrics)));
        }
    });
})();
