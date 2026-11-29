#!/usr/bin/env bash
# Restores a backup created by backup.sh into an empty environment.
# Usage: ./scripts/restore.sh <backup-dir>
#   backup-dir  the timestamped directory, e.g. storage/backups/20260101T120000Z

set -euo pipefail

BACKUP_DIR="${1:-}"

if [ -z "${BACKUP_DIR}" ]; then
    echo "Usage: $0 <backup-dir>" >&2
    exit 1
fi

if [ ! -d "${BACKUP_DIR}" ]; then
    echo "Error: backup directory '${BACKUP_DIR}' not found." >&2
    exit 1
fi

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"
DB_DATABASE="${DB_DATABASE:-lifeos}"
DB_USERNAME="${DB_USERNAME:-lifeos}"
DB_PASSWORD="${DB_PASSWORD:-secret}"

echo "==> Restoring database…"
PGPASSWORD="${DB_PASSWORD}" pg_restore \
    --host="${DB_HOST}" \
    --port="${DB_PORT}" \
    --username="${DB_USERNAME}" \
    --dbname="${DB_DATABASE}" \
    --clean \
    --if-exists \
    "${BACKUP_DIR}/database.pgdump"

echo "==> Restoring raw import files…"
if [ -f "${BACKUP_DIR}/raw.tar.gz" ]; then
    mkdir -p storage/app
    tar -xzf "${BACKUP_DIR}/raw.tar.gz" -C storage/app
else
    echo "    (no raw.tar.gz in backup — skipping)"
fi

echo "==> Restoring media files…"
if [ -f "${BACKUP_DIR}/media.tar.gz" ]; then
    mkdir -p storage/app
    tar -xzf "${BACKUP_DIR}/media.tar.gz" -C storage/app
else
    echo "    (no media.tar.gz in backup — skipping)"
fi

echo "==> Done. Restored from: ${BACKUP_DIR}"
