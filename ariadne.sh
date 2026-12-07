#!/usr/bin/env bash
# ΑΡΙΑΔΝΗ: the system operator's tool. ./ariadne.sh help lists the commands.
set -euo pipefail
cd "$(dirname "$0")"

die() { echo "ariadne.sh: $*" >&2; exit 1; }
compose() { docker compose "$@"; }
in_app() { compose exec -T app "$@"; }

usage() {
  cat <<'EOF'
ΑΡΙΑΔΝΗ: the read-only archive of old protocol years.

  ./ariadne.sh up              start it (the first time: makes .env from .env.example and its key)
  ./ariadne.sh down            stop it
  ./ariadne.sh update          get the newest version (git pull) and start it again
  ./ariadne.sh status          is it running, where is the archive, which years it has (a quick check)
  ./ariadne.sh check [year]    check every file of the archive (or of one year) against its fingerprints: slow
  ./ariadne.sh check-copies    check the archive and its second copy now, every file (also done by itself, weekly)
  ./ariadne.sh logs            the containers' messages (Ctrl+C to stop)
  ./ariadne.sh help            this list

Examples:
  ./ariadne.sh up
  ./ariadne.sh check 2019
EOF
}

env_value() { grep -E "^$1=" .env 2>/dev/null | tail -1 | cut -d= -f2- | sed 's/^"\(.*\)"$/\1/'; }

ensure_env() {
  if [ ! -f .env ]; then
    cp .env.example .env
    echo "Made .env from .env.example: set ARCHIVE_DIR (the archive folder) and APP_URL in it."
  fi
  [ -n "$(env_value ARCHIVE_DIR)" ] || echo "Note: ARCHIVE_DIR is empty in .env: the archive is read from storage/archive." >&2
  if ! grep -q '^APP_KEY=base64:' .env; then
    key="base64:$(head -c 32 /dev/urandom | base64)"
    sed -i.bak "s|^APP_KEY=.*|APP_KEY=$key|" .env && rm -f .env.bak
  fi
}

case "${1:-help}" in
  up)
    command -v docker >/dev/null || die "Docker is not installed or not running."
    ensure_env
    mkdir -p storage/archive storage/archive-copy
    compose up -d --build
    port=$(env_value ARIADNE_PORT); echo "ΑΡΙΑΔΝΗ: http://localhost:${port:-8088}  (the users type $(env_value APP_URL))"
    ;;
  down) compose down ;;
  update)
    git pull --ff-only || die "git pull failed: nothing was changed."
    "$0" up
    ;;
  status)
    compose ps
    dir=$(env_value ARCHIVE_DIR); echo "Archive folder: ${dir:-storage/archive} (read-only in the application: /archive)"
    in_app php artisan ariadne:check --quick || true
    ;;
  check) shift; in_app php artisan ariadne:check "$@" ;;
  check-copies) shift; compose exec -T -u www-data app php artisan ariadne:check-copies "$@" ;;
  logs) compose logs -f ;;
  help|-h|--help) usage ;;
  *) usage >&2; echo "unknown command: ./ariadne.sh $1" >&2; exit 1 ;;
esac
