#!/usr/bin/env bash
# Memperbarui Kas-UMMAT di server dari GitHub.
#
# Pakai (di server, lewat SSH):
#   sudo kasummat-perbarui          ambil cadangan, tarik versi terbaru, migrasi, muat ulang
#   sudo kasummat-perbarui --cek    hanya tampilkan commit yang belum terpasang, tanpa mengubah apa pun
#
# Pasang atau perbarui skrip ini:
#   sudo install -m 755 /var/www/kasummat/deploy/kasummat-perbarui.sh /usr/local/bin/kasummat-perbarui
#
# Alurnya di laptop tetap: jalankan suite tes penuh, commit, git push. Baru setelah itu perintah ini.
# .env, vendor, storage, dan bootstrap/cache tidak ada di repo, jadi tidak pernah tersentuh.
set -euo pipefail

APP=/var/www/kasummat
SITUS=https://kas-ummat.my.id
CABANG=main

g() { git -c safe.directory="$APP" -C "$APP" "$@"; }
artisan() { sudo -u www-data php "$APP/artisan" "$@"; }

if [ "$(id -u)" -ne 0 ]; then
    echo "Jalankan dengan sudo: sudo kasummat-perbarui" >&2
    exit 1
fi

g fetch --quiet origin "$CABANG"
sebelum=$(g rev-parse HEAD)
sesudah=$(g rev-parse "origin/$CABANG")

if [ "$sebelum" = "$sesudah" ]; then
    echo "Sudah versi terbaru: $(g log -1 --format='%h %s' HEAD)"
    exit 0
fi

echo "Commit yang akan dipasang:"
g log --format='  %h %ad %s' --date=short "$sebelum..$sesudah"

if [ "${1:-}" = "--cek" ]; then
    echo "Berkas yang berubah: $(g diff --name-only "$sebelum" "$sesudah" | wc -l)"
    exit 0
fi

# Berkas di server tidak boleh diubah langsung: kalau ada, berhenti supaya tidak tertimpa diam-diam.
if [ -n "$(g status --porcelain --untracked-files=no)" ]; then
    echo "Ada berkas yang diubah langsung di server. Perbaruan dihentikan:" >&2
    g status --short --untracked-files=no >&2
    exit 1
fi

echo "1/5 Cadangan basis data"
/usr/local/bin/kasummat-cadangan | tail -1

echo "2/5 Tarik kode"
g merge --ff-only --quiet "origin/$CABANG"

if g diff --name-only "$sebelum" "$sesudah" | grep -qE '^composer\.(json|lock)$'; then
    echo "3/5 Pustaka PHP berubah, composer install"
    sudo -u "$(stat -c %U "$APP/vendor")" composer install --working-dir="$APP" --no-dev --optimize-autoloader --no-interaction --quiet
else
    echo "3/5 Pustaka PHP tidak berubah"
fi

echo "4/5 Migrasi dan cache"
artisan migrate --force --no-interaction | sed '/^[[:space:]]*$/d' | tail -1
artisan tenants:migrate --force | sed '/^[[:space:]]*$/d' | tail -1
for c in config:clear route:cache view:clear view:cache config:cache; do artisan "$c" >/dev/null; done
systemctl reload php8.3-fpm

echo "5/5 Cek situs"
kode=$(curl -s -o /dev/null -w '%{http_code}' "$SITUS/" || true)
if [ "$kode" != "200" ]; then
    echo "PERINGATAN: $SITUS/ menjawab $kode. Untuk kembali ke versi sebelumnya:" >&2
    echo "  sudo git -c safe.directory=$APP -C $APP reset --hard $sebelum && sudo systemctl reload php8.3-fpm" >&2
    exit 1
fi

echo "Selesai: $(g log -1 --format='%h %s' HEAD) (situs $kode)"
