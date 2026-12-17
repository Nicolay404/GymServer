# Despliegue en 2 computadoras (Cliente-Servidor)

```
PC CLIENTE                         PC SERVIDOR
Navegador → Astro :8080  ── HTTPS ─> PHP :8081 → PostgreSQL (no se expone)
```

## Requisitos (las dos PCs)
- Docker Desktop abierto.
- El proyecto (`git clone https://github.com/Nicolay404/GymServer`).
- La misma red: router de casa o hotspot del celular. El WiFi universitario suele bloquear la comunicación entre equipos.
- La IP de cada una: `ipconfig` → *Dirección IPv4* del adaptador Wi-Fi (no las de VMware ni WSL). Cambia al cambiar de red.

## PC SERVIDOR
1. En `.env` (copiado de `.env.example`): `DB_PASS`, `ADMIN_*`, `RECEP_*`, `API_KEY` y `SERVER_IP` (su propia IP).
2. Abrir el puerto, en PowerShell como administrador (una sola vez):
   ```powershell
   New-NetFirewallRule -DisplayName "FORJA servidor" -Direction Inbound -Protocol TCP -LocalPort 8081 -Action Allow
   ```
3. Crear los certificados HTTPS (en Git Bash; repetir si cambia la IP) y enviar a la PC cliente **solo** `certs/ca.pem`:
   ```bash
   bash tools/generar_certificados.sh servidor IP_de_esta_PC
   ```
4. Levantar:
   ```powershell
   docker compose down        # solo si estaba el modo de una PC; no borra datos
   docker compose -f docker-compose.servidor.yml up -d --build
   ```

## PC CLIENTE
1. Crear `.env` con solo tres líneas:
   ```
   SERVER_IP=IP_del_servidor
   CLIENT_IP=IP_de_esta_PC
   API_KEY=la_misma_del_servidor
   ```
2. Comprobar la conexión: `Test-NetConnection IP_del_servidor -Port 8081` debe dar `TcpTestSucceeded : True`.
3. Guardar el `ca.pem` recibido en la carpeta `certs/` y crear el certificado de este nodo (en Git Bash):
   ```bash
   bash tools/generar_certificados.sh cliente IP_de_esta_PC
   ```
4. Levantar y abrir https://localhost:8080 (el navegador avisa porque el certificado es propio: *Avanzado → Continuar*):
   ```powershell
   docker compose -f docker-compose.cliente.yml up -d --build
   ```

## Demostración
- Panel → pie de página → **Estado del sistema**: muestra la IP de cada PC.
- `docker logs --tail 5 forja-servidor` (PC servidor): llegan las peticiones. Docker Desktop muestra ahí una IP interna, no la del cliente.
- Detener el servidor (`docker compose -f docker-compose.servidor.yml stop servidor`): el cliente responde **502 · El nodo SERVIDOR no responde**. Volver con `start servidor`.

## Si no conecta
- Red de Windows en modo *Privada* y regla del firewall creada.
- IPs que empiezan con `172.17.` chocan con la red interna de Docker: usar router o hotspot.
- Error 403 "Acceso solo a través del nodo cliente": `API_KEY` distinta.
- Si cambió una IP, editar `.env` y repetir `up -d`.

Para trabajar en una sola PC sigue sirviendo `docker compose up -d --build`.
