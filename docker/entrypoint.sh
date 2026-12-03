#!/bin/sh
set -eu

PORT="${PORT:-80}"

# Configure Apache to listen on Vercel's assigned port (defaults to 80).
echo "Listen ${PORT}" > /etc/apache2/ports.conf
sed "s/__PORT__/${PORT}/g" /etc/apache2/sites-available/iomad.conf.template > /etc/apache2/sites-available/000-default.conf

# Ensure ephemeral moodledata directory exists and is writable by Apache.
DATAROOT="${MOODLE_DATAROOT:-/tmp/moodledata}"
mkdir -p "${DATAROOT}"
chown -R www-data:www-data "${DATAROOT}"
chmod 0777 "${DATAROOT}"

exec apache2-foreground
