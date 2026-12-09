#!/bin/sh
# Copies kit.php into each app folder you name:   ./sync.sh ../formbox ../upcheck ../clientbox ../sitecheck
# Each app keeps its own copy, so it still works when uploaded to ordinary shared hosting.
set -e
for d in "$@"; do
  [ -f "$d/core.php" ] || [ -f "$d/lib.php" ] || { echo "skipping $d (not an app folder)"; continue; }
  cp "$(dirname "$0")/kit.php" "$d/kit.php"
  echo "updated $d/kit.php"
done
