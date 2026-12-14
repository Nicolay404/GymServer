/**
 * JavaScript - CLIENTE
 *
 * Se ejecuta en el navegador para mejorar la experiencia (UX).
 * La validación real y toda la lógica de negocio están en el SERVIDOR.
 * Sin scripts inline: compatible con la Content-Security-Policy (script-src 'self').
 */
document.addEventListener('DOMContentLoaded', function () {
    // Confirmación antes de enviar formularios destructivos (eliminar, liberar...)
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                ev.preventDefault();
            }
        });
    });

    // Autocompletar el monto al elegir un plan de membresía (formulario de pagos)
    var plan = document.getElementById('membership_type_id');
    var amount = document.getElementById('amount');
    if (plan && amount) {
        plan.addEventListener('change', function () {
            var opt = plan.options[plan.selectedIndex];
            var price = opt ? opt.getAttribute('data-price') : null;
            if (price) {
                amount.value = parseFloat(price).toFixed(2);
            }
        });
    }

    // Alertas: cerrar manualmente y ocultar las de éxito tras 5 s
    document.querySelectorAll('[data-dismiss]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            btn.closest('.alert').remove();
        });
    });
    document.querySelectorAll('.alert-success[data-autohide]').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity .4s';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 450);
        }, 5000);
    });

    // Filtro rápido de tablas en el CLIENTE con contador en vivo
    document.querySelectorAll('input[data-filter]').forEach(function (input) {
        var table = document.querySelector(input.getAttribute('data-filter'));
        if (!table) {
            return;
        }
        var tools = input.closest('.table-tools');
        var counter = tools ? tools.querySelector('.mono') : null;
        var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr'));
        var total = rows.length;
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var shown = 0;
            rows.forEach(function (row) {
                var hide = q !== '' && row.textContent.toLowerCase().indexOf(q) === -1;
                row.hidden = hide;
                if (!hide) { shown++; }
            });
            if (counter) {
                counter.textContent = q === '' ? (total + ' registros') : (shown + ' de ' + total + ' registros');
            }
        });
    });

    // Conteo animado suave en KPIs numéricos enteros del panel
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('.kpi-value, .stat-value').forEach(function (el) {
            var txt = el.textContent.trim();
            if (/^\d+$/.test(txt)) {
                var target = parseInt(txt, 10);
                if (target > 0 && target < 100000) {
                    var start = performance.now();
                    var dur = 650;
                    var tick = function (now) {
                        var t = Math.min(1, (now - start) / dur);
                        var eased = 1 - Math.pow(1 - t, 3);
                        el.textContent = String(Math.round(eased * target));
                        if (t < 1) { window.requestAnimationFrame(tick); }
                    };
                    window.requestAnimationFrame(tick);
                }
            }
        });
    }

    // Validación previa: marca campos requeridos vacíos antes de enviar
    document.querySelectorAll('form.form').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            var firstInvalid = null;
            form.querySelectorAll('[required]').forEach(function (field) {
                var empty = field.type === 'checkbox' ? !field.checked : !field.value.trim();
                var group = field.closest('.form-group');
                if (group) {
                    group.classList.toggle('has-error', empty);
                }
                if (empty && !firstInvalid) {
                    firstInvalid = field;
                }
            });
            if (firstInvalid) {
                ev.preventDefault();
                firstInvalid.focus();
            }
        });
    });

    // Selección interactiva de filas en el Workspace del Dashboard
    var wsRows = Array.prototype.slice.call(document.querySelectorAll('.ws-rows li'));
    if (wsRows.length) {
        wsRows.forEach(function (li) {
            li.style.cursor = 'pointer';
            li.addEventListener('click', function () {
                wsRows.forEach(function (r) { r.classList.remove('is-highlight'); });
                li.classList.add('is-highlight');
            });
        });
    }

    // Sidebar blanco colapsable (persistido en localStorage en escritorio)
    if (document.querySelector('[data-sidebar]')) {
        try {
            if (window.innerWidth > 960 && window.localStorage.getItem('forja_sb') === '1') {
                document.body.classList.add('sb-collapsed');
            }
        } catch (err) { /* ignore storage errors */ }
        document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (window.innerWidth <= 960) {
                    document.body.classList.toggle('sb-mobile-open');
                } else {
                    var collapsed = document.body.classList.toggle('sb-collapsed');
                    try { window.localStorage.setItem('forja_sb', collapsed ? '1' : '0'); } catch (err) { /* ignore */ }
                }
            });
        });
    }

    // Reel de video 1080p en el panel de Login (cambio manual con flechas + bucle automático)
    var loginReel = document.querySelector('[data-login-reel]');
    if (loginReel) {
        var lvids = Array.prototype.slice.call(loginReel.querySelectorAll('.login-vid'));
        if (lvids.length > 1) {
            var idx = 0;
            var switchVid = function (dir) {
                var prev = lvids[idx];
                idx = (idx + dir + lvids.length) % lvids.length;
                var next = lvids[idx];
                if (next.tagName === 'VIDEO') {
                    next.currentTime = 0;
                    next.play().catch(function () {});
                }
                prev.classList.remove('is-active');
                next.classList.add('is-active');
            };
            var prevBtn = loginReel.querySelector('[data-reel-prev]');
            var nextBtn = loginReel.querySelector('[data-reel-next]');
            if (prevBtn) { prevBtn.addEventListener('click', function () { switchVid(-1); }); }
            if (nextBtn) { nextBtn.addEventListener('click', function () { switchVid(1); }); }
            window.setInterval(function () { switchVid(1); }, 8000);
        }
    }
});
