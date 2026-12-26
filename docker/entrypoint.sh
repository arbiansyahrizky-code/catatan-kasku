#!/bin/sh
set -e

PORT_TO_USE="${PORT:-80}"

if [ "$PORT_TO_USE" != "80" ]; then
    sed -i "s/Listen 80/Listen ${PORT_TO_USE}/g" /etc/apache2/ports.conf
    sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT_TO_USE}>/g" /etc/apache2/sites-available/000-default.conf
fi

# Pastikan Apache hanya menggunakan satu MPM prefork
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* 2>/dev/null || true

exec apache2-foreground

