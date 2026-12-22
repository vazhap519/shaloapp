#!/usr/bin/env bash
set -euo pipefail

# Daily PostgreSQL backup script for GeoTours (shalo database)
# Example cron entry (every day at 03:30):
# 30 3 * * * /var/www/shaloapp/deploy/scripts/backup-postgres.sh >> /var/log/geotours-backup.log 2>&1

BACKUP_DIR="${BACKUP_DIR:-/var/backups/geotours-postgres}"
DB_NAME="${DB_NAME:-shalo}"
DB_USER="${DB_USER:-shalo}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
TIMESTAMP="$(date +"%Y-%m-%d_%H-%M-%S")"
TARGET_FILE="${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql.gz"

mkdir -p "${BACKUP_DIR}"
pg_dump -U "${DB_USER}" -h 127.0.0.1 "${DB_NAME}" | gzip > "${TARGET_FILE}"
find "${BACKUP_DIR}" -type f -name "${DB_NAME}_*.sql.gz" -mtime +"${RETENTION_DAYS}" -delete

echo "[$(date -Iseconds)] Backup saved: ${TARGET_FILE}"
