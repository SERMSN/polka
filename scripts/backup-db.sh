#!/usr/bin/env bash
# Дамп базы «Полки» в backups/ с ротацией.
# Использование: bash scripts/backup-db.sh
set -euo pipefail

cd "$(dirname "$0")/.."

BACKUP_DIR="${BACKUP_DIR:-backups}"
KEEP_DAYS="${KEEP_DAYS:-14}"
DB_NAME="${DB_DATABASE:-polka}"
DB_USER="${DB_USERNAME:-polka}"

mkdir -p "$BACKUP_DIR"

STAMP="$(date +%Y-%m-%d_%H-%M-%S)"
FILE="$BACKUP_DIR/${DB_NAME}_${STAMP}.sql.gz"

docker compose exec -T db pg_dump -U "$DB_USER" -d "$DB_NAME" --no-owner --no-privileges | gzip -9 > "$FILE"

if ! gzip -t "$FILE"; then
    echo "Ошибка: дамп повреждён ($FILE)" >&2
    exit 1
fi

find "$BACKUP_DIR" -name "${DB_NAME}_*.sql.gz" -mtime "+${KEEP_DAYS}" -delete

echo "Бэкап готов: $FILE ($(du -h "$FILE" | cut -f1))"
