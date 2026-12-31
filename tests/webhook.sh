#!/usr/bin/env bash
# Isolated fixture checkout. No PM2 processes, package installs or external HTTP.
set -euo pipefail
temp=$(mktemp -d)
trap 'rm -rf "$temp"' EXIT
export HOME="$temp/home" PATH="$temp/bin:$PATH" LOG="$temp/commands"
mkdir -p "$HOME" "$temp/bin" "$temp/src/frontend/public" "$temp/src/deploy"
sed -e '/^export PATH=/d; /^if (( EUID == 0 ));/d' -e "s|^APP_DIR=.*|APP_DIR=\"$temp/site\"|" deploy/aapanel-webhook.sh > "$temp/hook.sh"
cd "$temp/src"
git init -qb main
git config user.email test@example.invalid
git config user.name Tester
echo '{}' >frontend/package.json
echo '#' >frontend/public/studio-sw.js
echo KEY=sample >frontend/.env.production.example
echo 'if(!/^[0-9a-f]{40}$/.test(process.env.EXPECTED_FRONTEND_TREE))process.exit(2);process.exit(Number(process.env.PUBLIC_FAIL||0))' >deploy/check-site.mjs
git add .; git commit -qm initial
git clone -q . "$temp/site"
cat >"$temp/bin/npm" <<'MOCK'
#!/bin/bash
echo "$*" >> "$LOG"
if [[ $1 == ci ]]; then
  mkdir -p node_modules/.bin; touch node_modules/.bin/next; chmod +x node_modules/.bin/next
else
  if [[ ${FAIL_BUILD:-} == 1 ]]; then exit 42; fi
  mkdir -p .next; echo build > .next/BUILD_ID
fi
MOCK
cat >"$temp/bin/pm2" <<'MOCK'
#!/bin/bash
echo "$*" >> "$LOG"
MOCK
cat >"$temp/bin/curl" <<'MOCK'
#!/bin/bash
echo 200
MOCK
chmod +x "$temp/bin/"*
run(){ bash "$temp/hook.sh" > "$temp/run.log" 2>&1; }
builds(){ grep -c '^run build' "$LOG"; }
run; test "$(builds)" = 1; echo 'PASS first deployment'
run; test "$(builds)" = 1; echo 'PASS duplicate event skips build'
touch server.php; git add .; git commit -qm backend
run; test "$(builds)" = 1; echo 'PASS backend-only push'
touch frontend/view.ts; git add .; git commit -qm ui
if FAIL_BUILD=1 run; then exit 1; fi
test "$(builds)" = 2
run; test "$(builds)" = 3; echo 'PASS failed build retries without new commit'
echo ' ' >>frontend/package.json; git commit -qam packages
if PUBLIC_FAIL=1 run; then exit 1; fi
test "$(builds)" = 4
run; test "$(builds)" = 4; echo 'PASS public failure allows independent retest'
FORCE_BUILD=1 run; test "$(builds)" = 5; echo 'PASS manual rebuild'

mkdir -p public
echo '{}' >public/site.webmanifest
git add public/site.webmanifest
git commit -qm manifest
run; test "$(builds)" = 6; echo 'PASS rebuild for shared manifest'

state="$HOME/.local/state/creatsify"
last=$(git rev-parse HEAD)
test "$(cat "$state/last-healthy")" = "$last"
touch frontend/regression.ts
git add frontend/regression.ts
git commit -qm regression
if PUBLIC_FAIL=1 run; then exit 1; fi
test "$(cat "$state/last-healthy")" = "$last"
echo 'PASS route failure keeps the last healthy marker'
git revert --no-edit HEAD >/dev/null
run
test "$(cat "$state/last-healthy")" = "$(git rev-parse HEAD)"
test "$(cat "$state/previous-healthy")" = "$last"
test "$(git -C "$temp/site" rev-parse HEAD:frontend)" = "$(git rev-parse "$last:frontend")"
echo 'PASS recovery deploy restored the verified frontend tree via git revert'
