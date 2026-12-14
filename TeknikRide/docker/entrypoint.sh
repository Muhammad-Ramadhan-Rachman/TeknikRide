#!/bin/bash
set -e

# Pastikan hanya satu MPM (prefork) yang aktif, supaya Apache tidak error "More than one MPM loaded"
rm -f /etc/apache2/mods-enabled/mpm_event.load /etc/apache2/mods-enabled/mpm_event.conf
rm -f /etc/apache2/mods-enabled/mpm_worker.load /etc/apache2/mods-enabled/mpm_worker.conf
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || a2enmod mpm_prefork >/dev/null

# 1) Apache harus mendengarkan port yang diberikan Railway ($PORT)
PORT="${PORT:-80}"
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# 2) Simpan dokumen driver di Volume Railway (mount path: /data) agar tidak hilang saat redeploy
APP_PRIVATE=/var/www/html/uploads/private
if [ -d /data ]; then
    mkdir -p /data/uploads/private
    # pertahankan .htaccess pelindung folder private
    if [ -f "$APP_PRIVATE/.htaccess" ] && [ ! -L "$APP_PRIVATE" ]; then
        cp -n "$APP_PRIVATE/.htaccess" /data/uploads/private/.htaccess
    fi
    if [ ! -L "$APP_PRIVATE" ]; then
        rm -rf "$APP_PRIVATE"
        ln -s /data/uploads/private "$APP_PRIVATE"
    fi
    chown -R www-data:www-data /data/uploads
else
    echo "PERINGATAN: Volume /data tidak ditemukan. Dokumen driver akan hilang saat redeploy." >&2
    mkdir -p "$APP_PRIVATE" && chown -R www-data:www-data "$APP_PRIVATE"
fi

exec "$@"
