# Despliegue en la nube (gratis): Vercel + Render

```
Navegador ──> VERCEL  (nodo CLIENTE: Astro)
                 │  HTTPS + clave API_KEY
                 v
              RENDER  (nodo SERVIDOR: PHP)  ──>  PostgreSQL de Render
```

El servidor solo responde a peticiones que traigan la clave `API_KEY`, así que nadie puede usar la API directamente.

> Límites del plan gratuito de Render: el servidor **se duerme tras 15 min sin visitas** (la primera petición tarda cerca de 1 min) y la base de datos **caduca a los 30 días**.

## 1. Servidor en Render

1. Entra a https://render.com con tu cuenta de GitHub.
2. **New → Blueprint** y elige el repositorio `GymServer`. Render lee `render.yaml`.
3. Render pide tres valores. Escríbelos tú, no los pongas en ningún archivo:
   - `API_KEY`: una clave larga y aleatoria (guárdala, la necesitas en Vercel).
   - `ADMIN_PASS` y `RECEP_PASS`: claves de al menos 8 caracteres.
4. **Apply**. En unos minutos tendrás una dirección como `https://forja-servidor-xxxx.onrender.com`.
   Al abrirla debe decir *"Acceso solo a través del nodo cliente"*: es lo correcto.

Las tablas y los datos de ejemplo se crean solos en el primer arranque.

## 2. Cliente en Vercel

1. Entra a https://vercel.com con GitHub → **Add New → Project** → importa `GymServer`.
2. **Root Directory**: `frontend`. El framework se detecta como Astro.
3. En **Environment Variables** agrega:

   | Nombre | Valor |
   |---|---|
   | `API_URL` | la dirección de Render, con `https://` y sin `/` al final |
   | `API_KEY` | la misma clave del paso 1 |
   | `API_TIMEOUT_MS` | `60000` (da tiempo a que el servidor despierte) |

4. **Deploy**. Abre la dirección de Vercel e ingresa con `admin` y la clave `ADMIN_PASS`.

## 3. Antes de grabar el video

Abre el sitio una vez para despertar el servidor. Para mostrar los dos nodos:

```powershell
nslookup <tu-app>.vercel.app
nslookup forja-servidor-xxxx.onrender.com
```

Cada proveedor administra sus IPs. La demostración con IPs fijas está en `docker compose` (ver `GUIA_VIDEO.md`).

## Notas

- Cada push a `main` vuelve a desplegar ambos nodos.
- Los videos del sitio se sirven desde Vercel. Si el repositorio fuera de otra persona, necesitarías su permiso para importarlo.
- Docker sigue funcionando igual: el mismo código elige el adaptador según el entorno.
