#!/usr/bin/env bash
# ==============================================================================
# JADSTAR - Restore Database MySQL dari Arsip Backup Terenkripsi (age)
#
# Penggunaan:
#   ./scripts/restore_db.sh <path-file.sql.gz.age> <path-private-key-age> <target-db-name>
#
# Contoh (uji restore ke database kosong):
#   ./scripts/restore_db.sh jadstar_jadstar_20261228T020000Z.sql.gz.age ~/keys/jadstar.age.key jadstar_restore_test
# ==============================================================================

set -euo pipefail

if [[ $# -ne 3 ]]; then
    echo "Penggunaan: $0 <file-backup.sql.gz.age> <file-private-key.age> <nama-db-target>" >&2
    exit 1
fi

BACKUP_FILE="$1"
AGE_IDENTITY_FILE="$2"
TARGET_DB="$3"
MYSQL_DEFAULTS_FILE="${MYSQL_DEFAULTS_FILE:-$HOME/.my.cnf}"

for cmd in age gunzip mysql; do
    if ! command -v "$cmd" >/dev/null 2>&1; then
        echo "ERROR: perintah '$cmd' tidak ditemukan." >&2
        exit 1
    fi
done

if [[ ! -f "$BACKUP_FILE" ]]; then
    echo "ERROR: file backup tidak ditemukan: $BACKUP_FILE" >&2
    exit 1
fi

if [[ ! -f "$AGE_IDENTITY_FILE" ]]; then
    echo "ERROR: file private key age tidak ditemukan: $AGE_IDENTITY_FILE" >&2
    exit 1
fi

if [[ ! -f "$MYSQL_DEFAULTS_FILE" ]]; then
    echo "ERROR: file kredensial MySQL tidak ditemukan: $MYSQL_DEFAULTS_FILE" >&2
    exit 1
fi

echo "PERINGATAN: Operasi ini akan mengimpor data ke database '${TARGET_DB}'."
read -r -p "Ketik nama database target ('${TARGET_DB}') untuk melanjutkan: " CONFIRM
if [[ "$CONFIRM" != "$TARGET_DB" ]]; then
    echo "Dibatalkan."
    exit 1
fi

echo "Memulai dekripsi & restore ke '${TARGET_DB}'..."
age -d -i "$AGE_IDENTITY_FILE" "$BACKUP_FILE" \
    | gunzip -c \
    | mysql --defaults-extra-file="$MYSQL_DEFAULTS_FILE" "$TARGET_DB"

echo "SUKSES: database '${TARGET_DB}' berhasil dipulihkan dari '${BACKUP_FILE}'."
