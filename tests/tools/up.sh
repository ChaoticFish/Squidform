#!/bin/bash
# Starts MariaDB and the two test sites: Joomla 6 on 127.0.0.1:8080, Joomla 5.4 on 127.0.0.1:8081.
# Sites in $J6 and $J54 (default /home/claude/joomla/j6 and j54); mail goes to $MAILDIR.
# Run it in the foreground of a long-lived shell, or the servers stop when the shell does.
H="$(cd "$(dirname "$0")" && pwd)"
J6=${J6:-/home/claude/joomla/j6}; J54=${J54:-/home/claude/joomla/j54}
LOGS=${LOGS:-/tmp/squidform-test-logs}; mkdir -p "$LOGS"
export MAILDIR=${MAILDIR:-/tmp/squidform-test-mail}
mariadb -e 'select 1' >/dev/null 2>&1 || service mariadb start
for i in $(seq 1 60); do mariadb -e 'select 1' >/dev/null 2>&1 && break; sleep 1; done
serve() { # port root errorlog
  pgrep -f "127.0.0.1:$1" >/dev/null && return
  PHP_CLI_SERVER_WORKERS=4 php -d sendmail_path="$H/fakesendmail.sh" -d display_errors=0 -d log_errors=1 -d error_log="$LOGS/$3" \
    -d upload_max_filesize=20M -d post_max_size=25M -S "127.0.0.1:$1" -t "$2" > "$LOGS/server-$1.log" 2>&1 &
}
serve 8080 "$J6" php-errors-j6.log
serve 8081 "$J54" php-errors-j54.log
sleep 2
for p in 8080 8081; do echo "127.0.0.1:$p $(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:$p/)"; done
wait
