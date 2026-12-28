#!/usr/bin/env bash
# Run as the site owner from an interactive Linux terminal.
set +x
set -euo pipefail
if [[ ! -t 0 || ! -t 1 || $# -ne 1 ]]; then
  echo 'Usage in a terminal: bash tools/admin-password.sh LOGIN_EMAIL' >&2
  exit 1
fi
cd "$(dirname "$0")/.."
php_bin=${PHP_BIN:-php}
if [[ -z ${PHP_BIN:-} && -x /www/server/php/84/bin/php ]]; then
  php_bin=/www/server/php/84/bin/php
fi
"$php_bin" tools/admin-password.php list "$1"
read -r -p 'ID of the active admin you own (Enter to cancel): ' id
[[ -n "$id" ]] || exit 0
"$php_bin" tools/admin-password.php check "$1" "$id"
IFS= read -r -s -p 'New password (hidden): ' first
printf '\n'
IFS= read -r -s -p 'Confirm password (hidden): ' second
printf '\n'
if [[ "$first" != "$second" ]]; then
  echo 'Passwords did not match. No changes made.' >&2
  exit 1
fi
printf '%s\n' "$first" | "$php_bin" tools/admin-password.php reset "$1" "$id"
