<?php

use App\Models\User;

/*
|--------------------------------------------------------------------------
| Hak akses modul
|--------------------------------------------------------------------------
|
| Satu sumber untuk halaman Hak akses, menu, pencarian, dan penjaga rute.
| 'roles' adalah peran yang mendapat akses sejak awal (null = semua peran).
| Admin bisa mengubahnya per orang; Superadmin dan Direktur selalu penuh.
|
| Modul baru: tambahkan di 'modules', lalu daftarkan nama rutenya di 'rules'.
| Rute internal yang tidak terdaftar ditolak, supaya tidak ada yang lolos.
|
*/
return [
    'modules' => [
        'sales' => ['label' => 'Penjualan', 'hint' => 'Klien, penawaran, dan follow-up', 'icon' => 'target', 'hue' => 1, 'roles' => null, 'paths' => ['/clients', '/quotes']],
        'relations' => ['label' => 'Relasi', 'hint' => 'Kontak dan perujuk', 'icon' => 'link', 'hue' => 1, 'roles' => null, 'paths' => ['/relations']],
        'projects' => ['label' => 'Proyek', 'hint' => 'Proyek yang diikuti, tugas, dan dokumen', 'icon' => 'folder', 'hue' => 2, 'roles' => null, 'paths' => ['/projects', '/tasks', '/arsip', '/kalender-tim']],
        'finance' => ['label' => 'Keuangan', 'hint' => 'Semua nominal, tagihan, dan gaji', 'icon' => 'wallet', 'hue' => 3, 'roles' => [User::ROLE_FINANCE], 'paths' => ['/keuangan', '/referrals']],
        'attendance' => ['label' => 'Kehadiran', 'hint' => 'Absen, cuti, dan izin', 'icon' => 'clock', 'hue' => 4, 'roles' => null, 'paths' => ['/perusahaan/absensi', '/perusahaan/cuti']],
        'assets' => ['label' => 'Inventaris', 'hint' => 'Daftar barang studio', 'icon' => 'package', 'hue' => 4, 'roles' => null, 'paths' => ['/perusahaan/inventaris']],
        'contracts' => ['label' => 'Kontrak', 'hint' => 'Kontrak klien, vendor, dan karyawan', 'icon' => 'file-text', 'hue' => 4, 'roles' => [User::ROLE_FINANCE], 'paths' => ['/perusahaan/kontrak']],
        'executive' => ['label' => 'Dashboard', 'hint' => 'Ringkasan seluruh studio', 'icon' => 'chart', 'hue' => 5, 'roles' => [], 'paths' => ['/ringkasan']],
    ],

    // Aturan pertama yang cocok dipakai. 'all' = butuh semuanya, 'any' = cukup salah satu.
    'rules' => [
        ['routes' => ['quotes.convert'], 'all' => ['sales', 'projects']],
        ['routes' => ['quotes.budget'], 'all' => ['sales', 'finance']],
        ['routes' => ['relations.client'], 'all' => ['relations', 'sales']],
        ['routes' => ['projects.archive', 'projects.work-orders.show', 'projects.finance*', 'milestones.*', 'projects.milestones.*'], 'any' => ['projects', 'finance']],
        ['routes' => ['clients.*', 'quotes.*'], 'all' => ['sales']],
        ['routes' => ['relations.*'], 'all' => ['relations']],
        ['routes' => ['projects.*', 'tasks.*', 'revisions.*', 'team.calendar', 'archive.*'], 'all' => ['projects']],
        ['routes' => ['finance.*', 'referrals.*'], 'all' => ['finance']],
        ['routes' => ['attendances.*', 'leaves.*'], 'all' => ['attendance']],
        ['routes' => ['assets.*'], 'all' => ['assets']],
        ['routes' => ['contracts.*'], 'all' => ['contracts']],
        ['routes' => ['executive'], 'all' => ['executive']],
        // Terbuka untuk semua akun; users, access, dan company dijaga izin admin masing-masing.
        ['routes' => ['portal', 'dashboard', 'profile.*', 'tutorial.*', 'claims.*', 'payslips.*', 'users.*', 'access.*', 'company.*'], 'all' => []],
    ],
];
