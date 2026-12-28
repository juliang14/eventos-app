#!/bin/sh
# Arranque del contenedor. ROL=web (Apache) o ROL=cola (trabajador de la cola).
set -e
cd /var/www/app

art() {
    runuser -u www-data -- php artisan "$@"
}

# El volumen de storage/app llega vacío la primera vez.
mkdir -p storage/app/public storage/app/private \
    storage/framework/cache/data storage/framework/sessions storage/framework/views \
    storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if [ "${ROL:-web}" = "web" ]; then
    # Migraciones y roles: solo el contenedor web, para que no corran dos veces.
    intento=0
    until art migrate --force; do
        intento=$((intento + 1))
        if [ "$intento" -ge 10 ]; then
            echo "No se pudieron aplicar las migraciones." >&2
            exit 1
        fi
        echo "La base aún no responde; reintento $intento de 10..."
        sleep 5
    done
    art db:seed --class=RoleSeeder --force
fi

# Cachés con las variables de entorno reales del contenedor.
art config:cache
# Las dos siguientes solo aceleran: si alguna falla, la app arranca igual.
art route:cache || art route:clear
art view:cache || echo "Aviso: no se pudieron precompilar las vistas." >&2

if [ "${ROL:-web}" = "web" ]; then
    exec "$@"
fi

# La cola corre como www-data, igual que la web. setpriv reemplaza este proceso
# (no deja uno intermedio), así "docker stop" le llega directo al trabajador y
# este termina el envío en curso antes de salir.
exec setpriv --reuid=www-data --regid=www-data --init-groups "$@"
