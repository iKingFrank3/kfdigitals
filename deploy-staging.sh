#!/bin/bash
# =============================================================================
# KF Digitals CI4 — Staging deploy
# Deploys the single app to both staging hosts:
#   new.kfdigitals.com      (main site docroot -> app/public)
#   newsales.kfdigitals.com (symlinked to the same app/public — one app, two hosts)
#
# Usage:  ./deploy-staging.sh            # full deploy (rsync + composer + migrate)
#         ./deploy-staging.sh --files    # rsync only (no composer/migrate)
#
# Requires SSH_KEY, SSH_PORT, SSH_HOST, and REMOTE_APP in the process
# environment or in the ignored local .env.deploy file. See .env.deploy.example.
# =============================================================================
set -euo pipefail

LOCAL_APP="$(cd "$(dirname "$0")" && pwd)"

if [[ -f "$LOCAL_APP/.env.deploy" ]]; then
    set -a
    # shellcheck disable=SC1091
    . "$LOCAL_APP/.env.deploy"
    set +a
fi

: "${SSH_KEY:?Set SSH_KEY in .env.deploy or the environment}"
: "${SSH_PORT:?Set SSH_PORT in .env.deploy or the environment}"
: "${SSH_HOST:?Set SSH_HOST in .env.deploy or the environment}"
: "${REMOTE_APP:?Set REMOTE_APP in .env.deploy or the environment}"

SSH="ssh -p $SSH_PORT -i $SSH_KEY -o BatchMode=yes $SSH_HOST"
RSYNC_SSH="ssh -p $SSH_PORT -i $SSH_KEY -o BatchMode=yes"

echo "==> 0/4  Build template CSS (Tailwind → public/assets/templates/site.css)"
if [ -d "$LOCAL_APP/node_modules" ]; then
    (cd "$LOCAL_APP" && npm run --silent build:css)
else
    echo "    node_modules missing — run 'npm install' once; shipping last built site.css"
fi

echo "==> 1/4  Rsync app -> $REMOTE_APP"
# WARNING: the local drive presents every file as 0700 and `rsync -a` copies
# those modes verbatim — LiteSpeed (nobody) then can't traverse the docroot
# and the whole site 404s. macOS ships openrsync, which silently ignores
# --chmod, so the post-rsync permissions fixup below is the real fix.
rsync -az --delete \
    -e "$RSYNC_SSH" \
    --exclude='.git/' \
    --exclude='.env' \
    --exclude='.env.example' \
    --exclude='env' \
    --exclude='node_modules/' \
    --exclude='.well-known/' \
    --exclude='writable/cache/*' \
    --exclude='writable/debugbar/*' \
    --exclude='writable/logs/*' \
    --exclude='writable/session/*' \
    --exclude='writable/uploads/*' \
    --exclude='tests/' \
    --exclude='phpunit*.xml' \
    --exclude='.phpunit*' \
    --exclude='deploy-staging.sh' \
    --exclude='.DS_Store' \
    --exclude='._*' \
    "$LOCAL_APP/" "$SSH_HOST:$REMOTE_APP/"

echo "==> Permissions fixup (runs in both modes — openrsync ignores --chmod, so this is the authoritative pass)"
$SSH "cd $REMOTE_APP && \
      find . -type d -exec chmod 755 {} + && \
      find . -type f -exec chmod 644 {} + && \
      find writable -type d -exec chmod 775 {} + && \
      chmod 600 .env 2>/dev/null; \
      chmod 755 spark; \
      find vendor/bin -type f -exec chmod 755 {} + 2>/dev/null || true"

if [[ "${1:-}" == "--files" ]]; then
    echo "==> Files only — done."
    exit 0
fi

echo "==> 2/4  Link newsales docroot -> shared app/public"
$SSH 'mkdir -p /home/kfdigita/newsales.kfdigitals.com && \
      rm -rf /home/kfdigita/newsales.kfdigitals.com/public && \
      ln -sfn /home/kfdigita/new.kfdigitals.com/public /home/kfdigita/newsales.kfdigitals.com/public'

echo "==> 3/4  Composer install (no-dev) + permissions"
$SSH "cd $REMOTE_APP && composer install --no-dev --optimize-autoloader --quiet && \
      chmod -R 0755 public && chmod -R 0775 writable"

echo "==> 4/4  Run migrations"
$SSH "cd $REMOTE_APP && php spark migrate --all 2>&1 | tail -5"

echo ""
echo "==> Deploy complete. Verify:"
echo "    https://new.kfdigitals.com/"
echo "    https://new.kfdigitals.com/login"
echo "    https://newsales.kfdigitals.com/"
echo "    https://newsales.kfdigitals.com/templates/hvac"
echo "    https://new.kfdigitals.com/"
echo "    https://new.kfdigitals.com/login"
echo "    https://newsales.kfdigitals.com/"
echo "    https://newsales.kfdigitals.com/templates/hvac"
