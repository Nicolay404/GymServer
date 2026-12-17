"""Pruebas de CS-004 contra el nodo servidor. Uso: python tests/tokens.py http://localhost:8081

Lee API_KEY, ADMIN_USER y ADMIN_PASS de .env o del entorno. No imprime secretos.
"""
import base64
import json
import os
import sys
import time
import urllib.error
import urllib.parse
import urllib.request

BASE = (next((a for a in sys.argv[1:] if a.startswith('http')), None) or 'https://localhost:8081') + '/index.php/api/v1'
if os.path.exists('certs/ca.pem'):
    os.environ.setdefault('SSL_CERT_FILE', 'certs/ca.pem')
if os.path.exists('.env'):
    for line in open('.env', encoding='utf-8'):
        if '=' in line and not line.startswith('#'):
            key, value = line.strip().split('=', 1)
            os.environ.setdefault(key, value)


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


opener = urllib.request.build_opener(NoRedirect)
failures = []
secure_cookies = [True]


def call(jar, query='', form=None, method=None):
    headers = {'X-Api-Key': os.environ.get('API_KEY', ''), 'Accept': 'application/vnd.forja.vista+json'}
    if jar:
        headers['Cookie'] = '; '.join(f'{k}={v}' for k, v in jar.items())
    data = urllib.parse.urlencode(form).encode() if form is not None else None
    try:
        res = opener.open(urllib.request.Request(BASE + query, data, headers, method=method))
    except urllib.error.HTTPError as error:
        res = error
    for header in res.headers.get_all('Set-Cookie') or []:
        if header.startswith('forja_') and 'secure' not in header.lower():
            secure_cookies.clear()
        name, value = header.split(';')[0].split('=', 1)
        if value in ('', 'deleted'):
            jar.pop(name, None)
        else:
            jar[name] = value
    return res.getcode(), res.read().decode('utf-8', 'replace')


def check(name, ok):
    print(('OK   ' if ok else 'FALLA'), name)
    if not ok:
        failures.append(name)


def login():
    jar = {}
    _, body = call(jar, '/sesion')
    token = json.loads(body)['ctx']['csrf']
    code, _ = call(jar, '/sesion', {
        'csrf': token, 'username': os.environ['ADMIN_USER'], 'password': os.environ['ADMIN_PASS']})
    return jar, code


def b64(data):
    return base64.urlsafe_b64encode(json.dumps(data).encode()).rstrip(b'=').decode()


MEMBERS = '/miembros'
def main():
    jar, code = login()
    check('inicio de sesion entrega token de acceso y de renovacion',
          code == 302 and 'forja_acceso' in jar and 'forja_renovacion' in jar and 'PHPSESSID' not in jar)
    check('con token de acceso se entra al modulo', call(dict(jar), MEMBERS)[0] == 200)

    check('las cookies de sesion llevan Secure', not BASE.startswith('https') or secure_cookies)

    head, body, mac = jar['forja_acceso'].split('.')
    claims = json.loads(base64.urlsafe_b64decode(body + '=='))
    check('vida del token de acceso de 10 minutos o menos', claims['exp'] - claims['iat'] <= 600)
    bad = {
        'token alg none': b64({'alg': 'none'}) + '.' + body + '.',
        'token con firma alterada': head + '.' + b64(dict(claims, role='admin', name='otro')) + '.' + mac,
        'token expirado': head + '.' + b64(dict(claims, exp=int(time.time()) - 5)) + '.' + mac,
        'token de otra audiencia': jar.get('forja_estado', 'a.b.c'),
    }
    for name, value in bad.items():
        check('rechaza ' + name, call({'forja_acceso': value}, MEMBERS)[0] == 302)

    old = jar['forja_renovacion']
    renewed = {'forja_renovacion': old}
    check('renueva la sesion con el token de renovacion',
          call(renewed, MEMBERS)[0] == 200 and renewed.get('forja_renovacion') not in (None, old))
    print('     esperando 11 s para reutilizar el token ya consumido...')
    time.sleep(11)
    check('rechaza un token de renovacion reutilizado', call({'forja_renovacion': old}, MEMBERS)[0] == 302)
    check('la reutilizacion revoca toda la familia',
          call({'forja_renovacion': renewed['forja_renovacion']}, MEMBERS)[0] == 302)

    jar, _ = login()
    refresh = jar['forja_renovacion']
    token = json.loads(call(jar, MEMBERS)[1])['ctx']['csrf']
    call(jar, '/sesion', {'csrf': token}, method='DELETE')
    check('cerrar sesion revoca la renovacion', call({'forja_renovacion': refresh}, MEMBERS)[0] == 302)

    print(f'\n{len(failures)} fallos')
    sys.exit(1 if failures else 0)


if __name__ == '__main__':
    main()
