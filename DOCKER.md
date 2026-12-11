# Panduan Docker & Zero-Downtime Deployment — AbsensiKu ERP

Setup ini memisahkan layanan ke dalam container **Traefik Proxy**, **App (Nginx + PHP 8.3 FPM + OPcache)**, **MariaDB 11**, dan **Redis 7** agar update aplikasi berjalan **tanpa memutus request aktif** dan **tanpa me-logout pengguna**.

---

## 1. Setup Pertama Kali (First-Time Boot)

1. Salin template environment Docker:
   ```bash
   cp .env.docker.example .env.docker
   ```
2. Edit `.env.docker`:
   - Ubah `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `database.default.password`
   - Ubah `app.baseURL` (misal `https://absensi.perusahaan.co.id/`) dan `TRAEFIK_RULE` jika memakai domain (`Host(\`absensi.perusahaan.co.id\`)`)
   - Generate encryption key baru:
     ```bash
     php spark key:generate --show
     ```
     Lalu tempel ke `encryption.key=` di `.env.docker`.
3. Build dan jalankan semua service:
   ```bash
   docker compose --env-file .env.docker up -d --build
   ```
4. Jalankan migrasi & seeder awal:
   ```bash
   docker compose --env-file .env.docker exec app php spark migrate --all
   docker compose --env-file .env.docker exec app php spark db:seed UsersSeeder
   docker compose --env-file .env.docker exec app php spark db:seed ErpSeeder
   ```
5. Cek status kesiapan aplikasi:
   ```bash
   curl -i http://localhost/healthz
   ```

---

## 2. Update Aplikasi Tanpa Downtime (Zero-Downtime Rolling Update)

Setiap kali ada kode baru (`git pull`):
```bash
chmod +x deploy.sh
./deploy.sh
```

Urutan yang dijalankan otomatis oleh `deploy.sh`:
1. Memastikan `db`, `redis`, dan `proxy` sehat.
2. Build image `app` baru **sementara container lama tetap melayani user**.
3. Menjalankan `php spark migrate --all` lewat container sementara. Jika gagal, deploy langsung berhenti tanpa downtime.
4. Menyalakan container `app` baru berdampingan (`scale=2`) dan menunggu `HEALTHCHECK` (`/healthz`) berstatus `healthy`. Jika tidak sehat dalam 60 detik, container baru dihapus otomatis (*auto-rollback*).
5. Setelah Traefik mengalihkan traffic ke container baru, container lama dikirim sinyal `SIGQUIT` (*graceful drain* maks. 30 detik agar request berjalan tuntas) lalu dihapus.

---

## 3. Catatan Penting

- **Session Terpusat:** `.env.docker.example` memakai `RedisHandler` (`tcp://redis:6379`) sehingga pergantian container saat update tidak memaksa user login ulang.
- **Data Upload Persisten:** Folder `public/uploads`, `public/profile`, `writable/uploads`, dan `writable/logs` tersimpan di named volumes Docker (`public_uploads`, `public_profile`, `writable_uploads`, `writable_logs`).
- **Aturan Migrasi Zero-Downtime:** Pastikan migrasi database baru bersifat *backward-compatible* (tambah kolom boleh `NULL` / punya `default`, hindari rename/drop kolom yang masih dipakai container lama selama transisi 5–10 detik).
- **Backup MariaDB:**
  ```bash
  docker compose --env-file .env.docker exec db sh -c 'mariadb-dump -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > backup_$(date +%F).sql
  ```
