#!/bin/sh
set -eu

cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
    echo "ERROR: APP_KEY no está definido. Agrégalo en las variables de entorno de Dokploy." >&2
    exit 1
fi

artisan() {
    gosu www-data php artisan "$@"
}

# Cachea config, rutas, vistas y eventos con las variables de este despliegue.
artisan optimize

# La base de datos puede tardar unos segundos en aceptar conexiones.
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    attempt=1
    until artisan migrate --force; do
        if [ "$attempt" -ge 10 ]; then
            echo "ERROR: no se pudieron correr las migraciones tras $attempt intentos." >&2
            exit 1
        fi
        echo "La base de datos aún no responde; reintento $attempt de 10 en 5 s." >&2
        attempt=$((attempt + 1))
        sleep 5
    done
fi

# Programador de Laravel (por ejemplo, tarevo:generar-tareas cada día a las 06:00).
# Si el proceso se cae, se vuelve a iniciar a los 5 s.
if [ "${RUN_SCHEDULER:-true}" = "true" ]; then
    (
        while true; do
            artisan schedule:work || true
            echo "El programador se detuvo; se reinicia en 5 s." >&2
            sleep 5
        done
    ) &
fi

# nginx queda en segundo plano; PHP-FPM es el proceso principal del contenedor.
nginx
exec php-fpm
