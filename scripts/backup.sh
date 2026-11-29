#!/usr/bin/env bash
# Creates a timestamped backup of the database and raw/media storage.
# Reads DB credentials from the environment (falls back to docker-compose defaults).
# Usage: ./scripts/backup.sh [output-dir]
#   output-dir  defaults to ./storage/backups

set -euo pipefail

BACKUP_DIR="${1:-storage/backups}"
TIMESTAMP=$(date -u +"%Y%m%dT%H%M%SZ")
DEST="${BACKUP_DIR}/${TIMESTAMP}"

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"
DB_DATABASE="${DB_DATABASE:-lifeos}"
DB_USERNAME="${DB_USERNAME:-lifeos}"
DB_PASSWORD="${DB_PASSWORD:-secret}"

mkdir -p "${DEST}"

echo "==> Backing up database…"
PGPASSWORD="${DB_PASSWORD}" pg_dump \
    --host="${DB_HOST}" \
    --port="${DB_PORT}" \
    --username="${DB_USERNAME}" \
    --format=custom \
    --file="${DEST}/database.pgdump" \
    "${DB_DATABASE}"

echo "==> Backing up raw import files…"
if [ -d "storage/app/raw" ]; then
    tar -czf "${DEST}/raw.tar.gz" -C storage/app raw
else
    echo "    (storage/app/raw does not exist yet — skipping)"
fi

echo "==> Backing up media files…"
if [ -d "storage/app/media" ]; then
    tar -czf "${DEST}/media.tar.gz" -C storage/app media
else
    echo "    (storage/app/media does not exist yet — skipping)"
fi

echo "==> Done. Backup written to: ${DEST}"
