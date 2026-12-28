# Despliegue de eventos-app en el servidor casero

La app queda en **https://eventos.devjgomez.com**, en el CT 100 «servicios», con el mismo patrón
de finanzas y juegos: push a `main` → runner propio → `docker compose up -d --build` → túnel de Cloudflare.

```
Invitado / admin ──HTTPS──> Cloudflare Tunnel ──> eventos-web :8083 (Apache + PHP 8.3)
                                                     │  red interna
                                                     ├──> eventos-db   (MySQL 8.4, volumen eventos_db)
                                                     └──> eventos-cola (queue:work) ──> whatsapp:3000 ──> WhatsApp
```

| Contenedor | Qué hace |
|---|---|
| `eventos-web` | La app. Al arrancar aplica migraciones y crea los roles. Puerto `127.0.0.1:8083` |
| `eventos-cola` | Envía las invitaciones de WhatsApp una por una, con pausa entre mensajes |
| `eventos-db` | MySQL 8.4. No se expone fuera de Docker |
| `whatsapp` | API de WhatsApp (repo `whatsapp-service`, carpeta `servidor`). Compartida con n8n |

## Variables y secretos

GitHub → `eventros-app` → Settings → Environments → **produccion**:

| Tipo | Nombre | Valor |
|---|---|---|
| Variable | `APP_URL` | `https://eventos.devjgomez.com` (sin barra final) |
| Variable | `PUERTO` | `8083` |
| Secret | `APP_KEY` | Salida de `php artisan key:generate --show` |
| Secret | `DB_PASSWORD` | `openssl rand -hex 24` |
| Secret | `DB_ROOT_PASSWORD` | `openssl rand -hex 24` |
| Secret | `WHATSAPP_API_KEY` | La misma `NODE_API_KEY` del API de WhatsApp |

Usar valores en hexadecimal para las claves de la base: un `$` o un `#` dentro del `.env` se interpretan.
Si `APP_KEY` cambia, se cierran las sesiones abiertas.

El workflow arma un `.env` temporal con estos valores y lo borra al terminar.

## Primera vez

1. **Runner** en el CT 100: GitHub → `eventros-app` → Settings → Actions → Runners → *New self-hosted runner*.
   Seguir los comandos que muestra esa página dentro de `/opt/runners/eventos`, como el usuario `github`,
   agregando `--name servicios-eventos --labels eventos` al `config.sh`. Luego `./svc.sh install github` y `./svc.sh start`.
2. **Environment `produccion`** con las variables y secretos de la tabla.
3. **API de WhatsApp** desplegada primero (ver `servidor/README.md` en `whatsapp-service`), para que exista el host `whatsapp`.
4. **Túnel**: Cloudflare → Networking → Tunnels → `servidor-casa` → Routes → `eventos.devjgomez.com` → `http://localhost:8083`.
5. **Publicar**: pasar los cambios a `main` y hacer push (o Actions → *Desplegar eventos* → Run workflow).
6. **Administrador**, en la consola del CT 100:

   ```bash
   docker exec -it eventos-web php artisan admin:crear
   ```

   Pide correo y contraseña; la contraseña no queda en el repo ni en variables. El mismo comando sirve para cambiarla.
7. **Vincular WhatsApp**: entrar a la app → *Envío de invitaciones* → *Conectar WhatsApp* → escanear el QR.

## Enviar invitaciones

- El texto sale de la **descripción del evento**, con `{{NOMBRES_COMPLETOS}}` y `{{URL}}`.
- El video se elige en *Adjuntar por WhatsApp*: la lista muestra los archivos de `/opt/whatsapp/media` del servidor.
- *Enviar todas* por WhatsApp deja las invitaciones **en cola**: salen una por una, con una pausa de
  `WHATSAPP_GAP_SECONDS` (20 s) más unos segundos al azar. *Consultar* muestra el avance: `pending` → `sent` o `failed`.
- No se repite a quien ya la recibió. *Reenviar fallidas* vuelve a encolar solo las que fallaron.

## Comandos útiles (CT 100)

| Para qué | Comando |
|---|---|
| Ver contenedores | `docker ps --format "table {{.Names}}\t{{.Status}}"` |
| Logs de la app | `docker logs eventos-web --tail=50` |
| Logs de los envíos | `docker logs eventos-cola --tail=50` |
| Trabajos en cola | `docker exec eventos-web php artisan queue:monitor default` |
| Respaldo de la base | `docker exec eventos-db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction eventos' > /root/backups/eventos_$(date +%F).sql` |

## En el PC

- `WHATSAPP_URL=http://127.0.0.1:3000` y `WHATSAPP_API_KEY` en el `.env`, con el servicio de `whatsapp-service/servidor` corriendo.
- El envío va en cola: poner `QUEUE_CONNECTION=sync` (envía de inmediato, sin pausas) o correr `php artisan queue:work`.
- El registro público quedó apagado (`APP_ALLOW_REGISTRATION=false`); el admin se crea con `php artisan admin:crear`.
