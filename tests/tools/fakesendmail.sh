#!/bin/bash
# Test mail catcher, used as PHP's sendmail_path: each message becomes a file in $MAILDIR
# (the same folder lib.mjs reads; default below).
D=${MAILDIR:-/tmp/squidform-test-mail}
mkdir -p "$D"; cat > "$D/$(date +%s%N)-$$.eml"
