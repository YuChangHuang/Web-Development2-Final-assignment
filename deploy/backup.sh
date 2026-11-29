#!/usr/bin/env bash
# Daily backup of the Ride Lab database and uploaded photos.
#
#   Run by hand:   /root/ridelab/deploy/backup.sh
#   Run daily:     crontab -e, then add
#                  15 3 * * * /root/ridelab/deploy/backup.sh >> /var/log/ridelab-backup.log 2>&1
#
# Keeps KEEP_DAYS days of backups in BACKUP_DIR on the server. A backup on the same server
# does not survive losing the server, so set BACKUP_RSYNC_TARGET to copy each night's files
# somewhere else, for example a Hetzner Storage Box:
#   BACKUP_RSYNC_TARGET=u123456@u123456.your-storagebox.de:ridelab
# (set up an SSH key for it first, see DEPLOY.md). Settings can go in the site's .env file.
set -euo pipefail

APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
cd "$APP_DIR"
if [ -f .env ]; then
  # Only the backup settings; the rest of .env is for Docker Compose.
  eval "$(grep -E '^(BACKUP_DIR|KEEP_DAYS|BACKUP_RSYNC_TARGET|BACKUP_SSH_PORT)=' .env || true)"
fi
BACKUP_DIR="${BACKUP_DIR:-/root/backups/ridelab}"
KEEP_DAYS="${KEEP_DAYS:-14}"
COMPOSE="docker compose -f docker-compose.prod.yml"
STAMP="$(date +%F-%H%M)"

mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"
umask 077

echo "$(date -Is) backup start"

# --single-transaction: a consistent copy without locking the site.
$COMPOSE exec -T mysql sh -c \
  'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --single-transaction --routines --triggers ride_lab' \
  | gzip > "$BACKUP_DIR/db-$STAMP.sql.gz.part"
# An empty or broken dump must not replace a good one.
if [ "$(gzip -dc "$BACKUP_DIR/db-$STAMP.sql.gz.part" | head -c 100000 | grep -c 'CREATE TABLE')" -lt 1 ]; then
  echo "$(date -Is) ERROR: database dump looks empty" >&2
  rm -f "$BACKUP_DIR/db-$STAMP.sql.gz.part"
  exit 1
fi
mv "$BACKUP_DIR/db-$STAMP.sql.gz.part" "$BACKUP_DIR/db-$STAMP.sql.gz"

$COMPOSE exec -T php tar -czf - -C /app/public uploads > "$BACKUP_DIR/uploads-$STAMP.tar.gz"

# Remove old backups.
find "$BACKUP_DIR" -maxdepth 1 -type f \( -name 'db-*.sql.gz' -o -name 'uploads-*.tar.gz' \) -mtime +"$KEEP_DAYS" -delete

if [ -n "${BACKUP_RSYNC_TARGET:-}" ]; then
  # Storage Boxes take SSH on port 23.
  rsync -a --delete -e "ssh -p ${BACKUP_SSH_PORT:-23} -o BatchMode=yes" "$BACKUP_DIR/" "$BACKUP_RSYNC_TARGET/"
  echo "$(date -Is) copied off-site to $BACKUP_RSYNC_TARGET"
else
  echo "$(date -Is) WARNING: BACKUP_RSYNC_TARGET is not set; backups are only on this server" >&2
fi

echo "$(date -Is) backup done: $(du -sh "$BACKUP_DIR/db-$STAMP.sql.gz" | cut -f1) database"
