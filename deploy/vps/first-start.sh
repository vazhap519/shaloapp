#!/usr/bin/env bash
# First install only. Use a fresh checkout, fresh named volumes and one DNS hostname.
set -euo pipefail
cd "$(dirname "$0")/../.."
host=${1:-}
[[ $host =~ ^[a-z0-9]([a-z0-9.-]*[a-z0-9])?\.[a-z]{2,63}$ ]] || { echo "Usage: bash deploy/vps/first-start.sh example.com"; exit 1; }
for cmd in docker openssl; do command -v "$cmd" >/dev/null; done
docker compose version
if [[ -n ${COMPOSE_FILE:-} || -n ${COMPOSE_PROJECT_NAME:-} || -n ${DB_PASSWORD:-} || -n ${REVALIDATE_SECRET:-} ]]; then
    echo "Use a clean shell without existing Compose or database overrides."
    exit 1
fi
docker info >/dev/null
if [[ -e .env || -e back/.env || -e deploy/vps/static ]]; then
    echo "Existing configuration found. Refusing to replace it."
    exit 1
fi
if [[ -n "$(docker volume ls -q --filter name=shaloweb_)" || -n "$(docker ps -aq --filter label=com.docker.compose.project=shaloweb)" ]]; then
    echo "Existing Docker project found. No existing database will be modified."
    exit 1
fi
umask 077
set -C
files=docker-compose.prod.yml:deploy/vps/compose.yml
if [[ "$host" == qa.invalid && ${GITHUB_ACTIONS:-} == true ]]; then
    files="$files:deploy/vps/ci.yml"
fi
password=$(openssl rand -hex 32)
secret=$(openssl rand -hex 32)
cat > .env <<EOF
COMPOSE_PROJECT_NAME=shaloweb
COMPOSE_FILE=$files
SITE_HOST=$host
NEXT_PUBLIC_SITE_URL=https://$host
NEXT_PUBLIC_API_URL=https://$host/api/v1
DB_DATABASE=shalo
DB_USERNAME=shalo
DB_PASSWORD=$password
REVALIDATE_SECRET=$secret
EOF
cat > back/.env <<EOF
APP_NAME=GeoTours
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=https://$host
APP_LOCALE=ru
APP_FALLBACK_LOCALE=en
FRONTEND_URL=http://front:3000
CORS_ALLOWED_ORIGINS=https://$host
REVALIDATE_SECRET=$secret
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_DATABASE=shalo
DB_USERNAME=shalo
DB_PASSWORD=$password
QUEUE_CONNECTION=database
CACHE_STORE=redis
REDIS_HOST=redis
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
FILESYSTEM_DISK=public
LOG_CHANNEL=stderr
LOG_LEVEL=warning
MAIL_MAILER=array
TELEGRAM_BOT_ENABLED=false
EOF
set +C
unset password secret
umask 022
mkdir -p deploy/vps/static
docker compose config --quiet
[[ "$(docker compose config --services)" == *edge* ]]
export COMPOSE_PARALLEL_LIMIT=1
docker compose build back front worker
docker compose up -d --wait postgres redis
docker compose run --rm --no-deps back php artisan migrate --force
docker compose run --rm --no-deps back php artisan db:seed --class=SettingSeeder --force
docker compose up -d --no-build --wait back front worker
docker compose exec -T back sh -ec 'chown www-data:www-data storage/app/public'
for folder in css fonts js; do
    if docker compose exec -T back test -d "/var/www/html/public/$folder"; then
        docker compose cp "back:/var/www/html/public/$folder" deploy/vps/static/
    fi
done
docker compose exec -T back php artisan list --raw | grep '^make:filament-user '
echo 'Set your own administrator name, email and password.'
if [[ "$files" == *:deploy/vps/ci.yml ]]; then
    docker compose exec -T back php artisan make:filament-user --name=QA --email=qa@example.test --password="${QA_ADMIN_PASSWORD:-$(openssl rand -hex 24)}" --no-interaction
else
    docker compose exec back php artisan make:filament-user
fi
docker compose up -d --no-build --wait edge nginx
docker compose exec -T nginx nginx -t
docker compose ps
echo "Verify https://$host/admin and replace sample contact details. Mail delivery is disabled."
