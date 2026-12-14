/**
 * Tema claro/oscuro, búsqueda rápida (Ctrl+K) y luz en tarjetas (CLIENTE).
 * Se carga en <head> para aplicar el tema antes de pintar. Sin datos del servidor.
 */
(function () {
    var root = document.documentElement;
    var saved = null;
    try { saved = window.localStorage.getItem('forja_theme'); } catch (e) { /* sin almacenamiento */ }
    var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var apply = function () { root.setAttribute('data-theme', dark ? 'dark' : 'light'); };
    apply();

    var toggle = function (ev) {
        var change = function () {
            dark = !dark;
            apply();
            try { window.localStorage.setItem('forja_theme', dark ? 'dark' : 'light'); } catch (e) { /* ignorar */ }
        };
        if (!document.startViewTransition || reduce) { change(); return; }
        // El nuevo tema se abre en círculo desde el botón
        var box = ev.currentTarget.getBoundingClientRect();
        root.style.setProperty('--tx', (box.left + box.width / 2) + 'px');
        root.style.setProperty('--ty', (box.top + box.height / 2) + 'px');
        root.classList.add('theming');
        document.startViewTransition(change).finished.finally(function () { root.classList.remove('theming'); });
    };

    // Búsqueda rápida: salta a cualquier sección visible para este usuario
    var buildPalette = function () {
        var links = [];
        document.querySelectorAll('.c-nav a').forEach(function (a) {
            var label = a.getAttribute('title');
            links.push({ label: label, href: a.getAttribute('href') });
            var create = { Accesos: 'Registrar entrada', Miembros: 'Nuevo miembro', Pagos: 'Cobrar pago', Productos: 'Nuevo producto' }[label];
            if (create) { links.push({ label: create, href: a.getAttribute('href').replace('action=index', 'action=create') }); }
        });
        if (!links.length) { return; }

        var dialog = document.createElement('dialog');
        dialog.className = 'palette';
        dialog.setAttribute('aria-label', 'Búsqueda rápida');
        var input = document.createElement('input');
        input.type = 'search';
        input.placeholder = 'Ir a… (miembros, pagos, registrar entrada)';
        input.setAttribute('aria-label', 'Buscar sección');
        var list = document.createElement('ul');
        dialog.appendChild(input);
        dialog.appendChild(list);
        document.body.appendChild(dialog);

        var matches = [];
        var active = 0;
        var plain = function (t) { return t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
        var paint = function () {
            list.textContent = '';
            matches.forEach(function (m, i) {
                var li = document.createElement('li');
                var a = document.createElement('a');
                a.href = m.href;
                a.textContent = m.label;
                if (i === active) { a.className = 'on'; }
                li.appendChild(a);
                list.appendChild(li);
            });
        };
        var filter = function () {
            var q = plain(input.value.trim());
            matches = links.filter(function (l) { return plain(l.label).indexOf(q) !== -1; }).slice(0, 8);
            active = 0;
            paint();
        };
        var open = function () {
            if (dialog.open) { return; }
            input.value = '';
            filter();
            dialog.showModal();
            input.focus();
        };
        input.addEventListener('input', filter);
        input.addEventListener('keydown', function (ev) {
            if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
                ev.preventDefault();
                active = (active + (ev.key === 'ArrowDown' ? 1 : -1) + matches.length) % (matches.length || 1);
                paint();
            } else if (ev.key === 'Enter' && matches[active]) {
                ev.preventDefault();
                window.location.href = matches[active].href;
            }
        });
        dialog.addEventListener('click', function (ev) { if (ev.target === dialog) { dialog.close(); } });
        document.addEventListener('keydown', function (ev) {
            if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'k') { ev.preventDefault(); open(); }
        });
        document.querySelectorAll('[data-palette-open]').forEach(function (b) { b.addEventListener('click', open); });
    };

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-theme-toggle]').forEach(function (b) { b.addEventListener('click', toggle); });
        buildPalette();
        if (!reduce) {
            document.addEventListener('pointermove', function (ev) {
                var card = ev.target.closest && ev.target.closest('.panel, .mv-card, .band-item, .stat');
                if (!card) { return; }
                var r = card.getBoundingClientRect();
                card.style.setProperty('--mx', (ev.clientX - r.left) + 'px');
                card.style.setProperty('--my', (ev.clientY - r.top) + 'px');
            });
        }
    });
})();
