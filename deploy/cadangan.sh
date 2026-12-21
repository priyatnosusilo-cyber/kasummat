#!/usr/bin/env bash
# Cadangan harian KasUmmat: semua database, dan berkas Daftar aset saja (foto serta dokumennya).
# Foto lain (bukti kas, santri, infaq barang) sengaja tidak ikut. Dijalankan root lewat cron.
# Rotasi: 7 cadangan harian terakhir dan 4 cadangan mingguan terakhir (salinan hari Ahad).
set -euo pipefail

APP=/var/www/kasummat
TUJUAN=/home/ubuntu/cadangan-harian
HARIAN="$TUJUAN/harian"
MINGGUAN="$TUJUAN/mingguan"
SIMPAN_HARIAN=7
SIMPAN_MINGGUAN=4
D="$HARIAN/$(date +%Y%m%d-%H%M)"

umask 077
mkdir -p "$HARIAN" "$MINGGUAN" "$D"

# Cadangan dari versi skrip lama (langsung di bawah $TUJUAN) dipindah ke folder harian.
find "$TUJUAN" -mindepth 1 -maxdepth 1 -type d -name '20[0-9][0-9][0-9][0-9][0-9][0-9]-*' -exec mv {} "$HARIAN"/ \;

for db in $(mysql -N -B -e "show databases like 'kasummat%'"); do
    case "$db" in kasummat_test*|kasummat_pulih*) continue ;; esac
    mysqldump --single-transaction "$db" | gzip > "$D/$db.sql.gz"
    gzip -t "$D/$db.sql.gz"
done

cd "$APP"
shopt -s nullglob
aset=(storage/tenant*/app/aset)
if [ "${#aset[@]}" -gt 0 ]; then
    tar -czf "$D/berkas-aset.tar.gz" "${aset[@]}"
    tar -tzf "$D/berkas-aset.tar.gz" > /dev/null
fi

# Hari Ahad: simpan satu salinan untuk rotasi mingguan.
if [ "$(date +%u)" = "7" ]; then
    cp -a "$D" "$MINGGUAN/$(basename "$D")"
fi

# Sisakan yang terbaru saja (nama folder = tanggal, jadi urutan nama = urutan waktu).
potong() { ls -1d "$1"/20* 2>/dev/null | sort | head -n -"$2" | xargs -r rm -rf; }
potong "$HARIAN" "$SIMPAN_HARIAN"
potong "$MINGGUAN" "$SIMPAN_MINGGUAN"

chown -R ubuntu:ubuntu "$TUJUAN"
echo "$(date '+%F %T') selesai $D $(du -sh "$D" | cut -f1) | harian: $(ls -1d "$HARIAN"/20* | wc -l) mingguan: $(ls -1d "$MINGGUAN"/20* 2>/dev/null | wc -l)"
