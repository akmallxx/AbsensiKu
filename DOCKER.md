# Quick Reference Docker — AbsensiKu ERP

Setup Docker menjalankan **Traefik Proxy**, **Cloudflare Tunnel (opsional)**, **App (Nginx + PHP 8.3 FPM + OPcache)**, **MariaDB 11**, dan **Redis 7**.

Untuk panduan lengkap langkah demi langkah, lihat [DEPLOYMENT.md](DEPLOYMENT.md).

## 1. Jalankan Pertama Kali / Update

```bash
cp .env.docker.example .env.docker
# Edit app.baseURL dan CF_TUNNEL_TOKEN (secret lainnya otomatis digenerate)
chmod +x deploy.sh
./deploy.sh
```

## 2. Perintah Harian yang Sering Dipakai

- **Cek status & health**:
  ```bash
  docker compose --env-file .env.docker ps
  curl -fsS http://127.0.0.1:8080/healthz
  ```
- **Lihat log container**:
  ```bash
  docker compose --env-file .env.docker logs -f app
  ```
- **Alokasi saldo cuti tahunan**:
  ```bash
  docker compose --env-file .env.docker exec -T app php spark erp:allocate-leave
  ```
- **Backup MariaDB**:
  ```bash
  docker compose --env-file .env.docker exec -T db \
    sh -c 'mariadb-dump --single-transaction -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' \
    > backup_$(date +%F).sql
  ```
