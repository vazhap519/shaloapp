#!/usr/bin/env bash
# Never connect the restore drill to the application or existing volumes.
set -euo pipefail
cd "${1:?backup directory required}"
sha256sum -c SHA256SUMS
box=$(docker run -d --rm --network none -e POSTGRES_PASSWORD="$(openssl rand -hex 32)" postgres:16-alpine)
cleanup() { docker stop -t 5 "$box" >/dev/null; }
trap cleanup EXIT
for i in {1..60}; do
    if docker exec "$box" pg_isready -h 127.0.0.1 -U postgres >/dev/null 2>&1; then break; fi
    sleep 1
done
docker exec -i "$box" pg_restore --exit-on-error --no-owner --no-privileges -U postgres -d postgres <db.dump
docker exec "$box" psql -U postgres -v ON_ERROR_STOP=1 -Atc 'select count(*) as users from users; select count(*) as inquiries from inquiries; select count(*) as tours from tours;'
docker exec "$box" mkdir /restore
docker exec -i "$box" tar -xzf - -C /restore <uploads.tar.gz
docker exec "$box" sh -ec 'cd /restore; find . -type f | wc -l'
if [[ -n ${QA_MARKER:-} ]]; then
    [[ $(docker exec "$box" cat /restore/qa-proof.txt) == "$QA_MARKER" ]]
    [[ $(docker exec "$box" psql -U postgres -Atc 'select count(*) from users') == 1 ]]
fi
echo "RESTORE_OK"
