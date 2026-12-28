#!/usr/bin/env bash
# A completed backup is a directory with SHA256SUMS. Never overwrite a prior copy.
set -euo pipefail
cd "$(dirname "$0")/../.."
umask 077
root=${BACKUP_DIR:-/var/backups/shaloweb}
[[ $root == /* ]] || exit 2
mkdir -p "$root"
exec 9>"$root/.backup.lock"
flock -n 9
tmp=$(mktemp -d "$root/.building-XXXXXXXX")
trap 'if [[ -n ${tmp:-} && -d $tmp ]]; then rm -rf -- "$tmp"; fi' EXIT
docker compose exec -T postgres sh -ec 'exec pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc --no-owner --no-acl' >"$tmp/db.dump"
docker compose exec -T back tar -czf - -C /var/www/html/storage/app/public . >"$tmp/uploads.tar.gz"
docker compose exec -T postgres pg_restore -l <"$tmp/db.dump" >/dev/null
tar -tzf "$tmp/uploads.tar.gz" >/dev/null
git rev-parse HEAD >"$tmp/revision"
(cd "$tmp" && sha256sum db.dump uploads.tar.gz revision >SHA256SUMS)
dest="$root/$(date -u +%Y%m%dT%H%M%SZ)-${tmp##*-}"
if [[ ${BACKUP_KIND:-manual} == scheduled ]]; then
    touch "$tmp/.scheduled"
fi
mv -T "$tmp" "$dest"
tmp=
printf '%s\n' "$dest"
