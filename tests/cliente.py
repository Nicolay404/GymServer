"""Nodo cliente: HTML sin JavaScript (CS-001), 422 (CS-005) y SSE (CS-002).

Uso: python tests/cliente.py http://localhost:8080
"""
import re
import ssl
import sys
import urllib.error
import urllib.parse
import urllib.request

from tokens import NoRedirect, check, failures, os

BASE = next((a for a in sys.argv[1:] if a.startswith('http')), 'https://localhost:8080')
tls = ssl.create_default_context()
if os.path.exists('certs/cliente.pem'):
    tls.load_verify_locations('certs/cliente.pem')  # certificado propio del nodo cliente
opener = urllib.request.build_opener(NoRedirect, urllib.request.HTTPSHandler(context=tls))
jar = {}


def call(path, form=None, stream=False):
    headers = {'Cookie': '; '.join(f'{k}={v}' for k, v in jar.items())} if jar else {}
    data = urllib.parse.urlencode(form).encode() if form is not None else None
    try:
        res = opener.open(urllib.request.Request(BASE + path, data, headers), timeout=30)
    except urllib.error.HTTPError as error:
        res = error
    for header in res.headers.get_all('Set-Cookie') or []:
        name, value = header.split(';')[0].split('=', 1)
        jar[name] = value
    if stream:
        return res.getcode(), res
    return res.getcode(), res.read().decode('utf-8', 'replace')


def csrf(html):
    return re.search(r'name="csrf" value="([^"]+)"', html).group(1)


code, html = call('/')
check('portada renderizada en el servidor (h1 y planes sin ejecutar JS)',
      code == 200 and '<h1' in html and len(re.sub(r'<script.*?</script>|<[^>]+>', ' ', html, flags=re.S).split()) > 300)

code, html = call('/index.php?controller=auth')
token = csrf(html)
code, _ = call('/index.php?controller=auth&action=login',
               {'csrf': token, 'username': os.environ['ADMIN_USER'], 'password': os.environ['ADMIN_PASS']})
check('inicio de sesion a traves del nodo cliente', code == 302 and 'forja_acceso' in jar)

code, html = call('/index.php?controller=locker&action=create')
check('el formulario lleva las restricciones del servidor', 'maxlength="10"' in html and 'required' in html)
code, html = call('/index.php?controller=locker&action=store', {'csrf': csrf(html), 'code': '', 'monthly_fee': '-1'})
check('datos no validos: el navegador recibe 422', code == 422 and 'Revisa los campos' in html)

code, stream = call('/eventos/casilleros', stream=True)
first = [stream.readline().decode() for _ in range(4)]
check('SSE llega a traves del nodo cliente',
      code == 200 and stream.headers['Content-Type'].startswith('text/event-stream') and any('casilleros' in x for x in first))

# Todas las pantallas, a través de la API REST


def view(path):
    code, html = call(path)
    if code != 200:
        print('     ', path, code)
    return code == 200, html


modules = ['member', 'class', 'payment', 'instructor', 'lead', 'service', 'locker', 'routine', 'diet', 'access', 'product']
pages = ['/index.php?controller=dashboard', '/index.php?controller=privacy']
pages += [f'/index.php?controller={m}' for m in modules] + [f'/index.php?controller={m}&action=create' for m in modules]
details = {'member': ['show', 'edit', 'export'], 'routine': ['show', 'edit'], 'diet': ['show', 'edit'],
           'locker': ['edit'], 'class': ['edit'], 'product': ['edit']}
for module, actions in details.items():
    found = re.search(rf'controller={module}&(?:amp;|#38;)?action=(?:show|edit)&(?:amp;|#38;)?id=(\d+)',
                      call(f'/index.php?controller={module}')[1])
    if found:
        pages += [f'/index.php?controller={module}&action={a}&id={found[1]}' for a in actions]
results = [view(p)[0] for p in pages]
check(f'{sum(results)}/{len(pages)} pantallas responden 200 a traves de la API REST', all(results))

token = csrf(call('/index.php?controller=locker&action=create')[1])
record = {'csrf': token, 'code': 'ZZ-98', 'location': 'general', 'status': 'available', 'monthly_fee': '5'}


def post(action, fields):
    return call(f'/index.php?controller=locker&action={action}', fields)[0]


created = post('store', record)
listing = call('/index.php?controller=locker')[1]
ids = [int(x) for x in re.findall(r'controller=locker&(?:amp;|#38;)?action=edit&(?:amp;|#38;)?id=(\d+)', listing)]
new_id = max(ids)
check('crear desde la pantalla (POST)', created == 302 and 'ZZ-98' in listing)
check('editar desde la pantalla (PUT)',
      post('update', dict(record, id=new_id, monthly_fee='9')) == 302
      and 'value="9' in call(f'/index.php?controller=locker&action=edit&id={new_id}')[1])
check('eliminar desde la pantalla (DELETE)',
      post('delete', {'csrf': token, 'id': new_id}) == 302 and 'ZZ-98' not in call('/index.php?controller=locker')[1])
check('un cambio por GET no se acepta', call('/index.php?controller=locker&action=delete&id=1')[0] == 404)
check('sin token CSRF: 403', post('delete', {'id': new_id}) == 403)
check('cerrar sesion (DELETE)', call('/index.php?controller=auth&action=logout', {'csrf': token})[0] == 302)

print(f'\n{len(failures)} fallos')
sys.exit(1 if failures else 0)
