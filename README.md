# FORJA · Sistema de gestión de gimnasio (Cliente-Servidor)

[![CI/CD Pipeline](https://github.com/Nicolay404/GymServer/actions/workflows/ci-cd.yml/badge.svg)](https://github.com/Nicolay404/GymServer/actions/workflows/ci-cd.yml)
[![Security Scan](https://github.com/Nicolay404/GymServer/actions/workflows/security.yml/badge.svg)](https://github.com/Nicolay404/GymServer/actions/workflows/security.yml)

Taller #2 de Arquitectura de Software. Autor: **Diego Nicolay Jiménez**.

## Arquitectura

```
Navegador ──HTTP──> NODO CLIENTE 192.168.50.10  (Astro: interfaz)
                          │ API JSON
                          v
                    NODO SERVIDOR 192.168.50.20  (PHP: sesión, permisos, reglas)
                          │
                          v
                    PostgreSQL 192.168.50.30
```

Solo el nodo cliente publica un puerto. El servidor y la base de datos no son accesibles desde fuera.

## Módulos

Servicios · Casilleros (con gemelo digital) · Rutinas · Dieta semanal · Accesos · Productos,
además de Miembros, Clases, Pagos, Instructores, Prospectos, Dashboard y sitio comercial.

## Cómo ejecutar

Requisito: Docker Desktop.

```bash
cp .env.example .env          # cambia las claves
docker compose up -d --build
```

Abre http://localhost:8080. El panel está en **Ingresar**, con los usuarios definidos en `.env`
(`admin` y `recepcion`).

Apagar sin perder datos: `docker compose down`.

## Estructura

| Carpeta | Nodo | Contenido |
|---|---|---|
| `frontend/` | Cliente | Aplicación Astro: páginas, componentes y estilos |
| `public/`, `controllers/`, `models/`, `config/` | Servidor | API en PHP (MVC) |
| `database/` | Base de datos | `schema.sql` con datos de ejemplo |

## Seguridad (DevSecOps)

- Contraseñas con bcrypt, roles, token CSRF y escrituras solo por POST.
- Consultas preparadas, salidas escapadas y cabeceras CSP.
- Auditoría de accesos a datos personales y consentimientos según la LOPDP (Ecuador).
- El pipeline valida sintaxis, estilo, análisis estático, secretos, dependencias, base de datos y compilación.

Guion de la demostración: [GUIA_VIDEO.md](GUIA_VIDEO.md).
