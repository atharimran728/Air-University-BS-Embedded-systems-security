#!/bin/bash
# CY104L | GROUP 6 | TASK 10
set -Eeuo pipefail
umask 077
export PATH=/usr/local/bin:/usr/bin:/bin
DB_NAME="green_valley_clinic"
LOGIN_PATH="clinic_backup"
GPG_RECIPIENT="group6.user1"
PROJECT_DIR="$HOME/Project6"
BACKUP_DIR="$PROJECT_DIR/backups"
LOG_DIR="$PROJECT_DIR/logs"
mkdir -p "$BACKUP_DIR" "$LOG_DIR"
LOG_FILE="$LOG_DIR/backup.log"
log() { printf '[%s] %s\n' "$(date '+%F %T')" "$*" | tee -a "$LOG_FILE"; }
WORK_DIR=$(mktemp -d "$BACKUP_DIR/.working.XXXXXX")
trap 'rm -rf -- "$WORK_DIR"' EXIT
trap 'log "ERROR: Backup failed at line $LINENO"' ERR
TIMESTAMP=$(date '+%Y-%m-%d_%H-%M-%S_%N')
FILE="${DB_NAME}_${TIMESTAMP}.sql.gz.gpg"
log 'CY104L | GROUP 6 | TASK 10'
log 'Exporting and compressing database'
mysqldump --login-path="$LOGIN_PATH" --single-transaction \
  --skip-lock-tables --no-tablespaces --skip-triggers \
  --set-gtid-purged=OFF "$DB_NAME" | gzip > "$WORK_DIR/backup.sql.gz"
gzip -t "$WORK_DIR/backup.sql.gz"
log 'Encrypting compressed backup'
gpg --batch --output "$WORK_DIR/$FILE" --encrypt \
  --recipient "$GPG_RECIPIENT" "$WORK_DIR/backup.sql.gz"
log 'Generating and verifying SHA-256 checksum'
(cd "$WORK_DIR"; sha256sum "$FILE" > "$FILE.sha256"; sha256sum -c "$FILE.sha256")
mv -- "$WORK_DIR/$FILE" "$WORK_DIR/$FILE.sha256" "$BACKUP_DIR/"
log 'Backup completed successfully'
log "Backup file: $BACKUP_DIR/$FILE"
