# Briefing Proyek — Gercep Studio

> Dokumen ini ditujukan untuk AI atau developer lain yang akan melanjutkan pekerjaan.
> Status: 8 Desember 2026 · working tree belum di-commit.

---

## 1. Ringkasan produk

**Gercep Studio** adalah aplikasi web internal untuk tim kecil yang menggabungkan:

- **Client Tracker** — pencatatan klien, follow-up, status, dan komisi referral.
- **Project Management** — proyek, tugas per fase, milestone, revisi klien, dan laporan mingguan.
- **Halaman progres publik** — tautan read-only yang bisa dibagikan ke klien tanpa login.
- **Manajemen pengguna** — khusus Direktur/Admin.

Aplikasi dipakai sebagai tool operasional harian, bukan SaaS publik. Fokusnya kecepatan input, keterbacaan data, dan tampilan yang rapi di desktop maupun mobile.

---

## 2. Stack & arsitektur

- **Backend:** Laravel 12, PHP 8.2+
- **Frontend:** Blade + Alpine.js + Tailwind CSS 3.4 (CSS sudah dikompilasi ke `public/css/app.css`)
- **Database:** MySQL/MariaDB, atau SQLite untuk lokal
- **Font:** Plus Jakarta Sans, dibundel lokal
- **Tanpa** Vite/Node di server produksi, tanpa realtime, tanpa queue worker
- **Login:** kode karyawan + password; login Google opsional (hanya untuk email terdaftar)
- **Keamanan:** policy untuk client, project, task, dan user; halaman publik memakai token acak 48 karakter

---

## 3. Modul & perilaku utama

### Dashboard
- Follow-up terlambat, proyek aktif, KPI lead/negosiasi/deal/terlambat.
- Daftar follow-up hari ini dan ringkasan progres proyek.

### Client Tracker
- CRUD klien: nama, perusahaan, WhatsApp, email, kebutuhan, sumber (`Direct`/`Referral`), status (`Baru`, `Dihubungi`, `Negosiasi`, `Deal`, `Gagal`).
- Timeline follow-up: tanggal, catatan, next follow-up, status.
- Filter status/sumber, pencarian, dan filter follow-up terlambat.
- Referral: pereferensi, penerima komisi, tarif default 10%, status komisi, nilai proyek; nominal dihitung otomatis.
- Detail klien menampilkan riwayat follow-up dan proyek terkait.

### Project Management
- CRUD proyek: klien, deskripsi, tujuan, ruang lingkup, out-of-scope, tanggal mulai, deadline, status (`Berjalan`, `Selesai`, `Tertunda`).
- Tugas per fase: `Analisis Kebutuhan → Desain → Development → Pengujian → Deployment/Serah Terima`.
- Progres otomatis: `tugas Done / total tugas × 100%`.
- Tampilan mingguan dan laporan mingguan otomatis; bisa dicetak/PDF lewat dialog print browser.
- Milestone proyek.
- Revisi klien: status (`Diajukan`, `Diproses`, `Selesai`, `Ditolak`), catatan respons internal tidak pernah tampil di halaman publik.

### Halaman publik
- URL `/p/{token}` 48 karakter, tanpa login, read-only.
- Menampilkan nama proyek, deskripsi, tujuan, ruang lingkup, progres, timeline, milestone, daftar tugas, laporan mingguan, dan waktu update terakhir.
- Klien bisa mengirim revisi; dibatasi 10 permintaan/menit per IP.
- Tidak pernah menampilkan harga, komisi, catatan internal, data kontak, follow-up, atau catatan respons internal.

### Pengguna
- Direktur/Admin dapat membuat pengguna, edit role, reset password, dan melakukan delete tertentu.
- Staff tidak bisa mengelola pengguna atau menghapus client/project.
- Minimal satu direktur aktif harus tetap ada; direktur tidak bisa menurunkan/menonaktifkan akunnya sendiri.

---

## 4. Desain & tema

### Prinsip
- **Biru tetap tema default.**
- **Ungu adalah varian pilihan**, bukan pengganti default.
- **Mode gelap bernama “Ungu hitam”**, selalu memakai palet ungu-hitam.
- Tema dipilih dari panel **Pengaturan**; di mobile memakai bottom sheet yang sama.
- Memilih Biru otomatis kembali ke mode terang; mengaktifkan mode gelap otomatis memakai tema ungu.

### Implementasi
- Atribut di `<html>`: `data-theme="blue|purple"` dan `data-mode="light|dark"`.
- Token warna memakai CSS variables di `resources/css/app.css` dan dipetakan lewat `tailwind.config.js`.
- Persistensi:
  - `localStorage`: `gs-theme`, `gs-mode`
  - Cookie satu tahun: `gs_theme`, `gs_mode`
  - Server merender atribut awal dari cookie; skrip anti-flash menerapkan localStorage sebelum paint.
  - Cookie tema dikecualikan dari enkripsi di `bootstrap/app.php` agar bisa dibaca server.
- Palet ungu: primary `#6D3FD6`, hover `#5B2FBD`, active `#4A239E`; rail `#3B2180 → #2A1765`; hero `#382178 → #5B2FBD → #6D3FD6`; dark canvas `#120D20`, surface `#1A142B`.
- KPI memakai tile solid dengan glyph putih; notifikasi dan kalender berupa popover minimal 320px.

### Shell yang harus dipertahankan
- Rail kiri 64px.
- Sidebar kontekstual 264px.
- Topbar 64px.
- Satu drawer mobile di bawah 1024px.
- Satu sumber aksi submit/cancel di header.
- Notifikasi tetap minimal, tanpa panel ganda.

---

## 5. Struktur file penting

- `routes/web.php` — seluruh rute internal, publik, dan auth.
- `app/Models/` — `User`, `Client`, `FollowUp`, `Project`, `Task`, `Milestone`, `Revision`.
- `app/Policies/` — `ClientPolicy`, `ProjectPolicy`, `TaskPolicy`, `UserPolicy`.
- `resources/views/layouts/app.blade.php` — shell, anti-flash tema, Alpine `appShell()`.
- `resources/views/components/settings-panel.blade.php` — pengaturan tema desktop.
- `resources/views/components/settings-sheet.blade.php` — pengaturan tema mobile.
- `resources/views/components/app-rail.blade.php` — rail, notifikasi, kalender, pengaturan.
- `resources/css/app.css` — token tema, komponen, override dark mode.
- `tailwind.config.js` — mapping warna brand/semantik.
- `public/design-preview.html` + `public/css/design-preview.css` — preview statis terpisah dari aplikasi.
- `qa_sheet.jpg` — QA sheet visual 16 state, 0 temuan.

---

## 6. Status verifikasi saat ini

- `php artisan test`: **46 test lulus, 208 assertion**.
- `npm run build`: sukses.
- QA visual **16 state**: Biru, Ungu, Ungu hitam, popover, serta 1440 / 1024 / 768 / 390 / 320.
- `qa_sheet.jpg` sudah diperbarui dan menunjukkan **0 temuan**.
- Blue default diverifikasi di 1280 dan 1440: `data-theme="blue"`, `data-mode="light"`, tanpa overflow, tanpa error console.
- Persistensi dan anti-flash sudah diuji; server-side render dari cookie juga terbukti benar.

---

## 7. Lingkungan lokal

| Item | Nilai |
|---|---|
| Aplikasi | `http://127.0.0.1:8000` |
| Login demo | `DIR-001` / `password` |
| Staff demo | `KRY-001` / `password`, `KRY-002` / `password` |
| Build CSS | `npm run build` |
| Test | `php artisan test` |
| Preview statis | `public/design-preview.html` |
| Demo publik sementara | `https://variance-save-reply-footage.trycloudflare.com/?theme=purple` |

Demo publik hanya mengekspos preview statis; `/login` mengembalikan 404. Jangan mengarahkan tunnel ke aplikasi Laravel, database, atau halaman login.

---

## 8. Batasan penting untuk AI berikutnya

1. **Jangan mengubah rute, data, atau perilaku bisnis** kecuali diminta eksplisit; pekerjaan terakhir hanya presentasi dan preferensi tampilan.
2. **Pertahankan Biru sebagai default**; ungu hanya varian.
3. **Mode gelap harus tetap “Ungu hitam”**, bukan abu-abu netral.
4. **Jangan menambah realtime/notifikasi ramai**; notifikasi harus tetap minimal.
5. **Jangan mengekspos aplikasi Laravel, database, atau login ke publik**; demo publik hanya boleh menyajikan preview statis.
6. Setelah mengubah CSS/Blade, jalankan `npm run build` dan `php artisan test`.
7. Semua perubahan saat ini **belum di-commit** di working tree; jangan menimpa atau membuang perubahan yang ada.
8. `qa_sheet.jpg` harus tetap menunjukkan **0 temuan** setelah perubahan UI.

---

## 9. Ringkasan satu paragraf

Gercep Studio adalah aplikasi internal Laravel 12 + Blade + Alpine + Tailwind untuk mengelola klien, proyek, tugas, follow-up, komisi referral, dan laporan mingguan, dengan halaman progres publik berbagi token. Tampilan sudah di-redesign menjadi app shell 64px dengan sidebar 264px, tema Biru default, varian Ungu, dan mode gelap “Ungu hitam” yang tersimpan di localStorage + cookie serta dirender server-side tanpa flash. Semua rute dan perilaku lama dipertahankan, QA visual 16 state bersih tanpa temuan, dan 46 test (208 assertion) lulus.
