#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
date -u
uptime
free -m
df -h / /var/lib/docker 2>/dev/null || df -h /
mapfile -t running < <(docker compose ps -q)
((${#running[@]})) || exit 1
docker stats --no-stream --format '{{.Name}} CPU={{.CPUPerc}} RAM={{.MemUsage}}' "${running[@]}"
docker compose exec -T redis redis-cli info | grep -E '^(used_memory:|maxmemory:|evicted_keys:|rejected_connections:|used_memory_peak:)'
docker compose exec -T postgres sh -ec 'exec psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -v ON_ERROR_STOP=1' <<'SQL'
select count(*) as pending, coalesce(max(extract(epoch from now())-created_at),0)::int as oldest_seconds from jobs;
select count(*) as failed_last_day from failed_jobs where failed_at > now()-interval '24 hours';
select count(*) as active_over_one_second from pg_stat_activity
where datname=current_database() and state='active' and now()-query_start > interval '1 second';
select deadlocks,temp_bytes,pg_database_size(current_database()) as db_bytes
from pg_stat_database where datname=current_database();
SQL
if [[ -n $(docker compose ps --status exited -q) ]]; then
    echo 'One or more services exited' >&2
    exit 1
fi
