#!/usr/bin/env bash
# Восстановление базы из дампа.
# Использование: bash scripts/restore-db.sh backups/polka_2026-12-13_10-00-00.sql.gz
# Подтверждение: RESTORE_CONFIRM=yes
set -euo pipefail

cd "$(dirname "$0")/.."

FILE="${1:-}"
DB_NAME="${DB_DATABASE:-polka}"
DB_USER="${DB_USERNAME:-polka}"

if [[ -z "$FILE" || ! -f "$FILE" ]]; then
    echo "Укажите файл дампа: bash scripts/restore-db.sh backups/polka_....sql.gz" >&2
    exit 1
fi

if [[ "${RESTORE_CONFIRM:-no}" != "yes" ]]; then
    echo "Восстановление перезапишет базу '$DB_NAME' данными из $FILE."
    echo "Повторите с RESTORE_CONFIRM=yes" >&2
    exit 1
fi

gunzip -c "$FILE" | docker compose exec -T db psql -U "$DB_USER" -d "$DB_NAME" > /dev/null
echo "База '$DB_NAME' восстановлена из $FILE"
