#!/usr/bin/env bash
set -euo pipefail

# Strip any non-interactive early-return guard from ~/.bashrc so PATH/env exports apply in non-interactive shells.
sed -i '/case \$- in/,/esac/d' "$HOME/.bashrc" 2>/dev/null || true

export DEBIAN_FRONTEND=noninteractive

# 1. Ensure PHP 8.4 (with required extensions) and MariaDB are installed.
if ! command -v php8.4 >/dev/null 2>&1 || ! command -v mariadbd >/dev/null 2>&1; then
  if ! command -v php8.4 >/dev/null 2>&1; then
    sudo add-apt-repository -y ppa:ondrej/php
  fi
  sudo apt-get update -qq
  sudo apt-get install -y -qq \
    php8.4-cli php8.4-mysql php8.4-sqlite3 php8.4-mbstring \
    php8.4-xml php8.4-gd php8.4-curl php8.4-zip php8.4-bcmath php8.4-intl \
    mariadb-server mariadb-client
fi

sudo update-alternatives --set php /usr/bin/php8.4

# 2. Ensure MariaDB is running.
sudo mkdir -p /run/mysqld
sudo chown mysql:mysql /run/mysqld
if ! sudo mysqladmin ping --silent 2>/dev/null; then
  sudo service mariadb start || (
    sudo -u mysql mariadbd \
      --datadir=/var/lib/mysql \
      --socket=/run/mysqld/mysqld.sock \
      --pid-file=/run/mysqld/mysqld.pid >/tmp/mariadb.log 2>&1 &
  )
  for _ in $(seq 1 30); do
    sudo mysqladmin ping --silent 2>/dev/null && break
    sleep 0.5
  done
fi

# 3. Create local database and grant local root + current user privileges.
DB_USER="${USER:-$(id -un)}"
sudo mariadb -e "
  CREATE DATABASE IF NOT EXISTS creatsify_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD('');
  CREATE USER IF NOT EXISTS 'root'@'127.0.0.1' IDENTIFIED BY '';
  GRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' WITH GRANT OPTION;
  GRANT ALL PRIVILEGES ON *.* TO 'root'@'localhost' WITH GRANT OPTION;
  CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED VIA unix_socket;
  GRANT ALL PRIVILEGES ON *.* TO '${DB_USER}'@'localhost' WITH GRANT OPTION;
  FLUSH PRIVILEGES;
"

# 4. Seed schema and demo data on first run.
TABLE_COUNT=$(mariadb -h 127.0.0.1 -u root creatsify_db -NBe "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='creatsify_db';")
if [ "$TABLE_COUNT" -eq 0 ]; then
  mariadb -h 127.0.0.1 -u root creatsify_db < database/schema.sql
  mariadb -h 127.0.0.1 -u root creatsify_db < database/seeds.sql
fi

# 5. Create local .env if missing (gitignored).
if [ ! -f .env ]; then
  cp .env.example .env
  sed -i 's|^APP_ENV=.*|APP_ENV=local|; s|^APP_DEBUG=.*|APP_DEBUG=true|; s|^APP_URL=.*|APP_URL=http://127.0.0.1:8090|' .env
fi

# 6. Install Composer report-writer packages and Next.js frontend dependencies.
composer install --working-dir=tools/exports --no-dev --prefer-dist --no-interaction
npm --prefix frontend ci --include=dev
