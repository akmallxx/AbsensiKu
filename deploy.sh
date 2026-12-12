#!/usr/bin/env bash
set -euo pipefail

ENV_FILE="${ENV_FILE:-.env.docker}"
EXAMPLE_FILE=".env.docker.example"

read_env_val() {
  local key="$1"
  grep -E "^${key}=" "$ENV_FILE" | tail -n 1 | cut -d= -f2- | tr -d '"\r' || true
}

rand_hex() {
  local bytes="$1"
  if command -v openssl >/dev/null 2>&1; then
    openssl rand -hex "$bytes"
  else
    head -c "$bytes" /dev/urandom | od -An -tx1 | tr -d ' \n'
  fi
}

if [ ! -f "$ENV_FILE" ]; then
  if [ ! -f "$EXAMPLE_FILE" ]; then
    echo "ERROR: ${EXAMPLE_FILE} tidak ditemukan."
    exit 1
  fi

  echo "==> Membuat ${ENV_FILE} otomatis dari ${EXAMPLE_FILE} dan mengacak secret..."
  cp "$EXAMPLE_FILE" "$ENV_FILE"
  chmod 600 "$ENV_FILE"

  ENC_KEY="hex2bin:$(rand_hex 32)"
  API_KEY="$(rand_hex 24)"
  DB_PASS="$(rand_hex 16)"
  DB_ROOT_PASS="$(rand_hex 16)"

  sed -i -E \
    -e "s|^encryption\.key=.*|encryption.key=${ENC_KEY}|" \
    -e "s|^app\.API_KEY=.*|app.API_KEY=${API_KEY}|" \
    -e "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|" \
    -e "s|^database\.default\.password=.*|database.default.password=${DB_PASS}|" \
    -e "s|^DB_ROOT_PASSWORD=.*|DB_ROOT_PASSWORD=${DB_ROOT_PASS}|" \
    "$ENV_FILE"
else
  # Lengkapi secret jika user menyalin template tanpa mengisi placeholder
  if grep -q "REPLACE_WITH_YOUR_OWN_64_HEX_KEY_IN_PRODUCTION" "$ENV_FILE"; then
    sed -i "s|hex2bin:REPLACE_WITH_YOUR_OWN_64_HEX_KEY_IN_PRODUCTION|hex2bin:$(rand_hex 32)|g" "$ENV_FILE"
  fi
  if grep -q "replace-with-strong-api-key" "$ENV_FILE"; then
    sed -i "s|replace-with-strong-api-key|$(rand_hex 24)|g" "$ENV_FILE"
  fi
  if [ -z "$(docker compose --env-file "$ENV_FILE" ps -aq db 2>/dev/null || true)" ]; then
    if grep -q "change_me_strong_password" "$ENV_FILE"; then
      sed -i "s|change_me_strong_password|$(rand_hex 16)|g" "$ENV_FILE"
    fi
    if grep -q "change_me_root_password" "$ENV_FILE"; then
      sed -i "s|change_me_root_password|$(rand_hex 16)|g" "$ENV_FILE"
    fi
  fi
fi

CF_TOKEN="$(read_env_val CF_TUNNEL_TOKEN)"
PROFILE_FLAG=""
if [ -n "$CF_TOKEN" ]; then
  PROFILE_FLAG="--profile tunnel"
fi

COMPOSE="docker compose --env-file ${ENV_FILE} ${PROFILE_FLAG}"

wait_healthy() {
  local container_id="$1"
  local timeout="${2:-90}"
  local elapsed=0

  while true; do
    local status
    status="$(docker inspect -f '{{.State.Health.Status}}' "$container_id" 2>/dev/null || echo "starting")"
    if [ "$status" = "healthy" ]; then
      echo "    Container ${container_id:0:12} berstatus HEALTHY."
      return 0
    fi
    if [ "$status" = "unhealthy" ] || [ "$elapsed" -ge "$timeout" ]; then
      echo "ERROR: Container ${container_id:0:12} gagal lolos healthcheck (${status})."
      return 1
    fi
    sleep 2
    elapsed=$((elapsed + 2))
  done
}

echo "==> [1/6] Menyalakan service DB, Redis, dan Proxy..."
$COMPOSE up -d db redis proxy
if [ -n "$CF_TOKEN" ]; then
  echo "    Cloudflare Tunnel aktif (service: tunnel -> http://proxy:80)."
  $COMPOSE up -d tunnel
fi

echo "==> [2/6] Mencatat container app yang sedang berjalan..."
OLD_CONTAINERS="$($COMPOSE ps -q app || true)"

echo "==> [3/6] Build image aplikasi terbaru..."
$COMPOSE build app

if [ -z "$OLD_CONTAINERS" ]; then
  echo "==> [4/6] Menyalakan container app awal (auto-migrasi & seeder awal berjalan otomatis)..."
  $COMPOSE up -d --no-deps app

  APP_CID="$($COMPOSE ps -q app | head -n 1)"
  echo "==> Menunggu readiness probe (/healthz) pada container baru: ${APP_CID}..."
  if ! wait_healthy "$APP_CID" 90; then
    $COMPOSE logs --tail=50 app
    exit 1
  fi
else
  echo "==> [4/6] Menjalankan migrasi database (expand-then-contract)..."
  if ! $COMPOSE run --rm -T app php spark migrate --all; then
    echo "ERROR: Migrasi database gagal. Deploy dibatalkan tanpa downtime pada versi aktif."
    exit 1
  fi

  OLD_COUNT="$(echo "$OLD_CONTAINERS" | wc -w | tr -d ' ')"
  TARGET_SCALE=$((OLD_COUNT + 1))

  echo "==> [5/6] Menyalakan container versi baru berdampingan (scale app=${TARGET_SCALE})..."
  $COMPOSE up -d --no-deps --scale "app=${TARGET_SCALE}" --no-recreate app

  ALL_CONTAINERS="$($COMPOSE ps -q app)"
  NEW_CONTAINERS=""
  for cid in $ALL_CONTAINERS; do
    if ! echo "$OLD_CONTAINERS" | grep -q "$cid"; then
      NEW_CONTAINERS="${NEW_CONTAINERS} ${cid}"
    fi
  done
  NEW_CONTAINERS="$(echo "$NEW_CONTAINERS" | xargs)"

  if [ -z "$NEW_CONTAINERS" ]; then
    echo "ERROR: Container baru gagal dibuat."
    exit 1
  fi

  echo "==> Menunggu readiness probe (/healthz) pada container baru: ${NEW_CONTAINERS}..."
  for cid in $NEW_CONTAINERS; do
    if ! wait_healthy "$cid" 90; then
      echo "    Rollback otomatis container baru..."
      docker stop $NEW_CONTAINERS >/dev/null 2>&1 || true
      docker rm $NEW_CONTAINERS >/dev/null 2>&1 || true
      exit 1
    fi
  done

  # Tunggu minimal 1 siklus Traefik healthcheck (5s) sebelum drain container lama
  echo "==> Mengalihkan traffic Traefik ke container baru..."
  sleep 6

  echo "==> [6/6] Graceful drain (SIGQUIT, maks 30s) & hapus container versi lama..."
  for old_cid in $OLD_CONTAINERS; do
    docker stop -t 30 "$old_cid" >/dev/null
    docker rm "$old_cid" >/dev/null
  done
fi

BASE_URL="$(read_env_val 'app\.baseURL')"
HTTP_PORT="$(read_env_val APP_HTTP_PORT)"

echo ""
echo "==> Deploy selesai! Container aktif:"
$COMPOSE ps
echo ""
echo "URL Aplikasi : ${BASE_URL:-http://127.0.0.1:${HTTP_PORT:-8080}/}"
echo "Healthcheck  : http://127.0.0.1:${HTTP_PORT:-8080}/healthz"
