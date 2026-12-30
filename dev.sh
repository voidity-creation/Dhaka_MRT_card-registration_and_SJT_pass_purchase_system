#!/usr/bin/env bash
# Run the project in GitHub Codespaces (or any Ubuntu/Debian machine).
#
#   bash dev.sh           set up what is missing, then start the site
#   bash dev.sh --reset   also reset the database to the sample data
#
# XAMPP does not need this file. See README.md.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"

PORT="${PORT:-8000}"
export DB_HOST=127.0.0.1 DB_PORT=3306 DB_NAME=dhaka_mrt DB_USER=mrt_user DB_PASS=mrt_local_dev
SUDO=""
[ "$(id -u)" -eq 0 ] || SUDO="sudo"

# A PHP that has the MySQL driver (Codespaces may ship one without it).
find_php() {
    local candidate
    for candidate in "$(command -v php || true)" /usr/bin/php; do
        if [ -x "$candidate" ] && "$candidate" -m | grep -qi '^pdo_mysql$' && "$candidate" -m | grep -qi '^mbstring$'; then
            echo "$candidate"
            return 0
        fi
    done
    return 1
}

# 1. Install PHP and MariaDB if they are missing.
packages=()
find_php >/dev/null || packages+=(php-cli php-mysql php-mbstring)
command -v mariadbd >/dev/null || command -v mysqld >/dev/null || [ -x /usr/sbin/mysqld ] || packages+=(mariadb-server)
if [ "${#packages[@]}" -gt 0 ]; then
    echo "Installing: ${packages[*]}"
    $SUDO apt-get update -qq || echo "Some package lists failed to update. Continuing."
    $SUDO env DEBIAN_FRONTEND=noninteractive apt-get install -y -qq "${packages[@]}"
fi
PHP="$(find_php)" || { echo "PHP with the pdo_mysql extension could not be installed." >&2; exit 1; }

# 2. Start the database server and wait until it answers.
if ! $SUDO mysqladmin ping --silent >/dev/null 2>&1; then
    echo "Starting the database server"
    $SUDO service mariadb start >/dev/null 2>&1 || $SUDO service mysql start >/dev/null 2>&1 || true
fi
for _ in $(seq 1 30); do
    $SUDO mysqladmin ping --silent >/dev/null 2>&1 && break
    sleep 1
done
$SUDO mysqladmin ping --silent >/dev/null 2>&1 || { echo "The database server did not start." >&2; exit 1; }

# 3. Create the local database user used by config/db.php.
$SUDO mysql <<SQL
CREATE USER IF NOT EXISTS '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON $DB_NAME.* TO '$DB_USER'@'127.0.0.1';
GRANT ALL PRIVILEGES ON $DB_NAME.* TO '$DB_USER'@'localhost';
SQL

# 4. Import the database the first time, or when asked to reset it.
#    Trip is the last table in the file, so it exists only after a full import.
has_tables="$($SUDO mysql -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$DB_NAME' AND table_name = 'Trip'")"
if [ "${1:-}" = "--reset" ] || [ "$has_tables" = "0" ]; then
    echo "Importing database/dhaka_mrt.sql"
    $SUDO mysql --default-character-set=utf8mb4 < database/dhaka_mrt.sql
fi

# 5. Start the website.
echo
echo "Dhaka MRT is running on port $PORT. Press Ctrl+C to stop."
if [ -n "${CODESPACE_NAME:-}" ]; then
    echo "Open: https://${CODESPACE_NAME}-${PORT}.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
else
    echo "Open: http://localhost:$PORT"
fi
exec "$PHP" -S "0.0.0.0:$PORT" -t .
