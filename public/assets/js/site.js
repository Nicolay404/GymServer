/**
 * Sitio comercial FORJA — CLIENTE (CSP script-src 'self', sin librerías externas).
 * Incluye:
 * - Motor de sonido ambiental & micro-sonidos UI con Web Audio API (opt-in del usuario)
 * - Filtros interactivos de programas ([data-filter-tabs])
 * - Coreografía de entrada fail-safe, píldora deslizante en nav, parallax y botones magnéticos
 * - Llenado palabra por palabra del manifiesto, revelado escalonado y conteo de KPIs
 */
(function () {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    if (!reduce) {
        document.documentElement.classList.add('js-ready');
    }

    /* ---------- 1. Reproductor de Música Real de Gimnasio (MP3 local 'self') ---------- */
    var audioBtn = document.querySelector('[data-audio-toggle]');
    var audioLbl = document.querySelector('[data-audio-label]');
    var audioEl = document.getElementById('forja-audio');
    var audioOn = false;

    function playTick() { /* reservado para micro-interacciones silenciosas */ }

    if (audioBtn && audioEl) {
        audioEl.volume = 0.55;
        audioBtn.addEventListener('click', function () {
            audioOn = !audioOn;
            audioBtn.classList.toggle('is-on', audioOn);
            audioBtn.setAttribute('aria-pressed', String(audioOn));
            if (audioLbl) {
                audioLbl.textContent = audioOn ? 'MÚSICA · ON' : 'MÚSICA · OFF';
            }
            if (audioOn) {
                var p = audioEl.play();
                if (p && p.catch) {
                    p.catch(function () {
                        audioOn = false;
                        audioBtn.classList.remove('is-on');
                        if (audioLbl) { audioLbl.textContent = 'MÚSICA · OFF'; }
                    });
                }
            } else {
                audioEl.pause();
            }
        });
    }

    /* ---------- 1A. Loop cinematográfico de videos HD 1080p en el Hero ---------- */
    var reelWrap = document.querySelector('[data-hero-reel]');
    if (reelWrap && !reduce) {
        var vids = Array.prototype.slice.call(reelWrap.querySelectorAll('.hero-vid'));
        if (vids.length > 1) {
            var curVid = 0;
            vids.forEach(function (v, idx) {
                if (idx === 0) {
                    v.play().catch(function () {});
                }
            });
            window.setInterval(function () {
                var prev = vids[curVid];
                curVid = (curVid + 1) % vids.length;
                var next = vids[curVid];
                next.currentTime = 0;
                next.play().catch(function () {});
                prev.classList.remove('is-active');
                next.classList.add('is-active');
            }, 7500);
        }
    }

    /* ---------- 1B. Partículas de brasa y bokeh cinematográfico en el Hero ---------- */
    var emberCanvas = document.querySelector('[data-embers]');
    if (emberCanvas && !reduce) {
        var ectx = emberCanvas.getContext('2d');
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        var ew = 0, eh = 0, embers = [], eVisible = true, eRaf = 0;

        function resizeEmbers() {
            var r = emberCanvas.getBoundingClientRect();
            ew = Math.max(1, r.width);
            eh = Math.max(1, r.height);
            emberCanvas.width = Math.round(ew * dpr);
            emberCanvas.height = Math.round(eh * dpr);
            ectx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }

        function spawnEmber(randomY) {
            var big = Math.random() < 0.22;
            return {
                x: ew * (0.35 + Math.random() * 0.65),
                y: randomY ? Math.random() * eh : eh + 12,
                vx: (Math.random() - 0.5) * 0.45,
                vy: -(0.35 + Math.random() * (big ? 0.5 : 1.15)),
                r: big ? (3.5 + Math.random() * 5) : (1.1 + Math.random() * 2.1),
                a: big ? (0.14 + Math.random() * 0.22) : (0.35 + Math.random() * 0.55),
                phase: Math.random() * Math.PI * 2,
                big: big
            };
        }

        resizeEmbers();
        for (var k = 0; k < 42; k++) { embers.push(spawnEmber(true)); }
        window.addEventListener('resize', resizeEmbers);

        function drawEmbers(t) {
            ectx.clearRect(0, 0, ew, eh);
            for (var i = 0; i < embers.length; i++) {
                var p = embers[i];
                p.x += p.vx + Math.sin(t * 0.0012 + p.phase) * 0.35;
                p.y += p.vy;
                if (p.y < -16 || p.x < -20 || p.x > ew + 20) {
                    embers[i] = spawnEmber(false);
                    continue;
                }
                var alpha = p.a * (0.65 + 0.35 * Math.sin(t * 0.003 + p.phase));
                var grad = ectx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r * (p.big ? 2.6 : 2));
                grad.addColorStop(0, 'rgba(255, 228, 196, ' + alpha.toFixed(3) + ')');
                grad.addColorStop(0.45, 'rgba(242, 84, 27, ' + (alpha * 0.8).toFixed(3) + ')');
                grad.addColorStop(1, 'rgba(242, 84, 27, 0)');
                ectx.fillStyle = grad;
                ectx.beginPath();
                ectx.arc(p.x, p.y, p.r * (p.big ? 2.6 : 2), 0, Math.PI * 2);
                ectx.fill();
            }
            eRaf = eVisible ? window.requestAnimationFrame(drawEmbers) : 0;
        }

        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (en) {
                eVisible = en[0].isIntersecting;
                if (eVisible && !eRaf) { eRaf = window.requestAnimationFrame(drawEmbers); }
            }).observe(emberCanvas);
        }
        eRaf = window.requestAnimationFrame(drawEmbers);
    }

    /* ---------- 2. Filtros interactivos de programas (pliability) ---------- */
    var tabsWrap = document.querySelector('[data-filter-tabs]');
    var progCards = Array.prototype.slice.call(document.querySelectorAll('[data-prog-grid] .prog-card'));
    if (tabsWrap && progCards.length) {
        var tabs = Array.prototype.slice.call(tabsWrap.querySelectorAll('.ftab'));
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var cat = tab.getAttribute('data-filter-cat');
                tabs.forEach(function (t) {
                    var on = t === tab;
                    t.classList.toggle('is-active', on);
                    t.setAttribute('aria-selected', String(on));
                });
                progCards.forEach(function (card) {
                    var match = cat === 'all' || card.getAttribute('data-cat') === cat;
                    card.classList.toggle('is-hidden', !match);
                });
                playTick(520, 0.06, 0.08);
            });
        });
    }

    /* ---------- 2B. Filtro interactivo del horario por día ---------- */
    var dayTabsWrap = document.querySelector('[data-day-tabs]');
    var schedTable = document.querySelector('[data-schedule-table]');
    if (dayTabsWrap && schedTable) {
        var dTabs = Array.prototype.slice.call(dayTabsWrap.querySelectorAll('.dtab'));
        var dRows = Array.prototype.slice.call(schedTable.querySelectorAll('tbody tr[data-day-row]'));
        dTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var day = tab.getAttribute('data-day-filter');
                dTabs.forEach(function (t) {
                    var on = t === tab;
                    t.classList.toggle('is-active', on);
                    t.setAttribute('aria-selected', String(on));
                });
                dRows.forEach(function (row) {
                    row.hidden = day !== 'all' && row.getAttribute('data-day-row') !== day;
                });
            });
        });
    }

    /* ---------- 3. Liberación fail-safe de animaciones de entrada ---------- */
    var appearEls = Array.prototype.slice.call(document.querySelectorAll('.appear, .in-down'));
    appearEls.forEach(function (el) {
        el.addEventListener('animationend', function (e) {
            if (e.target === el) { el.classList.add('is-in'); }
        });
    });
    window.setTimeout(function () {
        appearEls.forEach(function (el) { el.classList.add('is-in'); });
    }, 2200);

    /* ---------- 4. Navegación fija con píldora deslizante y scroll-spy ---------- */
    var nav = document.querySelector('[data-nav]');
    var pill = document.querySelector('[data-nav-pill]');
    var slider = document.querySelector('[data-nav-slider]');
    var navLinks = pill ? Array.prototype.slice.call(pill.querySelectorAll('a[href^="#"]')) : [];
    var activeLink = navLinks[0] || null;
    var sections = navLinks
        .map(function (a) {
            var el = document.getElementById(a.getAttribute('href').slice(1));
            return el ? { link: a, el: el } : null;
        })
        .filter(Boolean);

    function moveSlider(target) {
        if (!pill || !slider || !target) { return; }
        var pr = pill.getBoundingClientRect();
        var tr = target.getBoundingClientRect();
        slider.style.width = tr.width + 'px';
        slider.style.transform = 'translateX(' + (tr.left - pr.left - 4) + 'px)';
    }

    if (pill && slider && navLinks.length) {
        navLinks.forEach(function (a) {
            a.addEventListener('mouseenter', function () {
                navLinks.forEach(function (l) { l.classList.remove('is-hover'); });
                a.classList.add('is-hover');
                moveSlider(a);
                playTick(360, 0.04, 0.04);
            });
        });
        pill.addEventListener('mouseleave', function () {
            navLinks.forEach(function (l) { l.classList.remove('is-hover'); });
            moveSlider(activeLink);
        });
        window.addEventListener('resize', function () { moveSlider(activeLink); });
        window.setTimeout(function () { moveSlider(activeLink); }, 140);
    }

    /* ---------- 5. Manifiesto palabra por palabra y estado de nav al scroll ---------- */
    var statementBox = document.querySelector('[data-statement]');
    var stWords = statementBox ? Array.prototype.slice.call(statementBox.querySelectorAll('.st-word')) : [];
    var hotIndexes = [1, 7, 25, 26];

    function updateStatement() {
        if (!statementBox || !stWords.length) { return; }
        if (reduce) {
            stWords.forEach(function (w, i) {
                w.classList.add(hotIndexes.indexOf(i) !== -1 ? 'is-hot' : 'is-lit');
            });
            return;
        }
        var r = statementBox.getBoundingClientRect();
        var vh = window.innerHeight || 800;
        var progress = (vh * 0.84 - r.top) / (r.height + vh * 0.32);
        progress = Math.max(0, Math.min(1, progress));
        var litCount = Math.floor(progress * (stWords.length + 2));
        for (var i = 0; i < stWords.length; i++) {
            var lit = i < litCount;
            var isHot = hotIndexes.indexOf(i) !== -1;
            stWords[i].classList.toggle('is-lit', lit && !isHot);
            stWords[i].classList.toggle('is-hot', lit && isHot);
        }
    }

    function onScroll() {
        if (nav) {
            nav.classList.toggle('is-solid', window.scrollY > 56);
        }
        var y = window.scrollY + 200;
        var cur = sections[0];
        for (var i = 0; i < sections.length; i++) {
            if (sections[i].el.offsetTop <= y) {
                cur = sections[i];
            }
        }
        if (cur && cur.link !== activeLink) {
            activeLink = cur.link;
            navLinks.forEach(function (a) { a.classList.toggle('is-active', a === activeLink); });
            if (!pill || !pill.matches(':hover')) {
                moveSlider(activeLink);
            }
        }
        updateStatement();
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    /* ---------- 6. Revelado escalonado y conteo de KPIs ---------- */
    function animateCount(el) {
        var target = parseInt(el.getAttribute('data-count'), 10);
        if (isNaN(target) || target <= 0) { return; }
        var suffix = el.getAttribute('data-suffix') || '';
        var dur = 1200;
        var start = performance.now();
        function step(now) {
            var t = Math.min(1, (now - start) / dur);
            var eased = 1 - Math.pow(1 - t, 3);
            el.textContent = Math.round(eased * target) + suffix;
            if (t < 1) { window.requestAnimationFrame(step); }
        }
        window.requestAnimationFrame(step);
    }

    if (!reduce && 'IntersectionObserver' in window) {
        var revObs = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var el = entry.target;
                    var delay = parseInt(el.getAttribute('data-delay'), 10) || 0;
                    window.setTimeout(function () { el.classList.add('is-visible'); }, delay);
                    revObs.unobserve(el);
                }
            });
        }, { threshold: 0.12 });
        document.querySelectorAll('[data-reveal]').forEach(function (el) { revObs.observe(el); });

        var cntObs = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    animateCount(entry.target);
                    cntObs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.3 });
        document.querySelectorAll('[data-count]').forEach(function (el) { cntObs.observe(el); });
    }

    /* ---------- 7. Parallax por puntero en el Hero y efecto magnético en CTAs ---------- */
    var scene = document.querySelector('[data-px-scene]');
    if (scene && finePointer && !reduce) {
        var layers = Array.prototype.slice.call(scene.querySelectorAll('[data-px]'));
        var tx = 0, ty = 0, cx = 0, cy = 0, raf = 0;
        function tickPx() {
            cx += (tx - cx) * 0.1;
            cy += (ty - cy) * 0.1;
            layers.forEach(function (el) {
                var depth = parseFloat(el.getAttribute('data-px')) || 0;
                el.style.transform = 'translate3d(' + (cx * depth).toFixed(2) + 'px, ' + (cy * depth * 0.45).toFixed(2) + 'px, 0)';
            });
            if (Math.abs(tx - cx) > 0.002 || Math.abs(ty - cy) > 0.002) {
                raf = window.requestAnimationFrame(tickPx);
            } else {
                raf = 0;
            }
        }
        scene.addEventListener('pointermove', function (e) {
            var r = scene.getBoundingClientRect();
            tx = (e.clientX - r.left) / r.width - 0.5;
            ty = (e.clientY - r.top) / r.height - 0.5;
            if (!raf) { raf = window.requestAnimationFrame(tickPx); }
        }, { passive: true });
        scene.addEventListener('pointerleave', function () {
            tx = 0; ty = 0;
            if (!raf) { raf = window.requestAnimationFrame(tickPx); }
        });
    }

    if (finePointer && !reduce) {
        document.querySelectorAll('.magnet').forEach(function (wrap) {
            var inner = wrap.firstElementChild;
            if (!inner) { return; }
            var pad = parseFloat(wrap.getAttribute('data-padding')) || 52;
            var str = parseFloat(wrap.getAttribute('data-strength')) || 3.5;
            var active = false;
            window.addEventListener('mousemove', function (e) {
                var r = wrap.getBoundingClientRect();
                var dx = e.clientX - (r.left + r.width / 2);
                var dy = e.clientY - (r.top + r.height / 2);
                var inside = Math.abs(dx) < r.width / 2 + pad && Math.abs(dy) < r.height / 2 + pad;
                if (inside) {
                    if (!active) { active = true; inner.style.transition = 'transform .25s ease-out'; }
                    inner.style.transform = 'translate3d(' + (dx / str).toFixed(1) + 'px, ' + (dy / str).toFixed(1) + 'px, 0)';
                } else if (active) {
                    active = false;
                    inner.style.transition = 'transform .55s cubic-bezier(.16,1,.3,1)';
                    inner.style.transform = 'translate3d(0,0,0)';
                }
            }, { passive: true });
        });
    }
})();
