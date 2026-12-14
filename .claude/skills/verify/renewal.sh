set -eu
d=$(mktemp -d /tmp/mirza-warning-test.XXXXXX)
r=$(mktemp -d /tmp/mirza-reminder-test.XXXXXX)
trap 'if [ -f "$d/mysql.pid" ]; then mysqladmin --no-defaults --socket="$d/mysql.sock" -uroot shutdown || exit 1; fi; find "$d" "$r" -depth -delete' EXIT
mysqld --no-defaults --initialize-insecure --datadir="$d/data" --log-error="$d/log"
mysqld --no-defaults --datadir="$d/data" --skip-networking --mysqlx=OFF --socket="$d/mysql.sock" --pid-file="$d/mysql.pid" --log-error="$d/log" --daemonize
ln -s "$d/mysql.pid" "$r/mysql.pid"
ln -s "$d/mysql.sock" "$r/mysql.sock"
export WARNING_TEST_SOCKET="$d/mysql.sock" REMINDER_TEST_SOCKET="$r/mysql.sock"
php tests/renewal_warnings_test.php
php tests/renewal_reminders_test.php
php tests/renewal_coupon_scope_test.php
