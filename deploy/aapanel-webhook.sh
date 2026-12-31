#!/usr/bin/env bash
# Run as the existing PM2 owner from an authenticated aaPanel deployment hook.
set -euo pipefail
export PATH="/www/server/nodejs/v26.13.0/bin:/usr/local/bin:/usr/bin:/bin:$PATH"
if (( EUID == 0 )); then export HOME=/root; fi
APP_DIR="/www/wwwroot/creatsify.tech"
STATE="$HOME/.local/state/creatsify"
PROCESS="creatsify-frontend"
ORIGIN="https://www.creatsify.tech"

# Serialize deployments. Close the lock in children so PM2 cannot inherit it.
if [[ ${1:-} != --locked ]]; then
    mkdir -p -m 700 "$STATE"
    exec flock -w 300 -o "$STATE/deploy.lock" bash "$0" --locked
fi

cd "$APP_DIR"
repo() { git -c safe.directory="$APP_DIR" "$@"; }
if [[ $(repo branch --show-current) != main ]]; then
    echo 'Expected the production checkout on main.' >&2
    exit 1
fi
echo "=== $(date -Is) Deploying Creatsify ==="
repo pull --ff-only origin main
revision=$(repo rev-parse HEAD)
export EXPECTED_FRONTEND_TREE="$(repo rev-parse HEAD:frontend)"
trap 'echo "Deployment failed for $revision at line $LINENO. Check the last successful revision and retry." >&2' ERR
echo "Checked out $revision"
marker="$STATE/frontend-revision"
last=$(cat "$marker" 2>/dev/null || true)
needs_build=0
needs_install=0

if [[ ${FORCE_BUILD:-0} == 1 || ! -s frontend/.next/BUILD_ID || ! -x frontend/node_modules/.bin/next ]] ||
   [[ ! $last =~ ^[a-f0-9]{40}$ ]] || ! repo cat-file -e "$last^{commit}" 2>/dev/null; then
    needs_install=1
    needs_build=1
elif ! repo diff --quiet "$last" "$revision" -- frontend/package.json frontend/package-lock.json; then
    needs_install=1
    needs_build=1
elif ! repo diff --quiet "$last" "$revision" -- frontend/ public/site.webmanifest; then
    needs_build=1
fi

ready() {
    local path status
    for path in /admin/login /studio-sw.js /studio-worker /creatsify.webmanifest; do
        status=$(curl -s --max-time 5 -o /dev/null -w '%{http_code}' "http://127.0.0.1:3010$path") || return 1
        [[ $status == 200 ]] || return 1
    done
}

if (( ! needs_build )) && ! ready; then
    echo 'Local staff routes unavailable. Rebuilding.'
    needs_build=1
fi
if (( needs_build )); then
    # A failed build must be retried even when the next pull changes nothing.
    rm -f "$marker"
    (
        cd frontend
        if [[ ! -e .env.production.local ]]; then cp .env.production.example .env.production.local; fi
        if (( needs_install )); then npm ci --include=dev; fi
        npm run build
        test -s .next/BUILD_ID
        test -s public/studio-sw.js
    )
    if pm2 describe "$PROCESS" >/dev/null 2>&1; then
        pm2 restart "$PROCESS" --update-env
    elif [[ -f "$HOME/creatsify-ecosystem.cjs" ]]; then
        pm2 start "$HOME/creatsify-ecosystem.cjs"
    else
        pm2 start deploy/ecosystem.config.cjs --only "$PROCESS"
    fi
    for attempt in {1..15}; do
        if ready; then break; fi
        sleep 2
    done
    if ! ready; then
        echo 'Local Next.js check failed. Inspect PM2 logs, frontend working directory and port 3010.' >&2
        exit 1
    fi
    pm2 save
else
    echo 'Frontend unchanged and healthy. Skipping rebuild.'
fi

# A pending Nginx rewrite should not force a new build of a healthy frontend.
printf '%s\n' "$revision" > "$marker.tmp"
mv -f "$marker.tmp" "$marker"
echo 'Local Next.js routes OK on port 3010. Checking the public site.'
if ! node deploy/check-site.mjs "$ORIGIN"; then
    echo 'Public check failed. Inspect the failing URL above, aaPanel rewrite, PHP and CDN.' >&2
    exit 1
fi
# Preserve both the latest and previous publicly verified revision for incident review.
healthy="$STATE/last-healthy"
prior=$(cat "$healthy" 2>/dev/null || true)
if [[ "$prior" != "$revision" ]]; then
    if [[ "$prior" =~ ^[a-f0-9]{40}$ ]]; then
        printf '%s\n' "$prior" > "$STATE/previous-healthy.tmp"
        mv -f "$STATE/previous-healthy.tmp" "$STATE/previous-healthy"
    fi
    printf '%s\n' "$revision" > "$healthy.tmp"
    mv -f "$healthy.tmp" "$healthy"
fi
echo "=== Deployment verified $(date -Is) ==="
