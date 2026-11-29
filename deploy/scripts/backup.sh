#!/usr/bin/env bash
# Nightly backup of the database and uploaded files for a cPanel account.
# Cron example (02:30 every night):  30 2 * * * /home/ACCOUNT/realestate_app/deploy/scripts/backup.sh >> /home/ACCOUNT/backups/backup.log 2>&1
set -euo pipefail

APP_DIR="${APP_DIR:-$HOME/realestate_app}"
UPLOADS_DIR="${UPLOADS_DIR:-$HOME/public_html/uploads}"
BACKUP_DIR="${BACKUP_DIR:-$HOME/backups}"
KEEP_DAYS="${KEEP_DAYS:-14}"

# Read DB settings from the app's .env (never hard-code passwords in this script)
env_value() { grep -E "^$1=" "$APP_DIR/.env" | head -n1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
DB_HOST="$(env_value DB_HOST)"; DB_PORT="$(env_value DB_PORT)"; DB_NAME="$(env_value DB_DATABASE)"
DB_USER="$(env_value DB_USERNAME)"; DB_PASS="$(env_value DB_PASSWORD)"

STAMP="$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP_DIR"
umask 077

echo "[$STAMP] dumping database $DB_NAME"
MYSQL_PWD="$DB_PASS" mysqldump --single-transaction --quick --routines -h "${DB_HOST:-127.0.0.1}" -P "${DB_PORT:-3306}" -u "$DB_USER" "$DB_NAME" | gzip > "$BACKUP_DIR/db-$STAMP.sql.gz"

echo "[$STAMP] archiving uploads and private documents"
tar -czf "$BACKUP_DIR/files-$STAMP.tar.gz" -C "$(dirname "$UPLOADS_DIR")" "$(basename "$UPLOADS_DIR")" -C "$APP_DIR/storage/app/private" documents 2>/dev/null || \
tar -czf "$BACKUP_DIR/files-$STAMP.tar.gz" -C "$(dirname "$UPLOADS_DIR")" "$(basename "$UPLOADS_DIR")"

echo "[$STAMP] removing backups older than $KEEP_DAYS days"
find "$BACKUP_DIR" -type f \( -name 'db-*.sql.gz' -o -name 'files-*.tar.gz' \) -mtime +"$KEEP_DAYS" -delete

echo "[$STAMP] done. Copy $BACKUP_DIR off the server (another machine or cloud storage): a backup on the same account is not enough."
