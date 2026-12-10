# Deployment Gercep Studio

Dokumen ini menjelaskan cara men-deploy Gercep (Laravel 12 + PHP 8.4 + Blade/Alpine/Tailwind) ke hosting gratis atau murah, termasuk batasan Cloudflare dan Vercel.

## Ringkasan cepat

| Opsi | Biaya | Cocok untuk | Catatan |
|---|---|---|---|
| **Render Free + Neon + Cloudflare R2** | Rp0 | Rekomendasi awal, tim kecil | Service tidur setelah tidak aktif, cold start 30-60 detik, upload wajib ke R2 |
| **PC Windows + Tailscale Funnel** | Rp0 | Demo/operasional awal tanpa kartu kredit | PC harus menyala dan tidak sleep; URL `*.ts.net`; data di PC sendiri |
| **Oracle Cloud Always Free + Docker Compose** | Rp0 | Produksi jangka panjang | VM gratis permanen, tanpa sleep, tetapi harus urus server/backup sendiri |
| **Railway / Fly.io** | ±$5/bulan | Kalau tidak mau urus server | Lebih mudah, tetapi tidak gratis permanen |
| **Shared hosting gratis** (InfinityFree, HelioHost) | Rp0 | Eksperimen | PHP 8.4/composer/SSH sering terbatas, tidak disarankan |
| **Vercel** | Rp0 | — | **Tidak cocok untuk Laravel** (lihat bagian Vercel) |
| **Cloudflare Pages/Workers** | Rp0 | — | **Tidak bisa menjalankan Laravel**; Cloudflare hanya untuk DNS/CDN/R2/Tunnel/Access |

**Rekomendasi:** mulai dengan **Render Free + Neon Postgres + Cloudflare R2**. Kalau cold start mengganggu, pindahkan image Docker yang sama ke **Oracle Cloud Always Free**. Kalau tidak ingin memakai kartu kredit sama sekali, pakai **PC Windows + Tailscale Funnel** (bagian 5b).

---

## 1. Cloudflare: bisa atau tidak?

**Tidak untuk menjalankan aplikasi Laravel-nya.** Cloudflare Pages hanya untuk situs statis, dan Cloudflare Workers bukan runtime PHP/Laravel yang didukung (PHP via WASM masih eksperimental, tanpa filesystem/database Laravel yang normal).

Yang **bisa** dilakukan Cloudflare:

- **DNS + SSL + CDN** di depan Render/VPS.
- **Cloudflare Tunnel** (`cloudflared`) untuk mengekspos VPS/rumah tanpa membuka port publik.
- **Cloudflare R2** untuk menyimpan dokumen proyek dan bukti komisi (private, S3-compatible).
- **Cloudflare Access** (Zero Trust, gratis sampai 50 user) untuk membatasi siapa yang boleh membuka aplikasi.
- **Cache** untuk aset statis: CSS, JS, font, gambar. HTML/PHP dinamis dan halaman login **jangan** di-cache.

Jadi: aplikasi tetap berjalan di PHP host (Render/VPS), Cloudflare menjadi pintu depan dan penyimpanan file.

## 2. Vercel: bisa atau tidak?

Secara teknis ada runtime komunitas `vercel-php`, tetapi **tidak direkomendasikan** untuk Laravel:

- Filesystem serverless bersifat sementara, sedangkan aplikasi ini menyimpan dokumen proyek dan bukti komisi.
- SQLite tidak bisa dipakai; database harus eksternal.
- Session/cache/queue Laravel membutuhkan konfigurasi tambahan.
- Route `storage:link`, upload, dan download file tidak berjalan normal.
- Cold start dan batas eksekusi dapat memutus request upload.

Kalau tetap ingin Vercel, aplikasi harus ditulis ulang menjadi Next.js/JS dan database/file dipindah ke layanan eksternal. Itu bukan sekadar deploy.

---

## 3. Opsi A — Render Free + Neon + R2 (rekomendasi)

Arsitektur:

```
Browser → Cloudflare (DNS/SSL, opsional Access)
        → Render Web Service (Docker, PHP 8.4/Apache)
        → Neon Postgres (database)
        → Cloudflare R2 (dokumen & bukti komisi)
```

### 3.1 Siapkan database Neon

1. Buat akun di <https://neon.tech> dan project Postgres gratis.
2. Salin connection string, bentuknya:
   ```
   postgresql://user:password@host/dbname?sslmode=require
   ```
3. Simpan sebagai `DB_URL` nanti. Jangan commit connection string.

### 3.2 Siapkan Cloudflare R2

1. Buka dashboard Cloudflare → **R2** → buat bucket, misalnya `gercep-private`.
2. Buat **API token** dengan izin Object Read & Write untuk bucket tersebut.
3. Catat:
   - Access Key ID
   - Secret Access Key
   - Endpoint: `https://<account-id>.r2.cloudflarestorage.com`
   - Bucket: `gercep-private`
4. Biarkan bucket **private**. File diunduh lewat route Laravel yang sudah mengecek izin user.

### 3.3 Deploy ke Render

1. Push repo ini ke GitHub.
2. Render → **New** → **Blueprint** → pilih repo. Render membaca `render.yaml`.
3. Isi environment variable yang diminta (`sync: false`):
   - `APP_URL` = `https://<nama-service>.onrender.com` (atau domain sendiri)
   - `APP_KEY` = hasil `php artisan key:generate --show` (jalankan lokal)
   - `DB_URL` = connection string Neon
   - `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET`, `R2_ENDPOINT`
   - `INITIAL_ADMIN_NAME`, `INITIAL_ADMIN_EMAIL`, `INITIAL_ADMIN_PASSWORD`
4. Deploy. Entrypoint otomatis:
   - membuat cache config/route/view,
   - menjalankan `php artisan migrate --force`,
   - membuat akun direktur pertama jika database masih kosong.
5. Buka `/up` untuk health check, lalu login dengan akun admin.
6. Setelah login pertama berhasil, **hapus `INITIAL_ADMIN_PASSWORD`** dari environment Render.

Catatan Render Free:

- Service tidur setelah ±15 menit tanpa request; request berikutnya memicu cold start.
- Free plan tidak punya persistent disk. Karena itu `PRIVATE_FILESYSTEM_DISK=r2` wajib.
- Kuota gratis dapat berubah; cek dashboard Render sebelum produksi.
- Kalau ingin mengurangi sleep, ping `/up` tiap 5 menit dari UptimeRobot/cron-job.org. Satu service free masih dalam 750 jam/bulan.

### 3.4 Domain + Cloudflare

1. Tambahkan custom domain di Render, lalu arahkan CNAME di Cloudflare ke hostname Render.
2. Aktifkan proxy Cloudflare (awan oranye).
3. SSL/TLS mode: **Full (strict)**.
4. Buat cache rule:
   - Bypass cache untuk HTML, `/login`, `/portal`, `/up`, dan semua route dinamis.
   - Cache `css/*`, `js/*`, `fonts/*` (Edge TTL beberapa jam).
5. Opsional: aktifkan **Cloudflare Access** untuk seluruh domain, dengan Google/OTP. Ini menambah lapisan login sebelum Laravel.

---

## 4. Opsi B — Oracle Cloud Always Free + Docker Compose

Cocok kalau ingin gratis permanen, tanpa sleep, dan data/file tetap di server sendiri.

Spesifikasi Always Free (bisa berubah, cek ulang):

- VM ARM Ampere A1: hingga 4 OCPU / 24 GB RAM.
- Block storage hingga 200 GB.
- Egress besar per bulan.
- Perlu kartu kredit untuk verifikasi; tidak ditagih selama tetap dalam batas free tier.

Langkah singkat:

1. Buat VM **Ubuntu 24.04** di Oracle Cloud (ARM atau AMD).
2. Buka port 80/443 di Security List **hanya jika** tidak memakai Cloudflare Tunnel.
3. Install Docker + Docker Compose.
4. Clone repo, lalu:
   ```bash
   cp .env.production.example .env.production
   # isi APP_KEY, APP_URL, DB_*, admin pertama
   docker compose --env-file .env.production up -d --build
   ```
5. Aplikasi berjalan di `http://IP-VM:8080`.
6. HTTPS, pilih salah satu:
   - **Cloudflare Tunnel** (tanpa buka port): buat tunnel di Cloudflare Zero Trust, salin token ke `CLOUDFLARE_TUNNEL_TOKEN`, lalu:
     ```bash
     docker compose --env-file .env.production --profile tunnel up -d
     ```
     Arahkan public hostname tunnel ke `http://app:80`.
   - **Caddy/Nginx + Let's Encrypt** di depan port 8080.
7. Backup:
   - MySQL: `mysqldump` harian ke R2.
   - File: volume `gercep-storage`; salin ke R2 dengan rclone.
   - Uji restore secara berkala.

Docker image yang sama dipakai di Render dan Oracle, jadi pindah host tidak perlu ubah kode.

---

## 5. Opsi C — Railway / Fly.io

- **Railway**: deploy dari Dockerfile, tambah MySQL/Postgres, pasang volume untuk upload. Ada kredit awal, lalu berbayar sekitar $5/bulan.
- **Fly.io**: Docker + volume + Postgres; bayar sesuai pemakaian, tidak benar-benar gratis untuk akun baru.

Cocok kalau prioritasnya kemudahan dan tidak masalah dengan biaya kecil.

---

## 5b. Opsi D — PC Windows sendiri + Tailscale Funnel

Cocok untuk demo atau operasional awal **tanpa kartu kredit dan tanpa domain**. Aplikasi berjalan di PC, lalu Tailscale Funnel memberi URL HTTPS publik yang stabil.

Prasyarat:

- PC menyala, tidak sleep, dan terhubung internet.
- PHP 8.4 + Composer. Di mesin ini: `D:\AKMAL\tools\php84\php.exe`.
- Tailscale terpasang dan sudah login.
- Database memakai SQLite persisten: `database\production.sqlite`.
- Upload privat memakai disk lokal: `storage\app\private`.

Langkah:

1. Salin `.env.production.example` menjadi `.env.production`, isi `APP_KEY` dan `INITIAL_ADMIN_*`.
2. Aktifkan Funnel sekali saja:
   ```powershell
   tailscale funnel --bg 8080
   ```
   Setujui permintaan enable Funnel di konsol Tailscale. URL publik akan berbentuk
   `https://<nama-pc>.<tailnet>.ts.net/`.
3. Jalankan aplikasi:
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\windows\start.ps1
   ```
4. Cek status:
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\windows\status.ps1
   ```
5. Hentikan:
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\windows\stop.ps1
   ```
6. Autostart saat login:
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\windows\install-autostart.ps1
   ```

Catatan penting:

- URL `*.ts.net` hanya hidup kalau PC menyala, tidak sleep, dan Tailscale terhubung.
- Funnel gratis dan tanpa kartu kredit, tetapi tunduk pada fair use Tailscale.
- Jangan bind server ke `0.0.0.0` tanpa tunnel. Script memakai `127.0.0.1:8080`.
- `SESSION_SECURE_COOKIE=true` membuat login lokal lewat `http://127.0.0.1:8080` tidak menyimpan cookie. Gunakan URL HTTPS Tailscale.
- Server publik wajib memakai `.env.production`. `start.ps1` mengunci `APP_ENV=production` untuk proses PHP, jadi cache yang terhapus tidak membuat server diam-diam pindah ke database lokal. Kalau `status.ps1` menampilkan peringatan config cache, jalankan ulang `start.ps1`.
- Data ada di `database\production.sqlite` dan `storage\app\private`; backup keduanya.
- Untuk domain sendiri dan uptime lebih serius, pindah ke Cloudflare named tunnel di VPS/Oracle.

---

## 6. Environment variable penting

| Variable | Nilai produksi | Keterangan |
|---|---|---|
| `APP_ENV` | `production` | Wajib |
| `APP_DEBUG` | `false` | Jangan pernah `true` di publik |
| `APP_KEY` | `base64:...` | `php artisan key:generate --show` |
| `APP_URL` | `https://domain` | Harus HTTPS |
| `DB_CONNECTION` | `pgsql` / `mysql` | Sesuai database |
| `DB_URL` | connection string | Untuk Neon/Supabase |
| `SESSION_DRIVER` | `database` | Jangan `file` di host ephemeral |
| `SESSION_SECURE_COOKIE` | `true` | HTTPS |
| `CACHE_STORE` | `database` | Jangan `file` |
| `QUEUE_CONNECTION` | `sync` | Belum ada worker queue |
| `PRIVATE_FILESYSTEM_DISK` | `local` / `r2` | `r2` untuk Render |
| `LOG_CHANNEL` | `stderr` | Log masuk ke dashboard host |
| `RUN_MIGRATIONS` | `true` | Entrypoint menjalankan migrate |
| `INITIAL_ADMIN_*` | diisi saat pertama | Hapus password setelah login |

Jangan commit `.env`, `.env.production`, atau kredensial R2/database.

---

## 7. Upload file: local vs R2

Kode memakai `config('filesystems.private_disk')`:

- `PRIVATE_FILESYSTEM_DISK=local` → `storage/app/private` (butuh disk persisten).
- `PRIVATE_FILESYSTEM_DISK=r2` → bucket R2 private (Render/Railway/Fly).
- `PRIVATE_FILESYSTEM_DISK=s3` → AWS S3 atau S3-compatible lain.

Yang disimpan: dokumen proyek (`project-documents/...`) dan bukti komisi (`commission-proofs/...`). Keduanya diunduh lewat route yang mengecek izin, bukan URL publik.

Memindahkan file lama ke R2 (opsional):

```bash
# contoh konfigurasi rclone: ~/.config/rclone/rclone.conf
[r2]
type = s3
provider = Cloudflare
access_key_id = ...
secret_access_key = ...
endpoint = https://<account-id>.r2.cloudflarestorage.com
region = auto
```

```bash
rclone copy storage/app/private r2:gercep-private --progress
```

Lalu set `PRIVATE_FILESYSTEM_DISK=r2` dan deploy ulang.

---

## 8. Database: fresh vs migrasi data lama

Untuk produksi baru:

```bash
php artisan migrate --force
php artisan gercep:create-director --if-empty \
  --name="Direktur" --email="direktur@domain" --password="password-kuat"
```

**Jangan jalankan `php artisan db:seed` di produksi.** `DemoSeeder` membuat akun demo dengan password `password`.

Kalau ingin memindahkan data SQLite lokal ke Postgres/MySQL:

1. Backup dulu `database/database.sqlite`.
2. Deploy aplikasi baru dengan database kosong.
3. Ekspor/impor per tabel dengan alat konversi (misalnya `pgloader` untuk Postgres) atau tulis command satu kali.
4. Cocokkan ID, foreign key, dan file upload.
5. Uji di staging sebelum mengganti produksi.

Untuk data demo saat ini, lebih aman mulai fresh dan input ulang.

---

## 9. Backup & pemulihan

- **Neon**: aktifkan point-in-time restore; cek retensi sesuai plan.
- **MySQL/Oracle**: `mysqldump` harian ke R2 + retensi 7-30 hari.
- **R2**: aktifkan object versioning/lifecycle jika tersedia.
- **Uji restore** minimal sekali sebelum go-live.

Contoh cron backup MySQL:

```bash
0 2 * * * docker exec gercep-db-1 sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" gercep' | gzip > /backup/gercep-$(date +\%F).sql.gz
```

Untuk PC Windows (SQLite + upload lokal):

```powershell
powershell -ExecutionPolicy Bypass -File scripts\windows\backup.ps1
```

Script memakai `VACUUM INTO` agar database konsisten, menyalin `storage\app\private`, lalu membuat ZIP di `D:\AKMAL\gercep\backups` dengan retensi 14 hari. Simpan ZIP ke drive lain atau cloud pribadi; jangan hanya di PC yang sama.

---

## 10. Checklist go-live

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `APP_KEY` terisi dan disimpan aman
- [ ] HTTPS aktif, cookie secure, HSTS
- [ ] Database produksi terpisah dari lokal
- [ ] Migrasi berhasil, akun admin pertama bisa login
- [ ] `INITIAL_ADMIN_PASSWORD` dihapus setelah login
- [ ] Upload dokumen & bukti komisi diuji (simpan, unduh, hapus)
- [ ] File upload bertahan setelah restart/redeploy
- [ ] Backup database + file terjadwal
- [ ] (PC Windows) Tailscale Funnel aktif dan URL `*.ts.net` bisa dibuka
- [ ] (PC Windows) Scheduled task autostart dan backup sudah diuji
- [ ] Cloudflare Access / rate limit dipertimbangkan
- [ ] Login Google diuji jika dipakai (redirect URI `https://domain/auth/google/callback`)
- [ ] Health check `/up` hijau
- [ ] Log error terbaca di dashboard host

---

## 11. Troubleshooting singkat

| Gejala | Penyebab umum |
|---|---|
| 500 setelah deploy | `APP_KEY` kosong, permission `storage/`, atau migrasi gagal |
| 502 dari Render | Container belum listen di `PORT`; entrypoint sudah menyesuaikan Apache |
| Redirect loop HTTPS | Cloudflare SSL mode bukan Full (strict), atau `APP_URL` masih http |
| Upload hilang setelah restart | `PRIVATE_FILESYSTEM_DISK` masih `local` di host tanpa disk |
| Session logout terus | `SESSION_DRIVER=file` di filesystem ephemeral |
| Gambar/CSS 404 | `public/css/app.css` belum di-build; jalankan `npm run build` sebelum commit/deploy |
| Database connection refused | `DB_URL` salah, IP allowlist, atau SSL mode |
| Render tidur | Free plan; ping `/up` atau pindah ke Oracle VM |

---

## 12. Perintah build yang dipakai

```bash
npm run build                     # Tailwind ke public/css/app.css
php artisan test                  # pastikan test lulus
docker build -t gercep:local .    # image produksi
docker compose --env-file .env.production up -d --build
```

`public/css/app.css` di-commit ke repo karena Docker image memakai hasil build tersebut. Selalu jalankan `npm run build` setelah mengubah class Tailwind.
