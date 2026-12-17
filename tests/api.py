"""Contrato, pruebas hostiles, SSE y caida del servidor (CS-002, CS-004, CS-005).

Uso: python tests/api.py http://localhost:8081 [--reiniciar]
Crea un casillero de prueba y lo elimina al terminar.
"""
import json
import subprocess
import sys
import threading
import time
import urllib.error
import urllib.request

import jsonschema

from tokens import NoRedirect, check, failures, login, os

ROOT = next((a for a in sys.argv[1:] if a.startswith('http')), 'https://localhost:8081') + '/index.php/api/v1'
opener = urllib.request.build_opener(NoRedirect)
spec = json.load(open('docs/openapi.json', encoding='utf-8'))


def request(method, path, token=None, body=None, headers=None):
    all_headers = {'X-Api-Key': os.environ.get('API_KEY', ''), 'Content-Type': 'application/json'}
    all_headers.update(headers or {})
    if token:
        all_headers['Authorization'] = 'Bearer ' + token
    data = body if isinstance(body, bytes) else json.dumps(body).encode() if body is not None else None
    try:
        return opener.open(urllib.request.Request(ROOT + path, data, all_headers, method=method), timeout=40)
    except urllib.error.HTTPError as error:
        return error


def call(*args, **kwargs):
    res = request(*args, **kwargs)
    text = res.read().decode()
    return res.getcode(), res.headers, json.loads(text) if text else None


def is_problem(headers, body, status):
    required = spec['components']['schemas']['Problema']['required']
    return (headers['Content-Type'].startswith('application/problem+json')
            and all(k in body for k in required) and body['status'] == status)


jar, _ = login()
token = jar['forja_acceso']

# Contrato: cada listado documentado responde como dice el contrato
resources = [p for p, v in spec['paths'].items() if 'get' in v and '{' not in p and 'eventos' not in p]
resources = [p for p in resources if 'application/json' in spec['paths'][p]['get']['responses']['200'].get('content', {})]


def conforms(data, schema):
    try:
        jsonschema.validate(data, dict(schema, components=spec['components']))
        return True
    except jsonschema.ValidationError as error:
        print('     ', list(error.path), error.message[:150])
        return False


def response_schema(path):
    return spec['paths'][path]['get']['responses']['200']['content']['application/json']['schema']


listed, detailed = 0, 0
for path in resources:
    code, _, body = call('GET', path, token)
    if code == 200 and conforms(body, response_schema(path)):
        listed += 1
    if body.get('data'):
        code, _, one = call('GET', f"{path}/{body['data'][0]['id']}", token)
        detailed += 0 if code == 200 and conforms(one, response_schema(path + '/{id}')) else -100
        detailed += 1
check(f'contrato: {listed}/{len(resources)} listados cumplen su esquema campo por campo', listed == len(resources) == 11)
check(f'contrato: {detailed} consultas por id cumplen su esquema', detailed > 0)

# Pruebas hostiles
code, headers, body = call('GET', '/casilleros')
check('sin token: 401 problem+json', code == 401 and is_problem(headers, body, 401))
code, headers, body = call('POST', '/casilleros', token, {'code': 'X' * 50, 'status': 'hackeado', 'monthly_fee': -1})
check('datos hostiles: 422 con errores por campo',
      code == 422 and is_problem(headers, body, 422) and {'code', 'location', 'status', 'monthly_fee'} <= set(body['errors']))
code, headers, body = call('POST', '/casilleros', token, b'{no es json')
check('JSON roto: 400', code == 400 and is_problem(headers, body, 400))
code, headers, body = call('POST', '/casilleros', None, {}, {'Cookie': 'forja_acceso=' + token})
check('escritura solo con cookie (CSRF): 401', code == 401)
code, headers, body = call('GET', '/usuarios', token)
check('recurso inexistente: 404', code == 404 and is_problem(headers, body, 404))
trace = '00-' + 'a' * 32 + '-' + 'b' * 16 + '-01'
_, headers, body = call('GET', '/nada', token, headers={'traceparent': trace})
check('propaga traceparent', body['traceparent'] == trace and headers['X-Trace-Parent'] == trace)

# SSE: el aviso llega en menos de 2 s tras un cambio
events = []
ready = threading.Event()


def listen():
    stream = request('GET', '/eventos/casilleros', token)
    for raw in stream:
        line = raw.decode().strip()
        if line.startswith('event: casilleros'):
            events.append(time.time())
            ready.set()
            if len(events) == 2:
                return


thread = threading.Thread(target=listen, daemon=True)
thread.start()
ready.wait(10)
record = {'code': 'ZZ-99', 'location': 'general', 'status': 'available', 'monthly_fee': 5}
start = time.time()
code, headers, body = call('POST', '/casilleros', token, record)
check('crear: 201 con Location', code == 201 and headers['Location'].startswith('/index.php/api/v1/casilleros/'))
created = body['data']['id']
thread.join(6)
delay = events[1] - start if len(events) > 1 else None
check(f'SSE avisa el cambio en menos de 2 s ({delay and round(delay, 2)} s)', delay is not None and delay < 2)
code, _, body = call('PUT', f'/casilleros/{created}', token, dict(record, monthly_fee=7))
check('actualizar: 200', code == 200 and float(body['data']['monthly_fee']) == 7)

# Dos instancias: se apaga una y la otra atiende la misma sesion
if '--replica' in sys.argv:
    compose = ['docker', 'compose', '-f', 'docker-compose.servidor.yml']
    subprocess.run(compose + ['run', '-d', '--name', 'forja-servidor-2', '-p', '8082:443', 'servidor'],
                   check=True, capture_output=True)
    try:
        time.sleep(6)
        subprocess.run(['docker', 'stop', 'forja-servidor'], check=True, capture_output=True)
        first, ROOT = ROOT, ROOT.replace(':8081', ':8082')
        check('con una instancia apagada, la otra atiende el mismo token', call('GET', '/casilleros', token)[0] == 200)
        ROOT = first
    finally:
        subprocess.run(['docker', 'start', 'forja-servidor'], check=True, capture_output=True)
        subprocess.run(['docker', 'rm', '-f', 'forja-servidor-2'], capture_output=True)
        time.sleep(5)

# Sin estado: el mismo token sigue valiendo tras reiniciar el servidor
if '--reiniciar' in sys.argv:
    subprocess.run(['docker', 'restart', 'forja-servidor'], check=True, capture_output=True)
    for _ in range(30):
        time.sleep(1)
        try:
            code = call('GET', '/casilleros', token)[0]
            break
        except OSError:
            code = 0
    check('tras reiniciar el servidor la sesion continua', code == 200)

check('eliminar: 204', call('DELETE', f'/casilleros/{created}', token)[0] == 204)
print(f'\n{len(failures)} fallos')
sys.exit(1 if failures else 0)
