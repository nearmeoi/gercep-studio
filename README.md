# Gercep Studio

Aplikasi web ringan untuk tim kecil: **Client Tracker**, **Relasi & Referral**, dan **Project Management** dalam satu login, plus **halaman progres proyek publik** yang bisa dibagikan ke klien tanpa perlu akun.

Dibangun dengan Laravel 12, Blade, Tailwind CSS, dan Alpine.js. Font **Plus Jakarta Sans** dibundel lokal agar tidak bergantung pada Google Fonts saat runtime. Tidak memerlukan Node.js di server produksi — CSS dan JavaScript sudah dikompilasi ke folder `public/`. Cocok untuk cPanel / shared hosting dengan Apache, PHP, dan MySQL.

---

## Daftar isi

1. [Fitur](#fitur)
2. [Akun demo](#akun-demo)
3. [Menjalankan di lokal](#menjalankan-di-lokal)
4. [Environment variables](#environment-variables)
6. [Deploy](#deploy)
7. [Peran & hak akses](#peran--hak-akses)
8. [Halaman publik](#halaman-publik)
9. [Asumsi & aturan bisnis](#asumsi--aturan-bisnis)
10. [Verifikasi](#verifikasi)
11. [Struktur proyek](#struktur-proyek)

---

## Fitur

### Portal & Dashboard
- **Portal** (`/portal`) adalah halaman pertama setelah login: satu kartu per modul yang boleh dibuka, dengan keadaan terkininya.
- **Dashboard** (`/ringkasan`) untuk direktur: laba, saldo, uang masuk dan keluar 6 bulan, kondisi proyek, penjualan, serta beban kerja tim.

### Modul 1 — Client Tracker
- Data klien cukup nama; sisanya bisa menyusul. Dikelompokkan otomatis menjadi **Calon klien**, **Klien aktif**, dan **Klien lama** (termasuk yang dulu dibantu tapi proyeknya tidak tercatat).
- Satu klien boleh punya banyak proyek dan banyak **calon proyek** sekaligus.
- **Ketertarikan** sekali ketuk (Sangat tertarik, Tertarik, Masih ragu, Tidak tertarik), tampil di daftar klien dan Dashboard.
- Riwayat obrolan lengkap dengan siapa yang mencatat. "Terakhir dihubungi" hanya menghitung kontak oleh orang, bukan catatan otomatis penawaran.
- **Aksi massal** lewat tombol **Pilih** di daftar Klien, Relasi, dan Penawaran. Aturannya sama dengan aksi satuan; baris yang tidak memenuhi syarat dilewati dan disebutkan alasannya.
- Pencarian dan filter berdasarkan kelompok, ketertarikan, sumber, serta follow-up terlambat.
- Follow-up terlambat tampil di Beranda, sidebar, dan lonceng notifikasi.
- Khusus referral: direferensikan oleh, penerima komisi, tarif komisi (default 10%), status komisi, dan nilai proyek. Nominal komisi dihitung otomatis.
- Detail klien menampilkan riwayat follow-up dan proyek yang terhubung.

### Modul 1b — Relasi & Referral
- Database relasi jaringan: nama, panggilan, perusahaan, jabatan, industri, WhatsApp, email/LinkedIn, sumber kenal, kategori, tingkat kedekatan, kebutuhan, dan catatan personal.
- Kode relasi otomatis (`REL-001`) dan kode referral otomatis (`REF-2026-001`) untuk klien referral.
- Timeline interaksi per relasi: tanggal, bentuk interaksi, ringkasan, dan jadwal follow-up berikutnya.
- Halaman **Komisi referral**: nilai kontrak, nominal komisi, status klien, status komisi, tanggal dibayar, dan bukti pembayaran.
- Ekspor/impor CSV relasi, ekspor CSV komisi referral, dan slip komisi siap cetak/PDF.
- Klien referral dapat ditautkan ke relasi; nama perujuk dan penerima komisi terisi otomatis.
- Hapus relasi hanya untuk Direktur/Admin dan ditolak selama masih ada klien yang terhubung.

### Modul 2 — Project Management
- CRUD proyek: nama, klien, deskripsi, tujuan, ruang lingkup, di luar ruang lingkup, tanggal mulai, deadline, status (`Berjalan`, `Selesai`, `Tertunda`).
- Tugas per proyek: judul, fase, PIC, status (`Belum`, `Berjalan`, `Ditinjau`, `Done`, `Terhambat`), tenggat, dan waktu selesai.
- Fase berurutan: **Analisis Kebutuhan → Desain → Development → Pengujian → Deployment/Serah Terima**.
- Progres proyek dihitung otomatis: `tugas Done / total tugas × 100%`, ditampilkan dengan progress bar dan progress ring.
- Halaman proyek punya lima tab: **Tugas** (daftar, papan, kalender), **Laporan**, **Dokumen**, **Tim**, dan **Keuangan**.
- Arsip proyek: admin dapat mengarsipkan proyek; proyek yang punya transaksi keuangan tidak dapat dihapus.
- Papan tugas: tarik kartu antar kolom **Belum → Berjalan → Ditinjau → Selesai**; status dan progres proyek tersimpan otomatis. Di layar kecil, gunakan dropdown status pada kartu.
- Laporan mingguan otomatis: **Selesai minggu ini**, **Sedang dikerjakan**, **Terhambat**, **Rencana minggu depan** — tanpa menulis manual. Bisa dicetak / disimpan sebagai PDF lewat dialog print browser.
- **Tahap & termin**: tiap tahap bisa punya nominal. Alurnya selesai → klien setuju (dari halaman publik atau dicatat tim) → tagihan dibuat.
- Revisi klien: daftar revisi bernomor dengan status (`Diajukan`, `Diproses`, `Selesai`, `Ditolak`). Tim dapat memperbarui status dan mengisi catatan respons internal dari halaman proyek; catatan respons tidak pernah tampil di halaman publik.

### Penawaran
- Satu penawaran = satu calon proyek, bernomor `PNW-2026-001`, dengan empat langkah: **Harga → RAB → Kirim → Proyek**.
- **RAB** (bayaran tiap anggota tim dan biaya lain) dikunci tim keuangan sebelum penawaran bisa dikirim. Bila staf mengubah harga, RAB perlu dikunci ulang. Isi RAB tidak tampil ke staf maupun klien.
- **SPK** `SPK-2026-001` terbit otomatis untuk tiap anggota tim di RAB begitu klien setuju dan RAB terkunci. Anggota hanya bisa membuka SPK miliknya; tim keuangan dan direktur melihat semuanya.
- Saat klien setuju, proyek dibuat otomatis dengan nilai kontrak dan anggota tim dari RAB. Peran tiap anggota di RAB ikut ke tim proyek dan SPK. Tab Keuangan proyek membandingkan RAB dengan uang yang sudah keluar.

### Modul 3 — Keuangan (tim keuangan)
- **Rekening & kas**: saldo per rekening dan pindah dana.
- **Tagihan klien** `INV-2026-001`: draf, terkirim, bayar sebagian, lunas, dan halaman cetak.
- **Kwitansi** `KWT-2026-001` siap cetak untuk setiap dana masuk, lengkap dengan terbilang.
- **Dokumen proyek** otomatis memuat SPK, penawaran, invoice, kwitansi, bukti pembayaran, nota pengajuan biaya, dan kontrak proyek itu, digabung dengan berkas unggahan. Surat bernominal hanya tampil untuk yang berhak.
- **Tagihan vendor & biaya rutin**: biaya bulanan/tahunan membuat tagihannya sendiri 7 hari sebelum jatuh tempo.
- **Pengajuan biaya**: semua anggota bisa mengajukan penggantian dengan foto nota; tim keuangan menyetujui dan membayar.
- **Penggajian**: gaji tetap, bonus, potongan, pembayaran sekaligus, dan slip gaji pribadi di Profil.
- **Laporan**: laba rugi bulanan, arus kas per rekening (CSV dan cetak), serta anggaran dibanding realisasi.

### Modul 4 — Perusahaan
- **Absensi** satu ketuk (kantor/remote) dari Beranda, status tim hari ini, dan rekap bulanan untuk admin.
- **Cuti & izin** dengan jatah tahunan, hitungan hari kerja, dan persetujuan admin.
- **Inventaris** `INVT-001`: pemegang, kondisi, dan riwayat serah terima.
- **Kontrak** `KTR-2026-001` klien, vendor, dan karyawan; diingatkan 30 hari sebelum berakhir.
- **Perjanjian klien** terbit otomatis bersama SPK: lingkup, nilai, jangka waktu, hak dan kewajiban, serta tanda tangan kedua pihak di atas meterai. Contoh pasal diatur di Pengaturan perusahaan dan bisa diubah per kontrak. Unggah foto atau PDF yang sudah ditandatangani di halaman kontraknya, statusnya berubah menjadi Sudah ditandatangani.
- **Tugas proyek** diurutkan dengan ditarik (atau panah atas/bawah), termasuk ke fase lain. Tombol Pilih mengubah status, penanggung jawab, dan tenggat banyak tugas sekaligus; daftar proyek juga punya aksi massal.
- Tombol **Tandai selesai** di kepala proyek menutup proyek, dan bisa dibuka lagi kapan saja.
- **Pengguna** dan **Pengaturan perusahaan** untuk admin.

### Pencarian global
- Kotak **Cari** di menu kiri (ikon kaca pembesar di ponsel) atau pintasan `Ctrl K` / `⌘ K`.
- Mengindeks menu dan aksi aplikasi, proyek, klien, relasi, penawaran, tagihan, inventaris, kontrak, tugas, tahap, revisi, dokumen, dan pengguna sesuai hak akses.
- Hasil pengguna dan menu manajemen akses hanya muncul untuk Direktur/Admin; Direktur tidak dapat menemukan akun Superadmin.
- Pencarian dijalankan di server dengan debounce, dibatasi per menit, dan URL hasil tetap mengikuti policy akses aplikasi.

### Favorit halaman
- Ketuk nama Anda di kiri bawah (di ponsel lewat **Menu**), lalu pilih **simpan ke favorit** untuk menyimpan halaman yang sedang dibuka.
- Favorit tampil di bagian **Favorit** menu kiri dan menu ponsel, sehingga halaman yang sering dibuka bisa diakses satu klik tanpa mencari.
- Hapus favorit lewat ikon **×** pada baris favorit. Favorit bersifat per akun, maksimal 20 halaman.
- Hanya alamat internal aplikasi yang diterima; URL eksternal ditolak.

### Halaman publik
- URL `/p/{token}` dengan token acak 48 karakter, hanya-baca, tanpa login.
- Bisa diaktifkan / dinonaktifkan per proyek. Menonaktifkan langsung memblokir akses.
- Menampilkan nama proyek, deskripsi, tujuan, ruang lingkup, progres, timeline, tahap, daftar tugas (judul/fase/PIC/status), laporan mingguan, dan waktu pembaruan terakhir.
- Bagian **Revisi** memungkinkan klien mengirim permintaan perubahan (judul, deskripsi, terkait task/fase) langsung dari halaman publik. Pengiriman dibatasi 10 permintaan per menit per alamat IP.
- Tidak pernah menampilkan harga, komisi, catatan internal, data klien, follow-up, kontak staf, atau catatan respons internal revisi.

---

## Akun demo

Seeder membuat data contoh: 1 superadmin, 1 direktur, 1 staf keuangan, 2 staff, 3 klien (1 referral 10%), dan 2 proyek (1 berjalan dengan tugas di semua fase, 1 selesai), ditambah contoh rekening, tagihan, gaji, absensi, inventaris, dan kontrak.

| Kode Karyawan | Nama | Role | Password |
|---|---|---|---|
| `SUP-001` | Raka Pratama | Superadmin | `password` |
| `DIR-001` | Rizky Pratama | Direktur/Admin | `password` |
| `KEU-001` | Maya Lestari | Staf Keuangan | `password` |
| `KRY-001` | Salsabila Putri | Staff | `password` |
| `KRY-002` | Bagas Nugroho | Staff | `password` |

> Login utama memakai **Kode Karyawan**, bukan email. Email hanya untuk kontak.

---

## Menjalankan di lokal

### Prasyarat
- PHP **8.4+** dengan ekstensi `pdo`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `curl`.
- Composer 2.
- MySQL/MariaDB **atau** SQLite untuk percobaan cepat.
- Node.js 18+ **hanya** jika ingin mengubah CSS/JS. Build terbaru sudah tersedia di `public/css/app.css` dan `public/js/alpine.min.js`.

### Langkah

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

**Opsi A — SQLite (paling cepat):**

```bash
# Windows (PowerShell)
New-Item database/database.sqlite -ItemType File -Force

# macOS/Linux
touch database/database.sqlite
```

Ubah `.env`:

```dotenv
DB_CONNECTION=sqlite
# DB_DATABASE boleh dikosongkan; Laravel memakai database/database.sqlite
```

**Opsi B — MySQL:**

Buat database `gercep`, lalu sesuaikan:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gercep
DB_USERNAME=root
DB_PASSWORD=
```

**Migrasi + data demo:**

```bash
php artisan migrate --seed
```

**Jalankan server:**

```bash
php artisan serve
```

Buka `http://127.0.0.1:8000`, login dengan `DIR-001` / `password`.

### Aset frontend

Aset sudah dikomit. Jika mengubah `resources/css/app.css` atau class Tailwind baru di Blade:

```bash
npm install
npm run build
```

Untuk pengembangan CSS otomatis: `npm run dev`.

### Menjalankan tes

```bash
php artisan test
```

Tes memakai SQLite in-memory (lihat `phpunit.xml`) dan tidak menyentuh database lokal.

---

## Environment variables

| Variabel | Keterangan |
|---|---|
| `APP_NAME` | Nama aplikasi, default `Gercep`. |
| `APP_ENV` | `local` saat pengembangan, `production` di server. |
| `APP_KEY` | Wajib, hasil `php artisan key:generate`. |
| `APP_DEBUG` | `true` hanya di lokal. **Wajib `false` di produksi.** |
| `APP_URL` | URL lengkap aplikasi, mis. `https://gercep.domainanda.com`. |
| `APP_TIMEZONE` | Default `Asia/Jakarta`. |
| `APP_LOCALE` | Default `id`. |
| `DB_*` | Koneksi MySQL produksi. |
| `SESSION_DRIVER` | `database` (disarankan) atau `file`. |
| `CACHE_STORE` | `database` atau `file`. |
| `QUEUE_CONNECTION` | `database`; aplikasi ini tidak memakai job antrean, jadi tidak wajib ada worker. |

---


## Deploy

Panduan lengkap untuk **PC Windows + Tailscale Funnel**, **Render Free + Neon + Cloudflare R2**, **Oracle Cloud Always Free + Docker Compose**, perbandingan Cloudflare/Vercel, backup, dan checklist go-live ada di **[DEPLOYMENT.md](DEPLOYMENT.md)**.

Ringkasnya:

- Laravel **tidak bisa** dijalankan langsung di Cloudflare Pages/Workers atau Vercel. Keduanya hanya cocok untuk aset statis/frontend; aplikasi PHP tetap butuh host seperti Render, Railway, Fly.io, VPS, atau cPanel.
- Cloudflare berguna untuk DNS/SSL/CDN, **Cloudflare Tunnel**, **R2** (dokumen privat), dan **Access**.
- Host tanpa disk persisten (Render/Railway/Fly) wajib memakai `PRIVATE_FILESYSTEM_DISK=r2` atau `s3`.
- Host cloud produksi memakai PostgreSQL/MySQL. Opsi **PC Windows sendiri** memakai SQLite persisten (`database/production.sqlite`) dan disk lokal untuk upload; lihat bagian 5b di DEPLOYMENT.md.

Bagian berikut khusus **shared hosting / cPanel**.

### 1. Upload & dependency
Upload repo ke server (mis. `/home/user/gercep`), lalu:

```bash
composer install --no-dev --optimize-autoloader
```

Jika Composer tidak tersedia di cPanel, jalankan `composer install --no-dev` di lokal lalu upload folder `vendor/`.

### 2. Arahkan document root ke `public/` (disarankan)

Di cPanel → **Domains** → **Document Root**, ubah menjadi:

```
/home/user/gercep/public
```

Ini praktik paling aman: hanya isi `public/` yang dapat diakses dari web.

### 3. Jika document root tidak bisa diubah

Upload seluruh proyek ke `public_html`. File `.htaccess` di root proyek akan meneruskan permintaan ke `public/` (memerlukan `mod_rewrite` aktif). Cara ini berfungsi, tetapi mengarahkan document root ke `public/` tetap lebih aman.

Alternatif lanjutan: taruh aplikasi di luar `public_html`, salin isi `public/` ke `public_html`, lalu sesuaikan path di `public_html/index.php`:

```php
require __DIR__.'/../gercep/vendor/autoload.php';
$app = require_once __DIR__.'/../gercep/bootstrap/app.php';
```

### 4. Konfigurasi `.env` produksi

```dotenv
APP_NAME=Gercep
APP_ENV=production
APP_KEY=base64:...
APP_DEBUG=false
APP_URL=https://domainanda.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=nama_user
DB_PASSWORD=password_database

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

```

### 5. Migrasi & akun direktur pertama

```bash
php artisan migrate --force
php artisan gercep:create-director
```

Perintah interaktif tersebut meminta kode karyawan, nama, email, dan password. Untuk non-interaktif:

```bash
php artisan gercep:create-director \
  --code=DIR-001 \
  --name="Nama Direktur" \
  --email=direktur@domainanda.com \
  --password="password-yang-kuat"
```

Sebelum memperbarui aplikasi yang sudah berisi data, **cadangkan database lebih dulu**, lalu jalankan `php artisan migrate --force`.

> Jangan jalankan `db:seed` di produksi kecuali memang ingin data demo. `DemoSeeder` membuat akun dengan password `password`.

### 6. Permission

Pastikan folder berikut dapat ditulis oleh user web server (biasanya `775` atau `755` tergantung konfigurasi hosting):

```
storage/
bootstrap/cache/
```

### 7. Optimasi

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Jika mengubah `.env` setelah `config:cache`, jalankan `php artisan config:clear` lalu cache ulang.

### 8. Queue & cron (opsional)

Tagihan dari biaya rutin dibuat setiap hari pukul 06.00 bila penjadwal Laravel aktif:

```
* * * * * cd /home/user/gercep && php artisan schedule:run >> /dev/null 2>&1
```

Tanpa cron pun tagihan tetap dibuat saat tim keuangan membuka modul Keuangan.

Aplikasi ini tidak membuat job antrean, jadi worker tidak wajib. Jika nanti menambahkan job/email antrean, tambahkan cron cPanel setiap menit:

```
* * * * * cd /home/user/gercep && php artisan queue:work --stop-when-empty >> /dev/null 2>&1
```

### 9. HTTPS

Aktifkan AutoSSL / Let's Encrypt di cPanel, lalu set `APP_URL` ke `https://...`. Setelah HTTPS aktif, cookie sesi otomatis aman karena Laravel mengikuti `APP_URL` dan konfigurasi `SESSION_SECURE_COOKIE`.

---

## Peran & hak akses

| Aksi | Superadmin | Direktur/Admin | Staff |
|---|---|---|---|
| Login dengan Kode Karyawan | ✅ | ✅ | ✅ |
| Lihat Beranda, klien, proyek | ✅ | ✅ | ✅ |
| Buat / edit klien, follow-up, proyek, tugas, tahap | ✅ | ✅ | ✅ |
| Hapus klien / proyek / tugas | ✅ | ✅ | ❌ |
| Kelola pengguna, kode karyawan, role, reset password | ✅ | ✅ | ❌ |
| Kelola akun Superadmin (buat, ubah role, reset, nonaktifkan) | ✅ | ❌ | ❌ |
| Aktifkan / nonaktifkan halaman publik | ✅ | ✅ | ✅ |

Role **Staf Keuangan** punya hak Staff, ditambah modul Keuangan, Komisi referral, Kontrak, dan kelola Inventaris. Role ini tidak bisa mengelola pengguna, menyetujui cuti, atau membatalkan gaji yang sudah dibayar.

### Hak akses per orang

Peran hanya menentukan akses awal. Superadmin dan Direktur bisa membuka atau menutup setiap modul per orang di **Perusahaan → Tim & pengaturan → Hak akses** (`/hak-akses`); perubahan langsung berlaku.

- Superadmin dan Direktur selalu punya akses penuh dan tidak bisa dikunci.
- Modul yang ditutup hilang dari portal, menu, dan pencarian, dan alamatnya ditolak server (403).
- **Keuangan** membuka semua nominal, termasuk gaji. **Proyek** tetap terbatas pada proyek yang diikuti.
- **Dashboard** (`/ringkasan`) awalnya hanya untuk Superadmin dan Direktur; angka uangnya butuh akses Keuangan.
- Mengganti peran seseorang mengembalikan aksesnya ke bawaan peran baru.
- Modul, akses bawaan, dan aturan rute ada di `config/access.php`. Rute internal baru wajib didaftarkan di sana; yang belum terdaftar ditolak.

Aturan tambahan:
- Pengajuan biaya sendiri harus diputuskan orang lain, kecuali oleh admin.
- Slip gaji hanya bisa dibuka pemiliknya dan tim keuangan.
- Alasan cuti hanya terlihat oleh pengaju dan admin; anggota lain hanya melihat “Tidak masuk”.
- Tidak ada pendaftaran mandiri.
- Setiap pengguna dapat mengganti password sendiri lewat menu **Profil & password**. Tidak ada fitur lupa password; admin mereset password lewat menu **Pengguna**.
- Superadmin memiliki semua hak Direktur/Admin, ditambah hak eksklusif atas akun Superadmin.
- Direktur/Admin tidak dapat melihat, mengubah, mereset, atau menonaktifkan akun Superadmin.
- Superadmin tidak dapat menurunkan role atau menonaktifkan akunnya sendiri.
- Minimal satu akun Direktur/Admin aktif dan satu akun Superadmin aktif harus tetap ada.
- Klien yang masih memiliki proyek tidak dapat dihapus (relasi `restrictOnDelete`).

---

## Halaman publik

- URL: `https://domainanda.com/p/{token}`.
- Token dibuat otomatis saat proyek dibuat (48 karakter alfanumerik acak) dan dapat diregenerasi dari halaman proyek.
- Default: **nonaktif**. Aktifkan lewat panel “Tautan publik” di halaman detail proyek.
- Menonaktifkan tautan langsung memblokir akses (respons 404, `Cache-Control: no-store`).
- Tidak memerlukan login dan tidak dapat diubah pengunjung.
- Data yang dikirim ke view publik dibentuk eksplisit (allow-list), bukan mengirim model proyek/klien secara utuh.

Data yang **tidak pernah** tampil di halaman publik:
- Nama/ perusahaan/ WhatsApp/ email klien.
- Harga proyek, nilai proyek, komisi, penerima komisi.
- Catatan internal klien, `out_of_scope`.
- Catatan respons internal revisi.
- Riwayat follow-up.
- Email/telepon staf.
- Proyek atau klien lain.

---

## Asumsi & aturan bisnis

1. **Progres otomatis** dihitung dari jumlah tugas berstatus `Done` dibagi total tugas. Proyek tanpa tugas bernilai 0%. Perubahan status tugas langsung memperbarui progres proyek.
2. **Laporan mingguan** dibuat otomatis dari status dan tanggal tugas:
   - *Selesai minggu ini*: tugas `Done` dengan `completed_at` di minggu terpilih.
   - *Sedang dikerjakan*: tugas `Berjalan` dan `Ditinjau`.
   - *Terhambat*: tugas `Terhambat`.
   - *Rencana minggu depan*: tugas dengan tenggat di minggu berikutnya.
   - Jika tidak ada tugas bertenggat minggu depan, sistem menampilkan tugas tertunda terdekat sebagai fallback dan memberi catatan pada laporan.
3. **Follow-up** memperbarui ketertarikan dan `next_follow_up_date` klien. Status klien dihitung otomatis dari follow-up, penawaran, dan proyek; tidak diisi manual.
4. **Komisi referral** dihitung per proyek: `nilai_kontrak × commission_rate / 100`, default tarif 10%. Selama klien belum punya proyek bernilai kontrak, `project_value` dipakai sebagai perkiraan. Bila ada proyek baru setelah komisi dilunasi, selisihnya tampil sebagai kurang bayar. Nominal komisi hanya tampil di halaman internal.
5. **Tahap & termin** memakai tabel `milestones`. Nominalnya tidak pernah tampil di halaman publik.
6. **Hapus data** hanya untuk Superadmin/Direktur/Admin. Proyek yang dihapus akan menghapus tugas dan tahap terkait (cascade). Proyek yang memiliki transaksi keuangan hanya bisa diarsipkan. Klien yang masih punya proyek tidak bisa dihapus.
7. **Zona waktu** aplikasi `Asia/Jakarta`; tanggal ditampilkan dalam format Indonesia.
8. **Login** hanya memakai kode karyawan. Email tidak dapat dipakai sebagai identifier login.
9. **Login** hanya memakai kode karyawan dan password. Kolom `google_id` lama dibiarkan di database, tetapi tidak dipakai.
10. **Aset** dikomit ke repo agar server produksi tidak perlu Node.js.
11. **Revisi** dibuat dengan nomor urut per proyek. Klien hanya dapat mengirim revisi selama tautan publik aktif; pembaruan status dan catatan respons dilakukan oleh tim dari halaman internal proyek.
12. **Laporan keuangan berbasis kas**: dihitung saat uang masuk atau keluar. Cadangan, pindah dana, dan kategori “di luar laba rugi” tidak dihitung. PPN dan pajak penghasilan belum dihitung otomatis.
13. **Komisi referral** mengurangi saldo bila “Dibayar dari” dipilih saat komisi ditandai dibayar; laba proyek tidak memotongnya dua kali.
14. **Cuti** menghitung Senin–Jumat. Libur nasional belum dikurangi otomatis.

---

## Verifikasi

### Otomatis

```bash
php artisan test
```

Mencakup 241 tes: alur penjualan dan RAB, urutan tugas, status proyek, tanda tangan kontrak, SPK, perjanjian klien, aksi massal, dokumen proyek dan kwitansi, hak akses per modul, portal, dashboard direktur, tagihan, rekening, penggajian, laporan, absensi, cuti, inventaris, kontrak, autentikasi (kode karyawan, email tidak bisa login, akun nonaktif, rate limit), CRUD klien, komisi referral, follow-up, filter, hak hapus, pembuatan proyek, validasi tanggal, progres otomatis, laporan mingguan, tautan publik, isolasi data publik, pengiriman revisi publik, pembaruan status revisi internal, manajemen pengguna, pencarian global, favorit halaman, tur singkat, arsip proyek, ganti password, pembaruan status Kanban, modul Relasi & Referral, serta bootstrap admin/deployment.

### Manual

1. Buka `/login` — logo Gercep, lalu form kode karyawan dan password.
2. Masukkan password yang salah — pesan kesalahan tampil dan kode karyawan tetap terisi.
3. Login `DIR-001` / `password` — portal tampil; buka **Dashboard** dan **Hak akses**.
4. Tambah klien baru dengan calon proyek, catat hasil obrolan, isi harga, kunci RAB sebagai `KEU-001`, tandai terkirim, lalu pilih **Setuju, mulai proyek**.
5. Di proyek yang terbentuk, tambah tugas di beberapa fase, ubah status tugas menjadi `Done` — progress bar dan persentase berubah otomatis.
6. Buka tab **Laporan** — bagian terisi otomatis; tombol cetak menyembunyikan navigasi aplikasi.
7. Aktifkan tautan publik di halaman proyek, buka `/p/{token}` di jendela incognito — data internal tidak terlihat.
8. Kirim revisi dari formulir publik, lalu buka halaman proyek internal — revisi baru tampil. Ubah status dan isi catatan respons; pastikan catatan tersebut tidak muncul di halaman publik.
9. Nonaktifkan tautan — halaman publik langsung 404 dan pengiriman revisi ditolak.
10. Login sebagai staff (`KRY-001`) — menu **Pengguna** tidak muncul dan akses langsung ke `/users` menghasilkan 403.
11. Buka halaman proyek, ketuk nama Anda lalu simpan ke favorit — halaman muncul di bagian **Favorit** sidebar. Klik favorit tersebut untuk kembali ke halaman tanpa mencari, lalu hapus lewat ikon **×**.

---

## Struktur proyek

```
app/
  Console/Commands/       # gercep:create-director, gercep:recurring-bills
  Http/Controllers/       # Auth, Dashboard, Client, Project, Task, User, PublicProject, Finance/, Company/
  Http/Middleware/        # SecurityHeaders
  Http/Requests/          # Validasi form
  Models/                 # User, Client, FollowUp, Project, Task, Milestone, Invoice, Bill, Contract, dll.
  Policies/               # UserPolicy, ClientPolicy, ProjectPolicy, TaskPolicy
  Services/               # WeeklyReportService, FinanceService, PayrollService, FinanceReportService
database/
  factories/              # Data uji
  migrations/             # Skema MySQL/SQLite
  seeders/                # DemoSeeder, DemoOperationsSeeder
lang/id/                  # Pesan validasi & auth Bahasa Indonesia
public/
  css/app.css             # Tailwind hasil build (dikomit)
  js/alpine.min.js        # Alpine.js (dikomit)
  fonts/                  # Plus Jakarta Sans (dikomit)
resources/
  css/app.css             # Sumber Tailwind
  views/                  # Blade: layouts, components, clients, projects, users, public
routes/web.php            # Semua route internal + publik
```

---

## Keamanan

- Semua halaman internal memakai middleware `auth`.
- Password di-hash dengan bcrypt.
- CSRF protection aktif untuk seluruh form POST/PUT/PATCH/DELETE.
- Escape output Blade (`{{ }}`) mencegah XSS.
- Otorisasi terpusat lewat policy (role Direktur vs Staff).
- Token publik 48 karakter acak, hanya bisa diakses jika `public_enabled = true`.
- Rate limit login: 5 percobaan per menit per kode + IP.
- Akun nonaktif tidak dapat login.
- Security header: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`.
- Halaman publik mengirim `Cache-Control: no-store` agar perubahan langsung terlihat dan tidak tersimpan di cache publik.

---

Dibuat untuk kebutuhan internal tim kecil. Silakan sesuaikan warna, logo, dan teks pada `resources/views/components/` dan `tailwind.config.js`.
