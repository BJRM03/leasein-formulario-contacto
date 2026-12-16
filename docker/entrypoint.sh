#!/bin/sh
# Prepara la base de datos y luego arranca el comando de la imagen (Apache).
set -e

if [ "${MIGRAR_AL_INICIAR:-true}" = "true" ]; then
  php /var/www/html/bin/migrar.php
fi

exec "$@"
