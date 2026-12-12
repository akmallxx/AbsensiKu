# Panduan Deploy Docker — AbsensiKu ERP (Cloudflare Tunnel)

Panduan ini dibuat ringkas dan berurutan agar **AbsensiKu ERP** cukup dijalankan dengan **1 skrip (`./deploy.sh`)**. Seluruh kebutuhan runtime (Nginx, PHP 8.3 FPM, OPcache, Redis Session, MariaDB 11, Traefik, Cloudflare Tunnel opsional, migrasi, dan seeder awal) sudah disiapkan otomatis di dalam Docker.

> **Penting untuk Kamera & GPS**: Fitur absen wajah dan lokasi GPS mewajibkan akses melalui **HTTPS**. Dengan **Cloudflare Tunnel**, HTTPS ditangani otomatis di sisi Cloudflare tanpa perlu membuka port 80/443 server ke internet.

---

## Prasyarat

1. Server Linux dengan **Docker Engine** dan **Docker Compose v2** (`docker compose version`).
2. Domain yang sudah terhubung ke **Cloudflare** dan memiliki **Cloudflare Tunnel** (di menu **Cloudflare Zero Trust → Networks → Tunnels**).

---

## Langkah 1 — Siapkan Kode & Konfigurasi (1 File)

```bash
git clone <url-repository> AbsensiKu
cd AbsensiKu
cp .env.docker.example .env.docker
```

Buka `.env.docker` dan ubah bagian utama berikut saja:

```env
# 1. Domain HTTPS Anda di Cloudflare (wajib diakhiri /)
app.baseURL=https://absensi.domainanda.com/

# 2. Isi token Cloudflare Tunnel jika ingin cloudflared jalan di dalam Docker
#    (Jika cloudflared sudah terpasang di host VPS, biarkan kosong)
CF_TUNNEL_TOKEN=eyJhIjoi...

# 3. Opsional: username & password admin awal (kosongkan jika pakai default adminjoe / password123)
ADMIN_USERNAME=admin
ADMIN_PASSWORD=PasswordKuatAnda123
```

> **Catatan**: `.env.docker.example` sudah menyertakan kredensial DB (`absensiku`), `encryption.key`, dan `app.API_KEY` siap pakai—atau jika Anda langsung menjalankan `./deploy.sh` tanpa menyalin manual, skrip akan membuat `.env.docker` dan mengacak secret unik per server secara otomatis.
>
> *(Jika hanya ingin mencoba di komputer lokal tanpa Cloudflare Tunnel, Anda bahkan bisa langsung menjalankan `./deploy.sh` tanpa edit apa pun.)*

---

## Langkah 2 — Arahkan Public Hostname di Cloudflare Tunnel

Di dashboard **Cloudflare Zero Trust → Networks → Tunnels → Public Hostname**:

| Metode Cloudflare Tunnel | Service Type | URL Target |
| --- | --- | --- |
| **Opsi A: Tunnel di dalam Docker** (`CF_TUNNEL_TOKEN` diisi) | `HTTP` | `proxy:80` |
| **Opsi B: Tunnel sudah terpasang di Host VPS** (`CF_TUNNEL_TOKEN` kosong) | `HTTP` | `127.0.0.1:8080` |

Di dashboard Cloudflare domain Anda:
- Pastikan **SSL/TLS → Edge Certificates → Always Use HTTPS** dalam keadaan **Aktif** (ON).

---

## Langkah 3 — Jalankan Aplikasi (1 Perintah)

```bash
chmod +x deploy.sh
./deploy.sh
```

Yang dikerjakan otomatis oleh `./deploy.sh`:
1. Membuat `.env.docker` & mengacak semua secret jika belum ada.
2. Menyalakan **MariaDB**, **Redis** (session terpusat), **Traefik**, dan **Cloudflare Tunnel** (jika `CF_TUNNEL_TOKEN` diisi).
3. Mem-build image aplikasi (`Nginx + PHP 8.3 FPM + OPcache`).
4. Menjalankan migrasi database + seeder awal otomatis saat database masih kosong (`AUTO_BOOTSTRAP=true`).
5. Memastikan aplikasi sehat melalui `/healthz`.

---

## Langkah 4 — Verifikasi & Login Pertama

1. Cek status container & healthcheck lokal:
   ```bash
   curl -fsS http://127.0.0.1:8080/healthz
   ```
   Output normal: `"status":"ok"`, `"db":"up"`, `"redis":"up"`.
2. Buka `https://absensi.domainanda.com/` di browser (atau `http://localhost:8080/` untuk uji lokal).
3. Login menggunakan `ADMIN_USERNAME` / `ADMIN_PASSWORD` yang Anda isi (atau default `adminjoe` / `password123` jika dikosongkan — **segera ubah password** setelah masuk).
4. Lengkapi profil perusahaan & titik koordinat kantor pada menu **Perusahaan & Cabang**.

---

## Operasional Rutin

### Update Aplikasi Tanpa Downtime
Setiap ada kode baru, cukup jalankan:
```bash
git pull
./deploy.sh
```
`./deploy.sh` menjalankan migrasi terlebih dahulu, menyalakan container baru hingga `/healthz` sehat, mengalihkan trafik Traefik tanpa memutus sesi login user (Redis), lalu mematikan container lama secara halus (*graceful drain*).

### Backup Database & File Upload
Jalankan secara berkala (simpan di luar server bila perlu):

```bash
# 1. Backup Database MariaDB
docker compose --env-file .env.docker exec -T db \
  sh -c 'mariadb-dump --single-transaction -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' \
  | gzip > backup_db_$(date +%F).sql.gz

# 2. Backup File Upload (selfie presensi, profil wajah, dokumen, logo)
docker run --rm \
  -v absensiku_public_uploads:/data/uploads:ro \
  -v absensiku_public_profile:/data/profile:ro \
  -v "$(pwd)":/backup \
  alpine tar czf "/backup/backup_media_$(date +%F).tar.gz" -C /data uploads profile
```

### Alokasi Saldo Cuti Tahunan (Setiap Awal Tahun)
```bash
docker compose --env-file .env.docker exec -T app php spark erp:allocate-leave
```

---

## Ringkasan Troubleshooting

| Masalah | Solusi |
| --- | --- |
| Kamera / GPS diblokir browser | Pastikan diakses melalui URL `https://` dari Cloudflare Tunnel (bukan `http://` IP publik), dan `Always Use HTTPS` aktif di Cloudflare. |
| Error `403` / CSRF saat login di balik domain | Pastikan `app.baseURL` di `.env.docker` sama persis dengan domain HTTPS Anda (termasuk `https://` dan `/` di akhir). |
| Redirect loop (`ERR_TOO_MANY_REDIRECTS`) | Pastikan `app.forceGlobalSecureRequests=false` di `.env.docker` karena HTTPS sudah ditangani Cloudflare. |
| Akses langsung lewat LAN tanpa Tunnel | Ubah `APP_BIND_ADDR=0.0.0.0` di `.env.docker`, lalu jalankan `./deploy.sh`. |
| Melihat log aplikasi / container | `docker compose --env-file .env.docker logs -f app` |
