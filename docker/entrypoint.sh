#!/bin/sh
set -e
cd /var/www/html

# Writable dirs (volumes may start root-owned)
mkdir -p data custom client/custom

# Sync the baked-in SmartSuite custom module into persistent custom volumes.
# (The custom/ volume masks image files, so copy on each start before rebuild.)
if [ -d /opt/smart-suite ]; then
  echo "[smartrealestate] syncing SmartSuite module..."
  cp -a /opt/smart-suite/custom/. /var/www/html/custom/ 2>/dev/null || true
  cp -a /opt/smart-suite/client-custom/. /var/www/html/client/custom/ 2>/dev/null || true
fi

chown -R www-data:www-data data custom client/custom 2>/dev/null || true
chmod -R 775 data custom client/custom 2>/dev/null || true

wait_for_db() {
  echo "[smartrealestate] waiting for database ${DB_HOST:-db}:${DB_PORT:-3306} ..."
  i=0
  while [ $i -lt 60 ]; do
    if php -r '$h=getenv("DB_HOST")?:"db"; $p=(int)(getenv("DB_PORT")?:3306); $u=getenv("DB_USER")?:"espocrm"; $pw=getenv("DB_PASSWORD")?:""; try{ new PDO("mysql:host=$h;port=$p", $u, $pw); exit(0);}catch(Throwable $e){ exit(1);}' 2>/dev/null; then
      echo "[smartrealestate] database is up"
      return 0
    fi
    i=$((i+1)); sleep 2
  done
  echo "[smartrealestate] WARNING: database not reachable yet, continuing anyway"
}

wait_for_db

# If EspoCRM is already installed: apply white-label config + rebuild
# (rebuild registers the Real Estate extension tables/metadata).
if [ -f data/config.php ]; then
  echo "[smartrealestate] existing install found — applying branding + rebuild"
  php /opt/apply-branding.php || true
  php clear_cache.php || true
  php command.php rebuild || true
else
  echo "[smartrealestate] first boot: open https://${APP_DOMAIN:-smartrealestate.khansirai.cloud} and finish the EspoCRM installer wizard."
  echo "[smartrealestate] DB: host=db port=3306 name=${DB_NAME:-espocrm} user=${DB_USER:-espocrm}"
fi

# Cron: EspoCRM jobs (entityDefs include ScheduledJob; daemon optional)
if ! crontab -l 2>/dev/null | grep -q "cron.php"; then
  (crontab -l 2>/dev/null; echo "* * * * * php /var/www/html/cron.php silent") | crontab -
fi
cron || true

exec "$@"
