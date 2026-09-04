#!/usr/bin/env bash
#
# Despliega actualizaciones de código a producción (Hostinger).
# NO toca .env, la base de datos existente, ni corre key:generate/seeders —
# eso es configuración de una sola vez, ya hecha manualmente.
#
# Uso: ./deploy.sh

set -euo pipefail

SSH_PORT=65002
SSH_HOST="u677188557@88.223.84.100"
SSH_KEY="$HOME/.ssh/id_ed25519"
REMOTE_APP_DIR="/home/u677188557/esbozo-app"
# Migrado de "control" a "esbozoapp" (mismo dominio prototipotemporal.com,
# solo cambia el subdominio) — control.prototipotemporal.com ahora solo
# redirige aquí, ver el index.php de su document root.
REMOTE_WEB_DIR="/home/u677188557/domains/prototipotemporal.com/public_html/esbozoapp"

ssh_cmd() {
  ssh -p "$SSH_PORT" -i "$SSH_KEY" "$SSH_HOST" "$1"
}

echo "==> Compilando assets de producción..."
npm install
npm run build
test -f public/build/manifest.json || { echo "ERROR: no se generó public/build/manifest.json"; exit 1; }

echo "==> Subiendo código a $REMOTE_APP_DIR..."
rsync -avz --delete \
  --exclude 'node_modules' \
  --exclude '.env' \
  --exclude '.git' \
  --exclude '.claude' \
  --exclude 'vendor' \
  --exclude 'bootstrap/cache/*.php' \
  --exclude 'storage/logs/*.log' \
  --exclude 'storage/app/public/*' \
  --exclude 'storage/app/private/*' \
  --exclude 'storage/framework/cache/data/*' \
  --exclude 'storage/framework/sessions/*' \
  --exclude 'storage/framework/views/*' \
  -e "ssh -p $SSH_PORT -i $SSH_KEY" \
  ./ "$SSH_HOST:$REMOTE_APP_DIR/"

echo "==> Modo mantenimiento..."
ssh_cmd "cd $REMOTE_APP_DIR && php artisan down --render='errors::503' || true"

echo "==> Instalando dependencias PHP..."
# --no-scripts: proc_open/exec están deshabilitados en este hosting, así que
# el post-install script (package:discover) se corre manualmente después.
ssh_cmd "cd $REMOTE_APP_DIR && composer install --no-dev --optimize-autoloader --no-scripts --no-interaction"
ssh_cmd "cd $REMOTE_APP_DIR && php artisan package:discover --ansi"

echo "==> Migraciones..."
ssh_cmd "cd $REMOTE_APP_DIR && php artisan migrate --force"

echo "==> Recacheando config/rutas/vistas..."
ssh_cmd "cd $REMOTE_APP_DIR && php artisan config:clear && php artisan route:clear && php artisan view:clear"
ssh_cmd "cd $REMOTE_APP_DIR && php artisan config:cache && php artisan route:cache && php artisan view:cache"

echo "==> Sincronizando build/ y assets estáticos al document root público..."
# index.php y .htaccess del document root están ya adaptados a esta ruta
# (rutas absolutas a $REMOTE_APP_DIR) — no se tocan aquí.
rsync -avz --delete \
  -e "ssh -p $SSH_PORT -i $SSH_KEY" \
  public/build/ "$SSH_HOST:$REMOTE_WEB_DIR/build/"
rsync -avz \
  -e "ssh -p $SSH_PORT -i $SSH_KEY" \
  public/images "$SSH_HOST:$REMOTE_WEB_DIR/" 2>/dev/null || true
rsync -avz \
  -e "ssh -p $SSH_PORT -i $SSH_KEY" \
  public/favicon.ico public/robots.txt "$SSH_HOST:$REMOTE_WEB_DIR/" 2>/dev/null || true

echo "==> Permisos de storage/ y bootstrap/cache..."
ssh_cmd "cd $REMOTE_APP_DIR && chmod -R 775 storage bootstrap/cache"

echo "==> Saliendo de modo mantenimiento..."
ssh_cmd "cd $REMOTE_APP_DIR && php artisan up"

echo "==> Despliegue completo. Verificando..."
curl -sS -o /dev/null -w "HTTP %{http_code} en https://esbozoapp.prototipotemporal.com/up\n" https://esbozoapp.prototipotemporal.com/up
