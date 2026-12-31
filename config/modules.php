<?php

use App\Models\User;

return [
    /*
    |--------------------------------------------------------------------------
    | Registry Modul Gercep Studio
    |--------------------------------------------------------------------------
    |
    | Satu sumber kebenaran untuk rel modul, sidebar kontekstual, tombol
    | "Buat", dan pencarian global. Untuk menambah modul baru: tambahkan satu
    | entri di sini, definisikan gate-nya di AppServiceProvider, lalu pilih
    | warna di app.css (blok MODULE ACCENTS). Modul yang belum siap ditandai
    | enabled => false sehingga tidak muncul di antarmuka mana pun.
    |
    */
    'modules' => [
        'home' => [
            'key' => 'home',
            'label' => 'Beranda',
            'description' => 'Pekerjaan saya, hal yang perlu perhatian, dan ringkasan tim.',
            'icon' => 'home',
            'route' => 'dashboard',
            'gate' => 'module.dashboard',
            'enabled' => true,
            'routes' => ['dashboard', 'profile.*', 'claims.*', 'payslips.*'],
            'sidebar' => [
                [
                    'label' => 'Ringkasan',
                    'route' => 'dashboard',
                    'icon' => 'dashboard',
                    'active' => ['dashboard'],
                ],
                [
                    'label' => 'Tugas saya',
                    'route' => 'projects.kanban.all',
                    'params' => ['mine' => 1],
                    'icon' => 'check-square',
                    'active' => [],
                ],
                [
                    'label' => 'Pengajuan biaya',
                    'route' => 'claims.index',
                    'icon' => 'receipt',
                    'active' => ['claims.*'],
                ],
                [
                    'label' => 'Profil saya',
                    'route' => 'profile.show',
                    'icon' => 'user',
                    'active' => ['profile.*'],
                ],
            ],
        ],

        'sales' => [
            'key' => 'sales',
            'label' => 'Penjualan',
            'description' => 'Klien, penawaran, follow-up, dan relasi.',
            'icon' => 'target',
            'route' => 'clients.index',
            'gate' => 'module.clients',
            'enabled' => true,
            'routes' => ['clients.*', 'quotes.*', 'relations.*', 'referrals.*'],
            'sidebar' => [
                [
                    'label' => 'Daftar klien',
                    'route' => 'clients.index',
                    'icon' => 'users',
                    'active' => ['clients.*'],
                    'exclude_query' => ['overdue'],
                    'badge' => 'clients',
                ],
                [
                    'label' => 'Follow-up terlambat',
                    'route' => 'clients.index',
                    'params' => ['overdue' => 1],
                    'icon' => 'clock',
                    'active' => ['clients.index'],
                    'query' => ['overdue'],
                    'badge' => 'overdue',
                    'urgent' => true,
                ],
                [
                    'label' => 'Penawaran',
                    'route' => 'quotes.index',
                    'icon' => 'file-text',
                    'active' => ['quotes.*'],
                ],
                [
                    'label' => 'Relasi',
                    'route' => 'relations.index',
                    'icon' => 'link',
                    'gate' => 'module.relations',
                    'active' => ['relations.*'],
                    'badge' => 'relations',
                ],
                [
                    'label' => 'Komisi referral',
                    'route' => 'referrals.index',
                    'icon' => 'trending-up',
                    'gate' => 'module.referrals',
                    'active' => ['referrals.*'],
                    'badge' => 'referrals',
                ],
            ],
        ],

        'projects' => [
            'key' => 'projects',
            'label' => 'Proyek',
            'description' => 'Proyek, papan tugas, kalender, dan dokumen.',
            'icon' => 'folder',
            'route' => 'projects.index',
            'gate' => 'module.projects',
            'enabled' => true,
            'routes' => ['projects.*', 'tasks.*', 'milestones.*', 'revisions.*', 'team.calendar', 'archive.*'],
            'sidebar' => [
                [
                    'label' => 'Daftar proyek',
                    'route' => 'projects.index',
                    'icon' => 'folder',
                    'active' => ['projects.*', 'tasks.*', 'milestones.*', 'revisions.*'],
                    'exclude' => ['projects.kanban.all'],
                    'badge' => 'projects',
                ],
                [
                    'label' => 'Papan tugas',
                    'route' => 'projects.kanban.all',
                    'icon' => 'columns',
                    'active' => ['projects.kanban.all'],
                ],
                [
                    'label' => 'Kalender Tim',
                    'route' => 'team.calendar',
                    'icon' => 'calendar',
                    'active' => ['team.calendar'],
                    'roles' => [User::ROLE_DIRECTOR, User::ROLE_SUPERADMIN],
                    'tour' => 'team-calendar-nav',
                ],
                [
                    'label' => 'Dokumen',
                    'route' => 'archive.index',
                    'icon' => 'archive',
                    'gate' => 'module.archive',
                    'active' => ['archive.*'],
                    'badge' => 'documents',
                ],
            ],
        ],

        'finance' => [
            'key' => 'finance',
            'label' => 'Keuangan',
            'description' => 'Saldo, tagihan klien, transaksi, dan laporan keuangan.',
            'icon' => 'wallet',
            'route' => 'finance.index',
            'gate' => 'module.finance',
            'enabled' => true,
            'routes' => ['finance.*'],
            'sidebar' => [
                [
                    'label' => 'Ringkasan',
                    'route' => 'finance.index',
                    'icon' => 'dashboard',
                    'active' => ['finance.index'],
                ],
                [
                    'label' => 'Rekening & kas',
                    'route' => 'finance.accounts.index',
                    'icon' => 'landmark',
                    'active' => ['finance.accounts.*'],
                ],
                [
                    'label' => 'Tagihan klien',
                    'route' => 'finance.invoices.index',
                    'icon' => 'receipt',
                    'active' => ['finance.invoices.*'],
                    'section' => 'Uang masuk & keluar',
                ],
                [
                    'label' => 'Tagihan vendor',
                    'route' => 'finance.bills.index',
                    'icon' => 'repeat',
                    'active' => ['finance.bills.*', 'finance.recurring.*'],
                ],
                [
                    'label' => 'Pengajuan biaya',
                    'route' => 'finance.claims.index',
                    'icon' => 'clipboard',
                    'active' => ['finance.claims.*'],
                ],
                [
                    'label' => 'Penggajian',
                    'route' => 'finance.payroll.index',
                    'icon' => 'banknote',
                    'active' => ['finance.payroll.*'],
                ],
                [
                    'label' => 'Transaksi',
                    'route' => 'finance.transactions.index',
                    'icon' => 'list-checks',
                    'active' => ['finance.transactions.*'],
                ],
                [
                    'label' => 'Laporan',
                    'route' => 'finance.reports.profit-loss',
                    'section' => 'Analisis',
                    'icon' => 'chart',
                    'active' => ['finance.reports.*'],
                ],
                [
                    'label' => 'Anggaran',
                    'route' => 'finance.budget',
                    'icon' => 'target',
                    'active' => ['finance.budget'],
                ],
                [
                    'label' => 'Per proyek',
                    'route' => 'finance.projects',
                    'icon' => 'folder',
                    'active' => ['finance.projects'],
                ],
                [
                    'label' => 'Cadangan',
                    'route' => 'finance.reserves.index',
                    'icon' => 'shield',
                    'active' => ['finance.reserves.*'],
                ],
                [
                    'label' => 'Kategori',
                    'route' => 'finance.categories.index',
                    'icon' => 'layers',
                    'active' => ['finance.categories.*'],
                ],
            ],
        ],

        'company' => [
            'key' => 'company',
            'label' => 'Perusahaan',
            'description' => 'Absensi, cuti, inventaris, kontrak, dan tim.',
            'icon' => 'building',
            'route' => 'attendances.index',
            'gate' => 'module.company',
            'enabled' => true,
            'routes' => ['attendances.*', 'leaves.*', 'assets.*', 'contracts.*', 'users.*', 'company.*'],
            'sidebar' => [
                [
                    'label' => 'Absensi',
                    'route' => 'attendances.index',
                    'icon' => 'clock',
                    'active' => ['attendances.*'],
                ],
                [
                    'label' => 'Cuti & izin',
                    'route' => 'leaves.index',
                    'icon' => 'sun',
                    'active' => ['leaves.*'],
                ],
                [
                    'label' => 'Inventaris',
                    'route' => 'assets.index',
                    'icon' => 'package',
                    'active' => ['assets.*'],
                ],
                [
                    'label' => 'Kontrak',
                    'route' => 'contracts.index',
                    'icon' => 'file-text',
                    'gate' => 'manage-contracts',
                    'active' => ['contracts.*'],
                ],
                [
                    'label' => 'Pengguna',
                    'section' => 'Admin',
                    'gate' => 'module.users',
                    'route' => 'users.index',
                    'icon' => 'users',
                    'active' => ['users.*'],
                    'badge' => 'users',
                ],
                [
                    'label' => 'Pengaturan',
                    'route' => 'company.settings',
                    'icon' => 'settings',
                    'gate' => 'manage-company',
                    'active' => ['company.settings'],
                ],
            ],
        ],
    ],

    // Isi tombol "Buat" dan fungsi cepat di pencarian global.
    'actions' => [
        ['label' => 'Klien baru', 'route' => 'clients.create', 'icon' => 'users', 'gate' => 'module.clients'],
        ['label' => 'Penawaran baru', 'route' => 'quotes.create', 'icon' => 'file-text', 'gate' => 'module.clients'],
        ['label' => 'Relasi baru', 'route' => 'relations.create', 'icon' => 'link', 'gate' => 'module.relations'],
        ['label' => 'Proyek baru', 'route' => 'projects.create', 'icon' => 'folder', 'gate' => 'module.projects'],
        ['label' => 'Unggah dokumen', 'route' => 'archive.index', 'params' => ['upload' => 1], 'icon' => 'upload', 'gate' => 'module.archive'],
        ['label' => 'Tagihan baru', 'route' => 'finance.invoices.create', 'icon' => 'receipt', 'gate' => 'manage-finance'],
        ['label' => 'Ajukan biaya', 'route' => 'claims.index', 'icon' => 'clipboard', 'gate' => 'module.dashboard'],
        ['label' => 'Ajukan cuti atau izin', 'route' => 'leaves.index', 'icon' => 'sun', 'gate' => 'module.company'],
        ['label' => 'Transaksi baru', 'route' => 'finance.transactions.create', 'icon' => 'wallet', 'gate' => 'manage-finance'],
        ['label' => 'Pengguna baru', 'route' => 'users.create', 'icon' => 'user-plus', 'gate' => 'module.users'],
    ],
];
