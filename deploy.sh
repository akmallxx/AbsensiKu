#!/usr/bin/env bash
set -euo pipefail

ENV_FILE="${ENV_FILE:-.env.docker}"
COMPOSE="docker compose --env-file ${ENV_FILE}"

if [ ! -f "$ENV_FILE" ]; then
  echo "ERROR: ${ENV_FILE} tidak ditemukan. Salin dari .env.docker.example terlebih dahulu."
  exit 1
fi

echo "==> [1/6] Memastikan service DB, Redis, dan Proxy aktif..."
$COMPOSE up -d db redis proxy

echo "==> [2/6] Mencatat container app yang sedang berjalan..."
OLD_CONTAINERS="$($COMPOSE ps -q app || true)"

echo "==> [3/6] Build image aplikasi terbaru tanpa menghentikan traffic..."
$COMPOSE build app

echo "==> [4/6] Menjalankan migrasi database (expand-then-contract)..."
if ! $COMPOSE run --rm -T app php spark migrate --all; then
  echo "ERROR: Migrasi database gagal. Deploy dibatalkan tanpa downtime pada versi aktif."
  exit 1
fi

if [ -z "$OLD_CONTAINERS" ]; then
  echo "==> Menjalankan container app awal..."
  $COMPOSE up -d --no-deps app
  exit 0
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
TIMEOUT=60
ELAPSED=0
for cid in $NEW_CONTAINERS; do
  while true; do
    STATUS="$(docker inspect -f '{{.State.Health.Status}}' "$cid" 2>/dev/null || echo "starting")"
    if [ "$STATUS" = "healthy" ]; then
      echo "    Container ${cid:0:12} berstatus HEALTHY."
      break
    fi
    if [ "$STATUS" = "unhealthy" ] || [ "$ELAPSED" -ge "$TIMEOUT" ]; then
      echo "ERROR: Container baru ${cid:0:12} gagal lolos healthcheck (${STATUS}). Rollback otomatis..."
      docker stop "$NEW_CONTAINERS" >/dev/null 2>&1 || true
      docker rm "$NEW_CONTAINERS" >/dev/null 2>&1 || true
      exit 1
    fi
    sleep 2
    ELAPSED=$((ELAPSED + 2))
  done
done

# Tunggu minimal 1 siklus Traefik healthcheck (5s) sebelum drain container lama
echo "==> Mengalihkan traffic Traefik ke container baru..."
sleep 6

echo "==> [6/6] Graceful drain (SIGQUIT, maks 30s) & hapus container versi lama..."
for old_cid in $OLD_CONTAINERS; do
  docker stop -t 30 "$old_cid" >/dev/null
  docker rm "$old_cid" >/dev/null
done

echo "==> Zero-downtime update selesai! Container aktif:"
$COMPOSE ps
