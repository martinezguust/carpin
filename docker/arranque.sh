#!/bin/sh
# =====================================================
# Carpintería Carpin – docker/arranque.sh
# Arranque del contenedor en Railway:
#   1. usa el puerto de PORT (80 si no viene);
#   2. prepara public/uploads, que puede ser un volumen
#      vacío: crea sus carpetas y copia sus .htaccess sin
#      tocar los archivos que ya estén guardados;
#   3. deja las subidas a nombre de Apache (www-data);
#   4. deja cargado un solo MPM, mpm_prefork (el que necesita
#      mod_php), para evitar "AH00534: More than one MPM loaded";
#   5. inicia Apache en primer plano.
# =====================================================

set -e

# ===== 1. Puerto =====
export PORT="${PORT:-80}"

# ===== 2 y 3. Carpeta de subidas (volumen) =====
SUBIDAS=/var/www/html/public/uploads

mkdir -p "$SUBIDAS"
cp -a -n /opt/carpin-uploads-base/. "$SUBIDAS"/
chown -R www-data:www-data "$SUBIDAS"

# ===== 4. Un solo MPM: mpm_prefork =====
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod mpm_prefork >/dev/null 2>&1 || true

# ===== 5. Apache =====
exec apache2-foreground
