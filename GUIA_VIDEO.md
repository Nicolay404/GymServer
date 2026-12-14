# Guía para el video (5 min) — Taller #2 Cliente-Servidor

## 0. Antes de grabar (1 vez)
```bash
cp .env.example .env          # y cambia DB_PASS
docker compose up -d --build  # levanta los 3 contenedores
```
Abre http://localhost:8080 (sitio comercial) y deja dos terminales listas. El panel está en **Ingresar**; los usuarios y claves son los `ADMIN_*` y `RECEP_*` de tu archivo `.env`.
Antes de grabar, no muestres el archivo `.env` en pantalla.

> Para reiniciar los datos de ejemplo: `docker compose down -v && docker compose up -d`
> (OJO: borra la base de datos de Docker y la vuelve a crear desde `database/schema.sql`).

## 1. Arquitectura y nodos (≈1 min)
| Nodo | Contenedor | IP | Rol |
|---|---|---|---|
| CLIENTE | `forja-cliente` (nginx) | **192.168.50.10** | Sirve CSS/JS y reenvía las peticiones HTTP al servidor. Es el único con puerto publicado (8080). |
| SERVIDOR | `forja-servidor` (Apache + PHP) | **192.168.50.20** | Router, controladores, modelos y vistas (MVC). |
| BD | `forja-db` (PostgreSQL) | 192.168.50.30 | Datos. Solo el servidor la ve. |

Comandos para mostrar en pantalla:
```bash
docker compose ps
docker network inspect forja_gymnet --format '{{range .Containers}}{{.Name}} {{.IPv4Address}}{{"\n"}}{{end}}'
curl -sI http://localhost:8080/ | grep -iE "x-served-by|x-via-client-node"   # → nodo-servidor / 192.168.50.10
curl -sI http://localhost:8080/assets/css/style.css | grep -i x-served-by   # → nodo-cliente
docker logs --tail 3 forja-servidor      # las peticiones llegan desde 192.168.50.10
```
- En la app, **el pie de página** muestra: `CLIENTE (tu IP) → NODO CLIENTE 192.168.50.10 → SERVIDOR 192.168.50.20`.
- Prueba de dependencia: `docker compose stop servidor` → recarga el navegador → **502 Bad Gateway** (el cliente no funciona sin el servidor). Luego `docker compose start servidor`.

## 2. Demo funcional (≈2 min) — los 6 módulos
0. **Sitio comercial** (público): animaciones, horario, planes y tienda salidos de la base de datos. Envía el formulario de clase gratis (con consentimiento).
   Luego **Ingresar** como admin y muestra el registro en **Prospectos**. Como recepción, Rutinas y Dietas no aparecen y no se puede eliminar (403).
1. **Dashboard**: KPIs, afluencia por hora, ocupación de casilleros, top de tienda y alertas.
2. **Accesos** → "Registrar entrada" con *Carlos López* → **denegado: membresía vencida** (la regla se valida en el SERVIDOR).
3. **Pagos** → cobrar el plan Mensual a Carlos → volver a Accesos → ahora **permitido**. Registrar salida.
4. **Casilleros**: asignar uno a un miembro que ya tiene otro → error de negocio. Liberar H-02 (vencido).
5. **Rutinas** → "Ejercicios": plan semanal; agregar un ejercicio.
6. **Dieta semanal** → "Ver semana": cuadrícula día × comida con total calórico (verde = ±10 % del objetivo). Mostrar el **consentimiento de datos de salud** obligatorio.
7. **Productos** → vender 2 unidades (el stock baja; con stock insuficiente se rechaza). Alertas "Reponer" o "Vencido".
8. **Servicios**: un servicio de entrenamiento sin instructor es rechazado.
9. **Miembros** → "Ficha": derecho de acceso, exportación JSON (portabilidad), rectificar y eliminar todos los datos.

## 3. Pipeline DevSecOps y seguridad (≈1.5 min)
Ve a GitHub → pestaña *Actions* → último run de **CI/CD Pipeline - DevSecOps** y **Security Scan**.

| Job / paso | Qué valida | Resultado |
|---|---|---|
| Sintaxis PHP (`php -l`) | Todos los .php | ✅ sin errores |
| PHP_CodeSniffer PSR-12 | Estilo | ✅ sin errores de formato (solo quedan los avisos de *namespace* y *side-effects*, que vienen del diseño original con `require_once` y sin namespaces) |
| PHPStan nivel 5 | Tipos, métodos y variables | ✅ **0 errores** |
| Funciones peligrosas | `eval/exec/system/...` | ✅ ninguna llamada |
| Prepared statements | Sin `->query(` | ✅ el 100 % de las consultas usa `prepare()` + `execute()` |
| Sanitización de salidas | Cada `echo` / `<?=` en las vistas | ✅ todo pasa por `htmlspecialchars` (`e()`) |
| Esquema BD en PostgreSQL 14 | `schema.sql` en una BD limpia | ✅ 17 tablas |
| Credenciales en config/ | Contraseñas escritas en el código | ✅ ahora se leen de variables de entorno (`.env`) |

**Hallazgo para comentar:** las reglas grep originales daban *falsos positivos*: `exec` coincidía con `->execute()` de PDO, y el patrón `echo.*$` coincidía con palabras como "der**echo**". Se corrigieron para buscar **llamadas reales** y para revisar **cada salida** de las vistas, lo que hace la comprobación más estricta. Además, el grep de `->query(` estaba roto: grep tomaba `->query(` como una opción.

Controles de seguridad implementados (OWASP):
- **Login** con contraseñas cifradas (bcrypt), sesión regenerada al entrar y bloqueo tras 5 intentos.
- **Roles**: visitante (solo sitio), recepción (operación diaria) y admin (todo).
- Token **CSRF** en todos los formularios, verificado en el router (403 si falta).
- Eliminar y modificar datos **solo por POST** (405 si llega por GET).
- **Listas blancas** de controladores y acciones (404 si no están).
- **Escape de salidas** contra XSS. Prueba: un nombre con `<script>` se muestra escapado.
- Cabeceras: **CSP**, `X-Frame-Options`, `nosniff` y `Referrer-Policy`. Cookie de sesión `HttpOnly` y `SameSite`.
- Los errores no muestran detalles técnicos; quedan en el log del servidor.
- **Auditoría** (`audit_log`): quién creó, editó, borró, consultó o exportó datos personales, sin guardar el contenido del dato.

**LOPDP (Ecuador)**:
- Consentimiento con fecha al registrar un miembro.
- Consentimiento separado para datos de salud (dietas).
- Texto de finalidad en cada formulario.
- Página de política de privacidad.
- Derechos de acceso, rectificación, eliminación y portabilidad.

## 4. Cierre (≈20 s)
Se agregaron 6 módulos (más instructores y dashboard) **sin romper el estilo Cliente-Servidor**. El navegador solo pide y muestra. El servidor valida, aplica las reglas de negocio y accede a la base de datos. Cada incremento pasa por el pipeline.
