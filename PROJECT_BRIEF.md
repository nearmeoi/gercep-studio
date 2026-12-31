# Briefing Proyek — Gercep Studio

> Dokumen ini ditujukan untuk AI atau developer lain yang akan melanjutkan pekerjaan.
> Status: 9 Desember 2026 · Paket A (`7812abb`), Paket C visibilitas proyek (`927660e`), Paket B restrukturisasi keuangan (`80519ad`), ilustrasi Portal, serta modul Relasi & Referral (`b4aa77c`) sudah di-commit.
> Pembaruan 31 Desember 2026 · **Tahap 1 “Rapikan”** di branch `tahap-1-rapikan`: Portal dan Dashboard menjadi **Beranda**, rel modul sekali klik, tab proyek 8 → 5, komisi per proyek, arsip proyek, tur 5 langkah.
> **Tahap 2–4** di branch yang sama: rekening, tagihan klien, penawaran, tahap & termin; tagihan vendor, biaya rutin, pengajuan biaya, penggajian, laporan, anggaran; absensi, cuti, inventaris, kontrak.
> **Alur penjualan** dirombak: kelompok klien, ketertarikan, calon proyek, dan RAB terkunci sebelum penawaran dikirim (migrasi `2027_01_02_000000_rework_sales_flow`).

---

## 1. Ringkasan produk

**Gercep Studio** adalah aplikasi web internal untuk tim kecil yang menggabungkan:

- **Client Tracker** — pencatatan klien, follow-up, status, dan komisi referral.
- **Relasi & Referral** — database jaringan relasi, log interaksi, dan pipeline komisi referral.
- **Project Management** — proyek, tugas per fase, tahap & termin, revisi klien, dan laporan mingguan.
- **Keuangan** — ringkasan arus kas, rekening, tagihan klien dan vendor, pengajuan biaya, penggajian, laporan, anggaran, cadangan, dan tab keuangan per proyek.
- **Perusahaan** — absensi, cuti, inventaris, kontrak, pengguna, dan pengaturan.
- **Halaman progres publik** — tautan read-only yang bisa dibagikan ke klien tanpa login.
- **Manajemen pengguna** — khusus Direktur/Admin.

Aplikasi dipakai sebagai tool operasional harian, bukan SaaS publik. Fokusnya kecepatan input, keterbacaan data, dan tampilan yang rapi di desktop maupun mobile.

---

## 2. Stack & arsitektur

- **Backend:** Laravel 12, PHP 8.4+
- **Frontend:** Blade + Alpine.js + Tailwind CSS 3.4 (CSS sudah dikompilasi ke `public/css/app.css`)
- **Database:** MySQL/MariaDB, atau SQLite untuk lokal
- **Font:** Plus Jakarta Sans, dibundel lokal
- **Tanpa** Vite/Node di server produksi, tanpa realtime, tanpa queue worker
- **Login:** kode karyawan + password
- **Keamanan:** policy untuk client, project, task, user, relation, dan finance; halaman publik memakai token acak 48 karakter
- **Uang:** semua nominal disimpan sebagai **integer rupiah** (bukan float); persentase cadangan memakai `decimal(5,2)`

---

## 3. Modul & perilaku utama

### Portal, Dashboard, dan hak akses
- `/portal` halaman pertama setelah login (`PortalController`); kartunya mengikuti `ModuleRegistry::accessible()`.
- `/ringkasan` Dashboard direktur (`ExecutiveSummaryService`); bagian uang hanya bila punya akses Keuangan.
- `/hak-akses` mengatur modul per orang. Hanya pengecualian dari bawaan peran yang disimpan di `users.module_access`. Selalu cek lewat `User::hasModule()`; `isFinanceTeam()` memakai modul `finance`.
- `EnsureModuleAccess` menjaga semua rute internal menurut `config/access.php`; rute yang tidak terdaftar ditolak dan `AccessControlTest` akan gagal.

### Beranda
- **Pekerjaan saya** (tugas milik pengguna dari proyek aktif), **Perlu perhatian** (follow-up terlambat dan revisi baru klien), jumlah klien per status, proyek berjalan, dan ringkasan tugas tim.
- Sumber data notifikasi dan “Perlu perhatian” sama: `AttentionService`.
- Perayaan kecil muncul saat klien menjadi Deal atau proyek selesai; bisa dimatikan di Pengaturan dan mengikuti `prefers-reduced-motion`.

### Client Tracker
- CRUD klien; hanya nama yang wajib. Kelompok (`Calon klien`, `Klien aktif`, `Klien lama`) dan `status` dihitung otomatis, tidak ada isian status.
- `clients.interest`: panas, hangat, dingin, tidak; diperbarui lewat follow-up dan dirangkum di Dashboard.
- Calon proyek = baris `quotes`. Satu klien boleh punya banyak calon proyek dan proyek.
- Follow-up: catatan, ketertarikan, jadwal berikutnya. `follow_ups.is_automatic` menandai catatan sistem; `Client::latestFollowUp` mengabaikannya.
- RAB di `quotes.budget`, dikunci lewat `Quote::fixBudget()` (khusus tim keuangan) dan wajib ada sebelum status `terkirim`/`diterima`. Status `diterima` membuat proyek otomatis.
- Aksi massal: `BulkActionController` + komponen `resources/views/components/bulk/`. Menyetujui penawaran sengaja hanya satu per satu karena membuat proyek.
- SPK: `WorkOrder::issueFor()` dipanggil saat proyek dibuat dari penawaran atau saat RAB dikunci belakangan; aman dipanggil ulang. RAB tanpa bayaran tim menghasilkan satu SPK untuk penanggung jawab proyek.
- Perjanjian klien memakai tabel `contracts`: `Contract::issueFor()` dipanggil bersama SPK. Pasal disalin ke `contracts.terms` saat dibuat; format teksnya dibaca `AgreementTerms`.
- `contracts.signed_at` diisi hook `Contract::saving` saat berkas non-Word diunggah; `work_orders.role` menyimpan peran dari RAB (migrasi `2027_01_06_000000`).
- Urutan tugas: `public/js/task-sort.js` → `projects.tasks.reorder`, hanya menukar tempat tugas yang dikirim.
- Dokumen proyek disusun `ProjectPaperService` langsung dari sumbernya (tidak disalin). Kontrak ditautkan lewat `contracts.project_id` (migrasi `2027_01_03_000000`).
- Kolom `prospective_project_*` tidak dipakai lagi, disimpan sebagai cadangan.
- Referral: perujuk, penerima komisi, tarif default 10%, status komisi, perkiraan nilai proyek; nominal dihitung otomatis dari nilai kontrak tiap proyek.
- Detail klien menampilkan riwayat follow-up, relasi perujuk, kode referral, status komisi, bukti bayar, dan proyek terkait.

### Relasi & Referral
- Database relasi: nama, panggilan, perusahaan, jabatan, industri/keahlian, WhatsApp, email/LinkedIn, sumber kenal, kategori, tingkat kedekatan, kebutuhan, catatan personal, dan status follow-up.
- Kode relasi otomatis `REL-001`; kode referral klien otomatis `REF-2026-001`.
- Timeline interaksi per relasi: tanggal, bentuk interaksi, ringkasan, dan jadwal follow-up berikutnya; log terbaru memperbarui status relasi.
- Pipeline referral hanya membaca `clients` dengan `source = referral`: nilai proyek, nominal komisi, status klien, status komisi, tanggal dibayar, dan bukti pembayaran privat.
- Ekspor/impor CSV relasi (dengan template), ekspor CSV pipeline referral, dan slip komisi siap cetak/PDF.
- Klien referral dapat ditautkan ke relasi; nama perujuk dan penerima komisi terisi otomatis dari relasi.
- Modul terbuka untuk semua staf; hapus relasi hanya Direktur/Admin dan ditolak selama masih ada klien terkait.
- Tidak ada tabel `referrals` terpisah dan tidak ada duplikasi logika komisi; nominal tetap memakai `Client::commissionAmount()` dan ringkasan keuangan yang ada.

### Project Management
- CRUD proyek: klien, deskripsi, tujuan, ruang lingkup, out-of-scope, tanggal mulai, deadline, status (`Berjalan`, `Selesai`, `Tertunda`), nilai kontrak, dan catatan keuangan.
- Tugas per fase: `Analisis Kebutuhan → Desain → Development → Pengujian → Deployment/Serah Terima`.
- Progres otomatis: `tugas Done / total tugas × 100%`.
- Halaman proyek: **Tugas** (daftar/papan/kalender), **Laporan**, **Dokumen**, **Tim**, **Keuangan**.
- Arsip proyek (`projects.archived_at`): hilang dari daftar aktif, papan, kalender, dan notifikasi. Proyek yang punya entri keuangan tidak bisa dihapus (dijaga controller dan foreign key `restrict`).
- Laporan mingguan otomatis; bisa dicetak/PDF lewat dialog print browser.
- Tahap & termin (tabel `milestones`): selesai → klien setuju → tagihan. Nominal tidak tampil di halaman publik.
- Revisi klien: status (`Diajukan`, `Diproses`, `Selesai`, `Ditolak`), catatan respons internal tidak pernah tampil di halaman publik.
- **Visibilitas proyek:** Superadmin/Direktur/Admin melihat semua proyek. Staff hanya melihat proyek yang dikelola (`manager_id`) atau diikuti lewat `project_members`.
- Staff yang membuat proyek otomatis ditambahkan sebagai anggota, sehingga proyek baru langsung dapat dibuka.
- Pembatasan yang sama berlaku di daftar proyek, Beranda, papan tugas, dokumen, kalender, pencarian global, badge navigasi, notifikasi revisi, dan proyek terkait di detail klien.
- Tautan proyek di detail klien dan hitungan proyek klien juga mengikuti visibilitas staff; proyek yang tidak diikuti tidak ditampilkan.

### Keuangan
- Modul `/keuangan` punya lima menu: Ringkasan, Uang masuk, Uang keluar (vendor, biaya rutin, pengajuan tim, penggajian), Transaksi (rekening, cadangan, kategori), Laporan (laba rugi, arus kas, per proyek, anggaran).
- Semua pembayaran (tagihan, vendor, pengajuan, gaji, komisi) menjadi `finance_entries` yang terkunci ke sumbernya. Status sumber dihitung dari entri itu; jangan menyimpan status bayar terpisah.
- Saldo rekening selalu dihitung (`FinanceAccount::withBalance`), tidak disimpan. Laporan berbasis kas.
- Entri keuangan memiliki tipe `masuk`, `keluar`, atau `alokasi`; field: kategori, label, nominal, tanggal, catatan, dan `user_id` opsional untuk gaji anggota. Cadangan bisa diinput sebagai persen dari nilai kontrak atau nominal langsung.
- Ringkasan menghitung nilai kontrak, dana masuk, pengeluaran, alokasi, laba, sisa tagihan, dan persentase pembayaran. **Komisi referral dihitung per proyek (nilai kontrak × tarif klien) dalam laba proyek.** Pembayaran komisi bisa menjadi entri keluar (`commission_client_id`) agar saldo benar; entri itu dikecualikan dari `overview()` supaya tidak terhitung dua kali. `clients.commission_paid_amount` mencatat nominal yang sudah dilunasi untuk menghitung kurang bayar.
- Transaksi mendukung filter (pencarian, jenis, proyek/non-proyek, kategori, rentang tanggal), pagination, dan **ekspor CSV**.
- Tab **Keuangan proyek** memakai komponen bersama (`components/finance/project-panel`) dengan ringkasan, tabel transaksi, pengaturan kontrak, catatan keuangan, dan komisi referral.
- **Akses modul:** hanya tim keuangan (`User::isFinanceTeam()` = Superadmin/Direktur/Admin/Staf Keuangan). Staf tidak melihat menu Keuangan dan mendapat 403 di semua route `/keuangan`.
- **Akses tab proyek:** tim keuangan dapat mengelola; anggota proyek (`project_members`) dan project manager dapat membaca read-only; staf non-anggota mendapat 403.
- **Masking gaji:** staf anggota hanya melihat nominal gaji miliknya sendiri; nominal gaji anggota lain ditampilkan “Disembunyikan”. Total dan laba tetap dihitung dari seluruh entri.
- Data lama di `project_finances` dimigrasikan secara non-destruktif dan idempoten: `contract_value` → `projects.nilai_kontrak`, `amount_received` → entri `masuk` (Pembayaran Klien), `cost_value` → entri `keluar` (Lainnya), `notes` → `projects.finance_notes`. Tabel lama tetap utuh.
- Tidak ada data keuangan (nilai kontrak, entri, catatan, komisi) yang tampil di halaman publik.

### Halaman publik
- URL `/p/{token}` 48 karakter, tanpa login, read-only.
- Menampilkan nama proyek, deskripsi, tujuan, ruang lingkup, progres, timeline, tahap, daftar tugas, laporan mingguan, dan waktu update terakhir.
- Klien bisa mengirim revisi; dibatasi 10 permintaan/menit per IP.
- Tidak pernah menampilkan harga, nilai kontrak, transaksi, cadangan, komisi, catatan keuangan, catatan internal, data kontak, follow-up, atau catatan respons internal.

### Perusahaan
- Terbuka untuk semua (`module.company`): Absensi, Cuti & izin, Inventaris. Kontrak dan kelola inventaris hanya tim keuangan; Pengguna, Pengaturan, rekap absensi, dan persetujuan cuti hanya admin.
- Staf tidak melihat harga beli barang maupun jenis/alasan cuti orang lain.
- Cuti menghitung Senin–Jumat; jatah tahunan dari `Setting::read('leave_quota')`.

### Pengguna
- Direktur/Admin dapat membuat pengguna, edit role, reset password, dan melakukan delete tertentu.
- Staff tidak bisa mengelola pengguna atau menghapus client/project.
- Minimal satu direktur aktif harus tetap ada; direktur tidak bisa menurunkan/menonaktifkan akunnya sendiri.

---

## 4. Desain & tema

### Prinsip
- **Ungu dari logo adalah satu-satunya warna utama.**
- **Mode gelap bernama “Ungu hitam”**, selalu memakai palet ungu-hitam.
- Tema dipilih dari panel **Pengaturan**; di mobile memakai bottom sheet yang sama.

### Implementasi
- Atribut di `<html>`: `data-mode="light|dark"`.
- Token warna memakai CSS variables di `resources/css/app.css` dan dipetakan lewat `tailwind.config.js`.
- Persistensi:
  - `localStorage`: `gs-mode`
  - Cookie satu tahun: `gs_mode`
  - Server merender atribut awal dari cookie; skrip anti-flash menerapkan localStorage sebelum paint.
  - Cookie tema dikecualikan dari enkripsi di `bootstrap/app.php` agar bisa dibaca server.
- **Warna dari logo:** ungu `#7C35E0` (utama), ungu tua `#3F1199` (menu kiri, bidang sorotan), ungu terang `#A855F7` (aksen). Tidak ada lagi varian biru; pilihan tampilan hanya Terang dan Gelap.
- Logo ada di `public/images/brand/` dan dipakai lewat `x-brand-mark` (versi putih untuk bidang ungu). `x-brand-logo` khusus logo yang bergerak.
- Warna modul: Beranda ungu, Penjualan magenta, Proyek biru, Keuangan hijau, Perusahaan jingga. Kelas `hue-0` s.d. `hue-5` memberi warna tetap per orang, proyek, dan kolom papan; merah hanya untuk peringatan.
- Kartu angka tanpa ikon hias; warna hanya untuk arti (hijau masuk, merah terlambat/keluar, kuning alokasi).

### Shell yang harus dipertahankan
- **Satu navigasi saja:** menu kiri 248px di desktop. Hanya modul aktif yang terbuka; halaman sekerabat menjadi tab di atas isi (`tabs` di `config/modules.php`). Tidak ada rail atau topbar di desktop.
- Di bawah 1024px: topbar tipis (cari, tambah, lonceng), menu bawah untuk modul, dan satu drawer dari tombol Menu.
- **Satu tombol utama per halaman.** Aksi jarang (ekspor, impor, ubah, hapus, cetak) masuk menu ⋯ (`x-more-menu`); aksi baris muncul saat baris disorot; saringan memakai `x-filter-bar`.
- Akun, tema, favorit, panduan, dan keluar ada di satu panel di balik nama pengguna.
- **Menyenangkan lewat respons, bukan hiasan:** centang tugas langsung bereaksi dan bisa dibatalkan, angka bergerak, halaman berpindah halus (`public/js/feel.js` + blok gerak di `app.css`). Hormati `prefers-reduced-motion`. Tanpa maskot, emoji, atau confetti; saat deal atau proyek selesai, logo menyala sekali.
- Teks label memakai huruf biasa, bukan kapital semua. Isi maksimal 1180px.
- Satu sumber aksi submit/cancel per form. Notifikasi tetap minimal.

---

## 5. Struktur file penting

- `routes/web.php` — seluruh rute internal, publik, auth, modul `/keuangan`, dan tab keuangan proyek.
- `app/Models/` — `User`, `Client`, `Relation`, `InteractionLog`, `FollowUp`, `Project`, `Task`, `Milestone`, `Revision`, `FinanceCategory`, `FinanceEntry`.
- `app/Policies/` — `ClientPolicy`, `RelationPolicy`, `ProjectPolicy`, `TaskPolicy`, `UserPolicy`.
- `app/Http/Controllers/RelationController.php` — CRUD relasi, log interaksi, CSV impor/ekspor/template.
- `app/Http/Controllers/ReferralController.php` — pipeline referral, update komisi, bukti bayar, slip cetak, ekspor CSV.
- `resources/views/relations/` — daftar, form tambah/edit, dan detail relasi.
- `resources/views/referrals/` — pipeline referral dan slip komisi.
- `database/migrations/2026_12_09_2000*` — tabel `relations`, `interaction_logs`, field referral klien, dan backfill kode referral.
- `tests/Feature/RelationModuleTest.php` + `tests/Feature/ReferralModuleTest.php` — akses, CRUD, guard hapus, interaksi, CSV, pipeline, komisi, slip, dan auto-fill klien.
- `app/Services/FinanceService.php` — ringkasan, agregasi proyek, seri arus kas, dan persiapan entri.
- `app/Services/TutorialService.php` — tur singkat di Beranda; tidak pernah menahan navigasi.
- `app/Services/AttentionService.php` — semua hal yang menunggu tindakan; modul baru cukup menambah satu baris di `tasks()`, untuk lonceng dan Beranda.
- `app/Models/Project.php` — `scopeVisibleTo`, `isMember`, `isVisibleTo` untuk visibilitas proyek staff/admin.
- `app/Models/Task.php` — `scopeVisibleTo` yang mengikuti visibilitas proyek.
- `app/Support/Rupiah.php` — format nominal dan format ringkas.
- `app/Http/Controllers/Finance/` — dashboard, transaksi, rekening, tagihan, penggajian, laporan, anggaran, cadangan, kategori.
- `app/Http/Controllers/Company/` — absensi, cuti, inventaris, kontrak.
- `app/Services/PayrollService.php`, `FinanceReportService.php` — penggajian dan laporan.
- `tests/Feature/InvoiceAndAccountTest.php`, `CompanyCostTest.php`, `CompanyModuleTest.php` — tes Tahap 2–4.
- `app/Http/Controllers/ProjectFinanceController.php` — tab keuangan proyek dan CRUD entri proyek.
- `database/migrations/2026_12_09_1000*` — field keuangan proyek, kategori, entri, dan migrasi data lama.
- `resources/views/finance/` — halaman Ringkasan, Transaksi, Per proyek, Cadangan, Kategori, dan form entri.
- `resources/views/components/finance/` — kartu ringkasan, badge tipe, tabel entri, panel proyek, form entri bersama.
- `resources/views/projects/finance.blade.php` — wrapper tab keuangan proyek.
- `config/modules.php` — satu sumber untuk menu, tab, tombol tambah, dan pencarian; modul baru cukup ditambah di sini.
- `config/tutorial.php` — lima langkah tur singkat.
- `resources/views/layouts/app.blade.php` — shell, anti-flash tema, Alpine `appShell()`.
- `resources/views/components/sidebar-content.blade.php`, `bottom-nav.blade.php`, `section-tabs.blade.php` — navigasi.
- `resources/views/components/settings-sheet.blade.php`, `settings-panel.blade.php` — panel akun dan tema.
- `public/js/feel.js` — centang tugas, batalkan, angka bergerak, saringan otomatis, cegah kirim ganda.
- `resources/css/app.css` — token tema, komponen, override dark mode.
- `tailwind.config.js` — mapping warna brand/semantik.
- `tests/Feature/FinanceModuleTest.php` — akses, masking, CRUD, CSV, cadangan, mocking referral, publik, dan migrasi.
- `tests/Feature/ProjectVisibilityTest.php` — regresi Paket C: daftar proyek, halaman/tugas/arsip/kanban, pencarian, dan Beranda hanya untuk proyek yang diikuti.
- `public/images/portal/` — ilustrasi Portal lama, tidak lagi dipakai: Dashboard, Klien, Proyek, Arsip, Keuangan, dan Pengguna. Kartu Relasi memakai tint ikon, bukan ilustrasi.
- `Dockerfile`, `docker/` — image produksi PHP 8.4/Apache, entrypoint migrasi/cache, konfigurasi Apache/PHP.
- `compose.yaml` — stack MySQL + app + volume untuk VPS/Oracle Cloud; profil `tunnel` untuk Cloudflare Tunnel.
- `render.yaml` — blueprint Render Free (Docker + Neon + R2).
- `.env.production.example` — template environment produksi.
- `DEPLOYMENT.md` — perbandingan Cloudflare/Vercel/Render/Oracle, langkah deploy, R2, backup, dan checklist go-live.

---

## 6. Status verifikasi saat ini

- `php artisan test`: **234 test lulus**.
- `npm run build`: sukses.
- Deployment readiness: `Dockerfile`, `compose.yaml`, `render.yaml`, dan `.env.production.example` ditambahkan; `config:cache`, `route:cache`, dan `view:cache` berhasil dijalankan. Image Docker belum di-build di mesin lokal karena Docker Desktop tidak terpasang.
- QA modul Relasi & Referral: daftar relasi, form tambah, detail relasi, pipeline referral, panel komisi, slip cetak, form klien referral dengan auto-fill, portal, dan impor CSV diperiksa di desktop; tanpa error console dan tanpa overflow horizontal. Tema Biru/Ungu dan mode gelap mengikuti token yang ada.
- QA visual Paket C: dashboard, portal, daftar proyek, Kanban lintas proyek, arsip, dan daftar klien diperiksa sebagai staff `KRY-002`; proyek yang tidak diikuti tidak muncul, tidak ada console error, dan tidak ada overflow horizontal.
- QA visual Paket B: **18 tangkapan** (Ringkasan, Transaksi, tab keuangan proyek × Blue/Purple/dark × 1440/390) + varian staf baca-saja; **0 temuan**.
- Semua tangkapan memenuhi `scrollWidth = innerWidth`, tanpa error console, di tiga tema.
- Tutup celah overflow: grid item diberi `min-w-0`, tabel proyek memakai lebar minimum yang pas di kolom 8/12, dan filter transaksi memakai 7 kolom pada desktop.
- Akses terverifikasi: staf 403 di seluruh route `/keuangan`; anggota/PM hanya read-only di tab proyek; staf non-anggota 403; gaji rekan tersamar; total tetap utuh.
- Migrasi `project_finances` terverifikasi: total sebelum/sesudah sama per proyek, nilai kontrak sesuai, rerun tidak menduplikasi entri, dan tabel lama tetap ada.
- Halaman publik terverifikasi tidak menampilkan nilai kontrak, entri, catatan keuangan, atau data sensitif lain.
- Artefak QA sheet tidak disimpan di repo; tangkapan layar hanya dipakai selama pemeriksaan.

---

## 7. Lingkungan lokal

| Item | Nilai |
|---|---|
| Aplikasi | `http://127.0.0.1:8000` |
| Login demo | `DIR-001` / `password` |
| Superadmin demo | `SUP-001` / `password` |
| Staff demo | `KRY-001` / `password`, `KRY-002` / `password` |
| Build CSS | `npm run build` |
| Test | `php artisan test` |

Preview statis lama sudah dihapus. Jangan mengarahkan tunnel ke aplikasi Laravel, database, atau halaman login.

---

## 8. Batasan penting untuk AI berikutnya

1. **Paket B sudah diimplementasikan; jangan mengubah aturan akses keuangan tanpa instruksi eksplisit.**
2. **Paket C: jangan melebarkan akses staff ke proyek di luar `manager_id` atau `project_members`.** Setiap query proyek/tugas yang tampil ke staff harus memakai `visibleTo($user)` atau policy `view`; admin tetap melihat semua.
3. **Pakai ungu dari logo sebagai warna utama**; jangan kembalikan varian biru.
4. **Mode gelap harus tetap “Ungu hitam”**, bukan abu-abu netral.
5. **Jangan menambah realtime/notifikasi ramai**; notifikasi harus tetap minimal.
6. **Jangan mengekspos aplikasi Laravel, database, atau login ke publik**.
7. **Aturan akses keuangan yang harus dipertahankan:**
   - `view-finance`, `manage-finance`, dan `manage-project-finance` hanya untuk `User::isFinanceTeam()` (Superadmin/Direktur/Admin/Staf Keuangan).
   - `view-project-finance` juga mengizinkan anggota `project_members` dan project manager, tetapi read-only.
   - Staf tidak boleh melihat menu Keuangan dan harus mendapat 403 di semua route modul.
   - Masking gaji dilakukan di level tampilan; total/laba tetap memakai seluruh entri.
8. **Jangan menampilkan data keuangan apa pun di halaman publik.**
9. **Jangan hapus `project_finances` atau datanya** sampai ada instruksi cleanup terpisah; migrasi harus tetap idempoten.
10. Setelah mengubah CSS/Blade, jalankan `npm run build` dan `php artisan test`.
11. Paket B, ilustrasi Portal, Paket C, dan modul Relasi & Referral sudah di-commit; mulai perubahan baru dari working tree yang bersih dan jangan menimpa commit yang ada.
12. `qa_sheet.jpg` harus tetap menunjukkan **0 temuan** setelah perubahan UI.
13. **Relasi & Referral:**
    - Pipeline referral adalah turunan dari `clients` (`source = referral`); jangan membuat tabel `referrals` terpisah atau menyimpan ulang nominal komisi.
    - Nominal komisi tetap memakai `Client::commissionAmount()`; ringkasan keuangan tetap memakai `FinanceService`.
    - Modul `module.relations` terbuka untuk semua staf; hapus relasi hanya Direktur/Admin dan harus ditolak bila masih ada klien terkait.
    - Bukti pembayaran komisi disimpan di disk `local` (privat) dan hanya diunduh lewat route berizin.
    - Jangan menambah dependensi Excel/PDF baru; ekspor memakai CSV native dan slip memakai halaman cetak HTML.

---

## 9. Ringkasan satu paragraf

Gercep Studio adalah aplikasi internal Laravel 12 + Blade + Alpine + Tailwind untuk mengelola klien, relasi, proyek, tugas, follow-up, komisi referral, laporan mingguan, dan keuangan proyek, dengan halaman progres publik berbagi token. Modul Relasi & Referral menambahkan database jaringan, log interaksi, kode relasi/referral otomatis, pipeline komisi dari klien referral, CSV impor/ekspor, bukti bayar privat, dan slip cetak, tanpa menduplikasi logika komisi atau keuangan. Paket B menambahkan modul `/keuangan` (Ringkasan, Transaksi, Per proyek, Cadangan, Kategori) dan tab keuangan proyek bersama: entri `masuk`/`keluar`/`alokasi` dalam integer rupiah, cadangan persen/nominal, CSV export, migrasi non-destruktif dari `project_finances`, serta akses berbasis `isFinanceTeam()` dan keanggotaan proyek. Paket C membatasi staff ke proyek yang dikelola atau diikuti, sementara Superadmin/Direktur/Admin tetap melihat semua; scope yang sama dipakai di daftar proyek, tugas, dashboard, Kanban, arsip, kalender, pencarian, badge portal/navigasi, detail klien, dan tutorial. Tampilan memakai satu menu kiri 248px, warna ungu dari logo, dan mode gelap “Ungu hitam”. Verifikasi terakhir: 204 test lulus, `npm run build` sukses, dan QA visual modul Relasi & Referral tanpa temuan. Deployment disiapkan lewat Docker/Render/Oracle, Cloudflare R2 untuk file privat, dan dokumentasi di `DEPLOYMENT.md`.
