#!/usr/bin/env bash
# ==============================================================================
# JADSTAR - Backup Database MySQL Terenkripsi (age) ke Google Drive via rclone
# Selaras dengan docs/adr/0006-offsite-encrypted-backup-strategy.md
#
# Prasyarat di VPS (Ubuntu 24.04 LTS):
#   1. Install: sudo apt install -y age rclone mysql-client gzip
#   2. Konfigurasi rclone remote (akun Google khusus backup): rclone config
#   3. Buat ~/.my.cnf (chmod 600) berisi kredensial MySQL read/dump saja
#   4. Simpan HANYA public key age di VPS (mis. /etc/jadstar/backup.age.pub)
#      Private key WAJIB disimpan di luar VPS (password manager tim).
#   5. Contoh cron harian (02:00 WITA):
#      0 2 * * * /path/to/jadstar/scripts/backup_db.sh >> /var/log/jadstar-backup.log 2>&1
# ==============================================================================

set -euo pipefail
umask 077

# --- Konfigurasi melalui environment variable (tanpa rahasia hardcoded) ---
DB_NAME="${DB_NAME:-jadstar}"
MYSQL_DEFAULTS_FILE="${MYSQL_DEFAULTS_FILE:-$HOME/.my.cnf}"
AGE_RECIPIENT_FILE="${AGE_RECIPIENT_FILE:-/etc/jadstar/backup.age.pub}"
RCLONE_REMOTE="${RCLONE_REMOTE:-gdrive-jadstar:jadstar-backups}"
STAGING_DIR="${STAGING_DIR:-/var/backups/jadstar}"
RETENTION_DAYS="${RETENTION_DAYS:-30}"
BACKUP_PREFIX="${BACKUP_PREFIX:-jadstar}"
LOG_PREFIX="[jadstar-backup]"

# Pastikan dependensi tersedia
for cmd in mysqldump gzip age rclone date mktemp; do
    if ! command -v "$cmd" >/dev/null 2>&1; then
        echo "${LOG_PREFIX} ERROR: perintah '$cmd' tidak ditemukan." >&2
        exit 1
    fi
done

if [[ ! -f "$MYSQL_DEFAULTS_FILE" ]]; then
    echo "${LOG_PREFIX} ERROR: file kredensial MySQL tidak ditemukan: $MYSQL_DEFAULTS_FILE" >&2
    exit 1
fi

if [[ ! -f "$AGE_RECIPIENT_FILE" ]]; then
    echo "${LOG_PREFIX} ERROR: file public key age tidak ditemukan: $AGE_RECIPIENT_FILE" >&2
    exit 1
fi

mkdir -p "$STAGING_DIR"
chmod 700 "$STAGING_DIR"

TIMESTAMP="$(date -u '+%Y%m%dT%H%M%SZ')"
ARCHIVE_NAME="${BACKUP_PREFIX}_${DB_NAME}_${TIMESTAMP}.sql.gz.age"
TARGET_FILE="${STAGING_DIR}/${ARCHIVE_NAME}"

# Bersihkan file staging sementara jika proses gagal di tengah jalan
cleanup() {
    if [[ -f "$TARGET_FILE" ]]; then
        rm -f "$TARGET_FILE"
    fi
}
trap cleanup EXIT

echo "${LOG_PREFIX} $(date -u '+%Y-%m-%dT%H:%M:%SZ') Memulai backup database '${DB_NAME}'..."

# 1. Dump konsisten tanpa mengunci tabel InnoDB -> kompres gzip -> enkripsi asimetris age
mysqldump \
    --defaults-extra-file="$MYSQL_DEFAULTS_FILE" \
    --single-transaction \
    --quick \
    --routines \
    --triggers \
    --hex-blob \
    --default-character-set=utf8mb4 \
    "$DB_NAME" \
    | gzip -9 \
    | age -R "$AGE_RECIPIENT_FILE" -o "$TARGET_FILE"

if [[ ! -s "$TARGET_FILE" ]]; then
    echo "${LOG_PREFIX} ERROR: arsip backup kosong atau gagal dibuat." >&2
    exit 1
fi

# 2. Unggah file terenkripsi ke Google Drive via rclone
echo "${LOG_PREFIX} Mengunggah '${ARCHIVE_NAME}' ke '${RCLONE_REMOTE}'..."
rclone copy "$TARGET_FILE" "$RCLONE_REMOTE" --no-traverse

# 3. Verifikasi file ada di remote sebelum menghapus staging lokal
REMOTE_SIZE="$(rclone size "${RCLONE_REMOTE}/${ARCHIVE_NAME}" --json 2>/dev/null | grep -o '"bytes":[0-9]*' | cut -d: -f2 || true)"
LOCAL_SIZE="$(stat -c '%s' "$TARGET_FILE")"

if [[ -z "$REMOTE_SIZE" || "$REMOTE_SIZE" != "$LOCAL_SIZE" ]]; then
    echo "${LOG_PREFIX} ERROR: verifikasi ukuran remote gagal (lokal=${LOCAL_SIZE}, remote=${REMOTE_SIZE:-kosong})." >&2
    exit 1
fi

# 4. Bersihkan arsip lama di remote sesuai masa retensi (opsional bila RETENTION_DAYS > 0)
if [[ "$RETENTION_DAYS" -gt 0 ]]; then
    echo "${LOG_PREFIX} Menghapus backup remote lebih tua dari ${RETENTION_DAYS} hari..."
    rclone delete "$RCLONE_REMOTE" --min-age "${RETENTION_DAYS}d" --include "${BACKUP_PREFIX}_${DB_NAME}_*.sql.gz.age"
fi

# Staging lokal otomatis dihapus oleh trap cleanup
echo "${LOG_PREFIX} $(date -u '+%Y-%m-%dT%H:%M:%SZ') SUKSES: '${ARCHIVE_NAME}' (${LOCAL_SIZE} bytes) terunggah & terverifikasi."
