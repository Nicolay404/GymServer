/**
 * Gemelo digital del vestidor (CLIENTE).
 * Cada pocos segundos pide al SERVIDOR el estado actual y actualiza las puertas.
 * Solo usa textContent y atributos: nada de HTML construido a mano.
 */
(function () {
    var twin = document.querySelector('[data-twin]');
    if (!twin) {
        return;
    }
    var labels = { available: 'Libre', occupied: 'Ocupado', maintenance: 'Mantenimiento', late: 'Alquiler vencido' };
    var empty = twin.querySelector('[data-twin-empty]');
    var detail = twin.querySelector('[data-twin-detail]');
    var feed = twin.querySelector('[data-twin-feed]');
    var live = twin.querySelector('[data-twin-live]');
    var clock = twin.querySelector('[data-twin-clock]');
    var feedUsed = false;
    var openId = null;

    var doors = function (root) {
        return Array.prototype.slice.call(root.querySelectorAll('[data-door]'));
    };
    var put = function (name, value) {
        detail.querySelector('[data-d="' + name + '"]').textContent = value || '—';
    };

    var show = function (door) {
        openId = door ? door.getAttribute('data-door') : null;
        doors(twin).forEach(function (d) { d.classList.toggle('is-open', d === door); });
        detail.hidden = !door;
        empty.hidden = !!door;
        if (!door) {
            return;
        }
        var state = door.getAttribute('data-state');
        put('zone', 'Vestidor ' + door.getAttribute('data-zone'));
        put('code', door.getAttribute('data-code'));
        put('state', labels[state]);
        put('member', door.getAttribute('data-member'));
        put('from', door.getAttribute('data-from'));
        put('until', door.getAttribute('data-until'));
        put('fee', door.getAttribute('data-fee'));
        detail.querySelector('[data-d="edit"]').setAttribute('href', door.getAttribute('data-edit'));
        detail.querySelector('[data-d="id"]').value = openId;
        var release = detail.querySelector('[data-twin-release]');
        release.hidden = state !== 'occupied' && state !== 'late';
        release.style.display = release.hidden ? 'none' : '';
        release.setAttribute('data-confirm', '¿Liberar el casillero ' + door.getAttribute('data-code') + '?');
    };

    twin.addEventListener('click', function (ev) {
        var door = ev.target.closest('[data-door]');
        if (door) {
            show(door.getAttribute('data-door') === openId ? null : door);
        } else if (ev.target.closest('[data-twin-close]')) {
            show(null);
        }
    });

    var note = function (text) {
        if (!feedUsed) {
            feed.textContent = '';
            feedUsed = true;
        }
        var li = document.createElement('li');
        li.textContent = new Date().toLocaleTimeString('es-EC', { hour: '2-digit', minute: '2-digit' }) + ' · ' + text;
        feed.insertBefore(li, feed.firstChild);
        while (feed.children.length > 5) { feed.removeChild(feed.lastChild); }
    };

    var apply = function (fresh) {
        var current = doors(twin);
        var next = doors(fresh);
        if (next.length !== current.length) {
            window.location.reload();
            return;
        }
        next.forEach(function (source) {
            var door = twin.querySelector('[data-door="' + source.getAttribute('data-door') + '"]');
            if (!door) {
                return;
            }
            var before = door.getAttribute('data-state') + '|' + door.getAttribute('data-member') + '|' + door.getAttribute('data-until');
            var after = source.getAttribute('data-state') + '|' + source.getAttribute('data-member') + '|' + source.getAttribute('data-until');
            if (before === after) {
                return;
            }
            ['data-state', 'data-member', 'data-from', 'data-until', 'data-fee', 'aria-label'].forEach(function (name) {
                door.setAttribute(name, source.getAttribute(name));
            });
            door.querySelector('.door-avatar').textContent = source.querySelector('.door-avatar').textContent;
            var wasOpen = door.classList.contains('is-open');
            door.className = source.className + (wasOpen ? ' is-open' : '');
            void door.offsetWidth; // reinicia la animación de cambio
            door.classList.add('is-changed');
            var member = source.getAttribute('data-member');
            note(source.getAttribute('data-code') + ': ' + labels[source.getAttribute('data-state')].toLowerCase() + (member ? ' · ' + member : ''));
            if (wasOpen) { show(door); }
        });
        Object.keys(labels).forEach(function (state) {
            twin.querySelector('[data-twin-count="' + state + '"]').textContent = doors(twin).filter(function (d) {
                return d.getAttribute('data-state') === state;
            }).length;
        });
    };

    var offline = function (text) {
        live.classList.add('is-off');
        clock.textContent = text;
    };
    var poll = function () {
        if (document.hidden) {
            return;
        }
        window.fetch(twin.getAttribute('data-source'), { credentials: 'same-origin', cache: 'no-store' })
            .then(function (res) {
                if (!res.ok) { throw new Error('sin servidor'); }
                return res.text();
            })
            .then(function (html) {
                var fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-twin]');
                if (!fresh) {
                    offline('Sesión terminada');
                    return;
                }
                apply(fresh);
                live.classList.remove('is-off');
                clock.textContent = 'En vivo · ' + new Date().toLocaleTimeString('es-EC');
            })
            .catch(function () { offline('Sin conexión con el servidor'); });
    };
    // El SERVIDOR avisa los cambios por SSE; si no hay EventSource se consulta cada 4 s
    if (window.EventSource) {
        var events = new EventSource('/eventos/casilleros');
        events.addEventListener('casilleros', poll);
        events.onerror = function () {
            if (events.readyState === EventSource.CLOSED) {
                window.setInterval(poll, 4000);
            }
        };
    } else {
        window.setInterval(poll, 4000);
    }

    // La sala se inclina siguiendo el cursor
    var stage = twin.querySelector('[data-twin-stage]');
    var room = twin.querySelector('[data-twin-room]');
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        stage.addEventListener('pointermove', function (ev) {
            var r = stage.getBoundingClientRect();
            room.style.setProperty('--ry', (((ev.clientX - r.left) / r.width - 0.5) * 9).toFixed(2) + 'deg');
            room.style.setProperty('--rx', ((0.5 - (ev.clientY - r.top) / r.height) * 5).toFixed(2) + 'deg');
        });
        stage.addEventListener('pointerleave', function () {
            room.style.setProperty('--ry', '0deg');
            room.style.setProperty('--rx', '0deg');
        });
    }
})();
