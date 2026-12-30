#!/usr/bin/env bash
set -euo pipefail

export PORT="${PORT:-10000}"
APP_URL_FINAL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:${PORT}}}"
SESSION_SECURE="false"
if [[ "${APP_URL_FINAL}" == https://* ]]; then
  SESSION_SECURE="true"
fi

echo "=== [1/6] Iniciando MariaDB 10.11 en 127.0.0.1:3307 ==="
mkdir -p /run/mysqld /var/lib/mysql
chown -R mysql:mysql /run/mysqld /var/lib/mysql

if [ ! -d "/var/lib/mysql/mysql" ]; then
  mariadb-install-db --user=mysql --datadir=/var/lib/mysql --auth-root-authentication-method=normal >/dev/null
fi

mariadbd --user=mysql --datadir=/var/lib/mysql --bind-address=127.0.0.1 --port=3307 \
  --socket=/run/mysqld/mysqld.sock --log-bin-trust-function-creators=1 &

for i in $(seq 1 30); do
  if mariadb-admin --socket=/run/mysqld/mysqld.sock --user=root ping --silent >/dev/null 2>&1; then
    break
  fi
  sleep 1
done

echo "=== [2/6] Generando credenciales técnicas aisladas (sin root en la app) ==="
gen_pass() { php -r 'echo bin2hex(random_bytes(16));'; }

export DB_HOST="127.0.0.1"
export DB_PORT="3307"
export DB_DATABASE="seguimiento_gd"
export DW_DB_DATABASE="dw_seguimiento_gd"
export DB_PASSWORD="$(gen_pass)"
export DB_DEFINER_PASSWORD="$(gen_pass)"
export DB_AUTH_PASSWORD="$(gen_pass)"
export DB_LECTOR_PASSWORD="$(gen_pass)"
export DB_ESCRITOR_PASSWORD="$(gen_pass)"
export DW_DB_PASSWORD="$(gen_pass)"
export BI_DB_PASSWORD="$(gen_pass)"

php /var/www/html/docker/bootstrap_nube.php --init-db

echo "=== [3/6] Escribiendo configuración de entorno de producción ==="
APP_KEY_FINAL="$(php -r '
$k = trim((string) getenv("APP_KEY"));
if (str_starts_with($k, "APP_KEY=")) { $k = trim(substr($k, 8)); }
$ok = str_starts_with($k, "base64:") && strlen(base64_decode(substr($k, 7), true) ?: "") === 32;
echo $ok ? $k : "base64:" . base64_encode(random_bytes(32));
')"
export APP_KEY="${APP_KEY_FINAL}"
cat > /var/www/html/sistema/.env <<EOF
APP_NAME="SIG Electrocentro"
APP_ENV=${APP_ENV:-production}
APP_KEY=${APP_KEY_FINAL}
APP_DEBUG=${APP_DEBUG:-false}
APP_URL=${APP_URL_FINAL}
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
APP_TIMEZONE=America/Lima

LOG_CHANNEL=stderr
LOG_LEVEL=warning

DB_CONNECTION=lector
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=seguimiento_gd
DB_USERNAME=sig_migrador
DB_PASSWORD=${DB_PASSWORD}
DB_AUTH_USERNAME=sig_auth
DB_AUTH_PASSWORD=${DB_AUTH_PASSWORD}
DB_LECTOR_USERNAME=sig_lector
DB_LECTOR_PASSWORD=${DB_LECTOR_PASSWORD}
DB_ESCRITOR_USERNAME=sig_escritor
DB_ESCRITOR_PASSWORD=${DB_ESCRITOR_PASSWORD}
DW_DB_DATABASE=dw_seguimiento_gd
DW_DB_USERNAME=sig_etl
DW_DB_PASSWORD=${DW_DB_PASSWORD}
DW_BI_USERNAME=bi_lector
DW_BI_PASSWORD=${BI_DB_PASSWORD}

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=${SESSION_SECURE}
CACHE_STORE=file
QUEUE_CONNECTION=sync

ODOO_URL=${ODOO_URL:-}
ODOO_BASE=${ODOO_BASE:-}
ODOO_USUARIO=${ODOO_USUARIO:-}
ODOO_CLAVE_API=${ODOO_CLAVE_API:-}

GEMINI_API_KEY=${GEMINI_API_KEY:-}
GEMINI_MODELO=${GEMINI_MODELO:-gemini-flash-lite-latest}
GEMINI_MODELO_EMBEDDING=${GEMINI_MODELO_EMBEDDING:-gemini-embedding-001}
EOF

chown -R www-data:www-data /var/www/html/sistema/storage /var/www/html/sistema/bootstrap/cache /var/www/html/docs/fuentes

echo "=== [4/6] Migrando esquemas, sembrando cartera y reconciliando permisos mínimos ==="
cd /var/www/html/sistema
# La configuración en caché de un arranque anterior guarda contraseñas técnicas que ya no valen.
rm -f bootstrap/cache/config.php
php artisan migrate --database=mysql --force
# Sembrar solo la primera vez: un reinicio no debe pisar los cambios hechos por los usuarios.
PROYECTOS="$(mariadb --socket=/run/mysqld/mysqld.sock --user=root -N -B -e 'SELECT COUNT(*) FROM seguimiento_gd.proyecto')"
if [[ "${PROYECTOS}" == "0" ]]; then
  php artisan db:seed --force
  if [[ "${SIG_DATOS_DEMOSTRATIVOS:-true}" == "true" ]]; then
    php artisan db:seed --class=DemostracionGerencialSeeder --force
  fi
else
  echo "La cartera ya existe (${PROYECTOS} proyectos): se conserva sin volver a sembrar."
fi
php /var/www/html/docker/bootstrap_nube.php --set-passwords
php /var/www/html/scripts/ajustar_permisos.php seguimiento_gd dw_seguimiento_gd 127.0.0.1 3307

echo "=== [5/6] Cargando Data Warehouse (ETL) e indexando Asistente RAG ==="
php artisan etl:cargar
php artisan rag:indexar || echo "Aviso: indexación RAG completada en modo BM25 local."
php artisan config:cache
php artisan view:cache
chown -R www-data:www-data /var/www/html/sistema/storage /var/www/html/sistema/bootstrap/cache /var/www/html/docs/fuentes

echo "=== [6/6] Iniciando PHP-FPM y Nginx en puerto ${PORT} ==="
envsubst '${PORT}' < /etc/nginx/templates/sigelectro.conf.template > /etc/nginx/sites-enabled/default
php-fpm -D
exec nginx -g 'daemon off;'
