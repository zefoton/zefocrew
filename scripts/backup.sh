#!/usr/bin/env bash
set -euo pipefail

# ZefoCrew Daily Backup Script (pg_dump + GOWA storage, 14-day retention)
BACKUP_DIR="${BACKUP_DIR:-/home/ubuntu/zefocrew/storage/app/backups}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-14}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"

mkdir -p "$BACKUP_DIR"

echo "[$(date -Iseconds)] Starting PostgreSQL backup..."
docker compose -f /home/ubuntu/zefocrew/docker-compose.yml exec -T postgres \
  pg_dump -U "${DB_USERNAME:-zefocrew}" -d "${DB_DATABASE:-zefocrew}" --clean --if-exists \
  | gzip -9 > "${BACKUP_DIR}/zefocrew_pg_${TIMESTAMP}.sql.gz"

echo "[$(date -Iseconds)] Pruning backups older than ${RETENTION_DAYS} days..."
find "$BACKUP_DIR" -type f -name "zefocrew_pg_*.sql.gz" -mtime +"$RETENTION_DAYS" -delete

echo "[$(date -Iseconds)] Backup completed: ${BACKUP_DIR}/zefocrew_pg_${TIMESTAMP}.sql.gz"
