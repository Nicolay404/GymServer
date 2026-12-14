/**
 * FORJA · Capa de efectos (CLIENTE). Solo visual: no envía datos.
 * Sin librerías ni scripts inline (CSP script-src 'self').
 */
(function () {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce) {
        return;
    }
    var fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    // Avance de lectura
    var bar = document.createElement('div');
    bar.className = 'fx-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);
    var onScroll = function () {
        var max = document.documentElement.scrollHeight - window.innerHeight;
        bar.style.setProperty('--fx-p', max > 0 ? (window.scrollY / max).toFixed(4) : 0);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Luz en las tarjetas; inclinación 3D suave en planes y tienda
    if (fine) {
        document.querySelectorAll('.prog-card, .bili-card, .plan-card, .shop-card, .bcard, .cv-card').forEach(function (card) {
            var light = document.createElement('span');
            light.className = 'fx-light';
            light.setAttribute('aria-hidden', 'true');
            card.classList.add('fx-card');
            card.appendChild(light);
            var tilts = card.classList.contains('plan-card') || card.classList.contains('shop-card');
            card.addEventListener('pointermove', function (ev) {
                var r = card.getBoundingClientRect();
                var x = ev.clientX - r.left, y = ev.clientY - r.top;
                card.style.setProperty('--mx', x + 'px');
                card.style.setProperty('--my', y + 'px');
                if (tilts) {
                    card.style.transform = 'perspective(900px) rotateX(' + ((0.5 - y / r.height) * 7).toFixed(2)
                        + 'deg) rotateY(' + ((x / r.width - 0.5) * 7).toFixed(2) + 'deg)';
                }
            });
            card.addEventListener('pointerleave', function () {
                card.style.transform = '';
            });
        });
    }

    // Chispas de forja al pulsar los botones de fuego
    var strike = function (x, y) {
        for (var i = 0; i < 18; i++) {
            var spark = document.createElement('i');
            spark.className = 'fx-spark';
            spark.style.left = x + 'px';
            spark.style.top = y + 'px';
            document.body.appendChild(spark);
            var angle = Math.random() * Math.PI * 2;
            var dist = 40 + Math.random() * 90;
            var dx = Math.cos(angle) * dist, dy = Math.sin(angle) * dist;
            var turn = 'rotate(' + Math.atan2(dy, dx) + 'rad)';
            var anim = spark.animate(
                [
                    { transform: 'translate(0, 0) ' + turn, opacity: 1 },
                    { transform: 'translate(' + dx + 'px, ' + (dy + 46) + 'px) ' + turn + ' scaleX(.3)', opacity: 0 }
                ],
                { duration: 420 + Math.random() * 300, easing: 'cubic-bezier(.2,.7,.4,1)' }
            );
            anim.onfinish = spark.remove.bind(spark);
        }
    };
    document.addEventListener('pointerdown', function (ev) {
        if (ev.target.closest('.pill-fire')) {
            strike(ev.clientX, ev.clientY);
        }
    });

    // La palabra final se enciende donde está el cursor
    var word = document.querySelector('.fx-wordmark');
    if (word && fine) {
        word.parentElement.addEventListener('pointermove', function (ev) {
            var r = word.getBoundingClientRect();
            word.style.setProperty('--wx', (ev.clientX - r.left) + 'px');
            word.style.setProperty('--wy', (ev.clientY - r.top) + 'px');
        });
    }
})();
