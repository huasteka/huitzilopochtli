#!/usr/bin/env bash
# Run the PHPUnit suite, locally if PHP is set up, otherwise in Docker like CI.
#
#   bash .claude/scripts/phpunit.sh                         # whole suite
#   bash .claude/scripts/phpunit.sh tests/ProductTest.php   # one file
#   bash .claude/scripts/phpunit.sh --filter testName       # one test
#   bash .claude/scripts/phpunit.sh --down                  # remove test DB container + network
#
# Docker mode: PHP 8.3 image built from .claude/docker/php-test.Dockerfile, a reused
# postgres:19-alpine container (DB huitzilopochtli_test, user postgres, no password),
# and vendor/ kept in a named volume so nothing is written to the host's vendor/.

set -u

IMAGE="huitzilopochtli-test:php8.3"
NETWORK="huitzilopochtli-test"
DB_CONTAINER="huitzilopochtli-test-db-19"
DB_IMAGE="postgres:19-alpine"
DB_NAME="huitzilopochtli_test"
VENDOR_VOLUME="huitzilopochtli-vendor"

root="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$root" || exit 1

if [ "${1:-}" = "--down" ]; then
  docker rm -f "$DB_CONTAINER" >/dev/null 2>&1 && echo "Removed $DB_CONTAINER"
  docker network rm "$NETWORK" >/dev/null 2>&1 && echo "Removed network $NETWORK"
  exit 0
fi

# Local mode.
if command -v php >/dev/null 2>&1 && [ -x vendor/bin/phpunit ] && [ -f .env ]; then
  exec vendor/bin/phpunit "$@"
fi

# Docker mode.
if ! command -v docker >/dev/null 2>&1 || ! docker info >/dev/null 2>&1; then
  echo "Neither a local PHP setup (php, vendor/, .env) nor a running Docker daemon is available." >&2
  exit 1
fi

export MSYS_NO_PATHCONV=1

if ! docker image inspect "$IMAGE" >/dev/null 2>&1; then
  echo "Building $IMAGE (first run only)..." >&2
  docker build -q -t "$IMAGE" -f .claude/docker/php-test.Dockerfile .claude/docker >&2 || exit 1
fi

docker network inspect "$NETWORK" >/dev/null 2>&1 \
  || docker network create "$NETWORK" >/dev/null || exit 1

if [ "$(docker inspect -f '{{.State.Running}}' "$DB_CONTAINER" 2>/dev/null)" != "true" ]; then
  if docker inspect "$DB_CONTAINER" >/dev/null 2>&1; then
    docker start "$DB_CONTAINER" >/dev/null || exit 1
  else
    echo "Starting $DB_CONTAINER ($DB_IMAGE)..." >&2
    docker run -d --name "$DB_CONTAINER" --network "$NETWORK" \
      -e POSTGRES_DB="$DB_NAME" -e POSTGRES_USER=postgres -e POSTGRES_HOST_AUTH_METHOD=trust \
      "$DB_IMAGE" >/dev/null || exit 1
  fi
fi

ready=0
for _ in $(seq 1 60); do
  if docker exec "$DB_CONTAINER" pg_isready -h 127.0.0.1 -U postgres -d "$DB_NAME" >/dev/null 2>&1; then
    ready=1
    break
  fi
  sleep 1
done
if [ "$ready" -ne 1 ]; then
  echo "PostgreSQL in $DB_CONTAINER did not become ready in 60s." >&2
  exit 1
fi

host_dir="$(pwd -W 2>/dev/null || pwd)"

# Quote phpunit args for the inner shell.
args=""
for a in "$@"; do
  args="$args '$(printf '%s' "$a" | sed "s/'/'\\\\''/g")'"
done

docker run --rm \
  --network "$NETWORK" \
  -v "$host_dir:/app" \
  -v "$VENDOR_VOLUME:/app/vendor" \
  -w /app \
  -e APP_ENV=testing \
  -e APP_DEBUG=true \
  -e APP_TIMEZONE=UTC \
  -e DB_CONNECTION=pgsql \
  -e DB_HOST="$DB_CONTAINER" \
  -e DB_PORT=5432 \
  -e DB_DATABASE="$DB_NAME" \
  -e DB_USERNAME=postgres \
  -e DB_PASSWORD= \
  -e CACHE_DRIVER=array \
  -e QUEUE_CONNECTION=sync \
  "$IMAGE" \
  sh -c "composer install --no-interaction --no-progress --quiet && vendor/bin/phpunit$args"
