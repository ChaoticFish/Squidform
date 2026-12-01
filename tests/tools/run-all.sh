#!/bin/bash
# Runs every suite on one site: tools/run-all.sh [8080|8081] > log
# Prints one line per suite (pass/fail counts) and a total at the end.
PORT=${1:-8080}
cd "$(dirname "$0")/.."
export BASE=http://127.0.0.1:$PORT
T=0; F=0
for s in e2e security review export viewer storage module approvals guard builder fields parts uploads scanner layout behaviour output more import import7 dates named activity picks samples userdata looks dark hooks lang 015 fixes fixes2 fixes3 choices110 anon invite a11y a11y-100 a11y-dark; do
  f=e2e-$s.mjs; [ "$s" = e2e ] && f=e2e.mjs; case $s in a11y*) f=$s.mjs;; esac
  [ -f "$f" ] || { echo "MISSING $f"; continue; }
  out=$(timeout 2400 node "$f" 2>&1); line=$(echo "$out" | grep -E "^[0-9]+ pass, [0-9]+ fail" | tail -1)
  p=$(echo "$line" | cut -d' ' -f1); x=$(echo "$line" | cut -d' ' -f3)
  [ -z "$line" ] && { echo "$f: CRASHED"; echo "$out" | tail -5; F=$((F+1)); continue; }
  T=$((T+p)); F=$((F+x)); echo "$f: $line"
  [ "$x" != 0 ] && echo "$out" | grep "^FAIL" | head -10
done
echo "TOTAL $PORT: $T pass, $F fail"
