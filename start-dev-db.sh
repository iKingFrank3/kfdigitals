#!/bin/zsh
# =============================================================================
# start-dev-db.sh — bring up the local kfd MariaDB dev/test database.
#
# The dev/test data (kfd_dev, kfd_growth_test) lives in MariaDB 10.11 inside an
# APFS sparsebundle on the onn. SSD. After every reboot or drive remount the
# image must be attached and mariadbd started manually — this script does both,
# idempotently. Safe to run repeatedly.
#
#   ./start-dev-db.sh
#
# Verify afterwards:  vendor/bin/phpunit tests/unit/GrowthMigrationTest.php
# =============================================================================
set -euo pipefail

SPARSEBUNDLE="/Volumes/onn. Drive/new-kfdigitals/kfd-mysql-test.sparsebundle"
MOUNTPOINT="/Volumes/kfd-mysql-test"
MYCNF="$MOUNTPOINT/mariadb/my.cnf"
MARIADBD="/opt/homebrew/opt/mariadb@10.11/bin/mariadbd"
PORT=3308

# Already serving? Nothing to do.
if lsof -nP -iTCP:$PORT -sTCP:LISTEN >/dev/null 2>&1; then
    echo "MariaDB already listening on 127.0.0.1:$PORT — nothing to do."
    exit 0
fi

# 1. Attach the sparsebundle if the volume is not mounted.
if [ ! -d "$MOUNTPOINT/mariadb/data" ]; then
    echo "Attaching $(basename "$SPARSEBUNDLE") ..."
    hdiutil attach "$SPARSEBUNDLE" >/dev/null
fi

if [ ! -f "$MYCNF" ]; then
    echo "ERROR: $MYCNF not found after attach — is the onn. SSD connected?" >&2
    exit 1
fi

# 2. Start mariadbd in the background if not already running.
if pgrep -f 'mariadbd.*kfd-mysql-test' >/dev/null 2>&1; then
    echo "mariadbd already running — waiting for port $PORT ..."
else
    echo "Starting mariadbd ..."
    "$MARIADBD" --defaults-file="$MYCNF" --user="$USER" >/dev/null 2>&1 &
    disown
fi

# 3. Wait for the port (InnoDB recovery can take a few seconds).
for i in {1..20}; do
    if lsof -nP -iTCP:$PORT -sTCP:LISTEN >/dev/null 2>&1; then
        echo "MariaDB ready on 127.0.0.1:$PORT (kfd_dev, kfd_growth_test)."
        exit 0
    fi
    sleep 1
done

echo "ERROR: mariadbd did not open port $PORT — check $MOUNTPOINT/mariadb/log/error.log" >&2
exit 1
