<?php

use App\Models\User;

return [
    /*
    |--------------------------------------------------------------------------
    | Registry Modul Gercep Studio
    |--------------------------------------------------------------------------
    |
    | Satu sumber kebenaran untuk sidebar, bilah bawah ponsel, tombol
    | "Buat", dan pencarian global. Beberapa halaman yang serumpun digabung
    | lewat 'tabs': satu baris di sidebar, sisanya jadi tab di halamannya. Untuk menambah modul baru: tambahkan satu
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
                    'label' => 'Hari ini',
                    'route' => 'dashboard',
                    'icon' => 'home',
                    'active' => ['dashboard'],
                ],
                [
                    'label' => 'Tugas saya',
                    'route' => 'projects.kanban.all',
                    'icon' => 'check-square',
                    'active' => [],
                    'params' => ['mine' => 1],
                    'gate' => 'module.projects',
                ],
                [
                    'label' => 'Pengajuan biaya',
                    'route' => 'claims.index',
                    'icon' => 'receipt',
                    'active' => ['claims.*'],
                ],
            ],
        ],

        'executive' => [
            'key' => 'executive',
            'label' => 'Dashboard',
            'description' => 'Uang, proyek, penjualan, dan tim dalam satu layar.',
            'icon' => 'chart',
            'route' => 'executive',
            'gate' => 'module.executive',
            'enabled' => true,
            'routes' => ['executive'],
            'sidebar' => [],
        ],

        'sales' => [
            'key' => 'sales',
            'label' => 'Penjualan',
            'description' => 'Klien, penawaran, follow-up, dan relasi.',
            'icon' => 'target',
            'route' => 'clients.index',
            'enabled' => true,
            'routes' => ['clients.*', 'quotes.*', 'relations.*', 'referrals.*'],
            'sidebar' => [
                [
                    'label' => 'Klien',
                    'gate' => 'module.clients',
                    'icon' => 'users',
                    'badge' => 'overdue',
                    'tabs' => [
                        [
                            'label' => 'Daftar klien',
                            'route' => 'clients.index',
                            'icon' => 'users',
                            'active' => ['clients.*'],
                            'exclude_query' => ['overdue'],
                        ],
                        [
                            'label' => 'Follow-up terlambat',
                            'route' => 'clients.index',
                            'icon' => 'clock',
                            'active' => ['clients.index'],
                            'params' => ['overdue' => 1],
                            'query' => ['overdue'],
                        ],
                    ],
                ],
                [
                    'label' => 'Penawaran',
                    'route' => 'quotes.index',
                    'icon' => 'file-text',
                    'active' => ['quotes.*'],
                    'gate' => 'module.clients',
                ],
                [
                    'label' => 'Relasi',
                    'icon' => 'link',
                    'tabs' => [
                        [
                            'label' => 'Daftar relasi',
                            'route' => 'relations.index',
                            'icon' => 'link',
                            'active' => ['relations.*'],
                            'gate' => 'module.relations',
                        ],
                        [
                            'label' => 'Komisi referral',
                            'route' => 'referrals.index',
                            'icon' => 'trending-up',
                            'active' => ['referrals.*'],
                            'gate' => 'module.referrals',
                        ],
                    ],
                ],
            ],
        ],

        'projects' => [
            'key' => 'projects',
            'label' => 'Proyek',
            'description' => 'Proyek, papan tugas, kalender, dan dokumen.',
            'icon' => 'folder',
            'route' => 'projects.index',
            'enabled' => true,
            'routes' => ['projects.*', 'tasks.*', 'milestones.*', 'revisions.*', 'team.calendar', 'archive.*'],
            'sidebar' => [
                [
                    'label' => 'Daftar proyek',
                    'gate' => 'module.projects',
                    'route' => 'projects.index',
                    'icon' => 'folder',
                    'active' => ['projects.*', 'tasks.*', 'milestones.*', 'revisions.*'],
                    'exclude' => ['projects.kanban.all'],
                ],
                [
                    'label' => 'Papan tugas',
                    'gate' => 'module.projects',
                    'icon' => 'columns',
                    'tabs' => [
                        [
                            'label' => 'Papan tugas',
                            'route' => 'projects.kanban.all',
                            'icon' => 'columns',
                            'active' => ['projects.kanban.all'],
                        ],
                        [
                            'label' => 'Kalender tim',
                            'route' => 'team.calendar',
                            'icon' => 'calendar',
                            'active' => ['team.calendar'],
                            'roles' => [User::ROLE_DIRECTOR, User::ROLE_SUPERADMIN],
                            'tour' => 'team-calendar-nav',
                        ],
                    ],
                ],
                [
                    'label' => 'Dokumen',
                    'route' => 'archive.index',
                    'icon' => 'archive',
                    'active' => ['archive.*'],
                    'gate' => 'module.archive',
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
                    'label' => 'Uang masuk',
                    'route' => 'finance.invoices.index',
                    'icon' => 'receipt',
                    'active' => ['finance.invoices.*'],
                ],
                [
                    'label' => 'Uang keluar',
                    'icon' => 'banknote',
                    'tabs' => [
                        [
                            'label' => 'Tagihan vendor',
                            'route' => 'finance.bills.index',
                            'icon' => 'receipt',
                            'active' => ['finance.bills.*'],
                        ],
                        [
                            'label' => 'Biaya rutin',
                            'route' => 'finance.recurring.index',
                            'icon' => 'repeat',
                            'active' => ['finance.recurring.*'],
                        ],
                        [
                            'label' => 'Pengajuan tim',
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
                    ],
                ],
                [
                    'label' => 'Transaksi',
                    'icon' => 'list-checks',
                    'tabs' => [
                        [
                            'label' => 'Transaksi',
                            'route' => 'finance.transactions.index',
                            'icon' => 'list-checks',
                            'active' => ['finance.transactions.*'],
                        ],
                        [
                            'label' => 'Rekening & kas',
                            'route' => 'finance.accounts.index',
                            'icon' => 'landmark',
                            'active' => ['finance.accounts.*'],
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
                [
                    'label' => 'Laporan',
                    'icon' => 'chart',
                    'tabs' => [
                        [
                            'label' => 'Laba rugi',
                            'route' => 'finance.reports.profit-loss',
                            'icon' => 'chart',
                            'active' => ['finance.reports.profit-loss'],
                        ],
                        [
                            'label' => 'Arus kas',
                            'route' => 'finance.reports.cash-flow',
                            'icon' => 'landmark',
                            'active' => ['finance.reports.cash-flow'],
                        ],
                        [
                            'label' => 'Per proyek',
                            'route' => 'finance.projects',
                            'icon' => 'folder',
                            'active' => ['finance.projects'],
                        ],
                        [
                            'label' => 'Anggaran',
                            'route' => 'finance.budget',
                            'icon' => 'target',
                            'active' => ['finance.budget'],
                        ],
                    ],
                ],
            ],
        ],

        'company' => [
            'key' => 'company',
            'label' => 'Perusahaan',
            'description' => 'Absensi, cuti, inventaris, kontrak, dan tim.',
            'icon' => 'building',
            'route' => 'attendances.index',
            'enabled' => true,
            'routes' => ['attendances.*', 'leaves.*', 'assets.*', 'contracts.*', 'users.*', 'access.*', 'company.*'],
            'sidebar' => [
                [
                    'label' => 'Kehadiran',
                    'gate' => 'module.attendance',
                    'icon' => 'clock',
                    'tabs' => [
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
                    ],
                ],
                [
                    'label' => 'Inventaris',
                    'gate' => 'module.assets',
                    'route' => 'assets.index',
                    'icon' => 'package',
                    'active' => ['assets.*'],
                ],
                [
                    'label' => 'Kontrak',
                    'route' => 'contracts.index',
                    'icon' => 'file-text',
                    'active' => ['contracts.*'],
                    'gate' => 'manage-contracts',
                ],
                [
                    'label' => 'Tim & pengaturan',
                    'icon' => 'settings',
                    'tabs' => [
                        [
                            'label' => 'Pengguna',
                            'route' => 'users.index',
                            'icon' => 'users',
                            'active' => ['users.*'],
                            'gate' => 'module.users',
                        ],
                        [
                            'label' => 'Hak akses',
                            'route' => 'access.index',
                            'icon' => 'shield',
                            'active' => ['access.*'],
                            'gate' => 'module.users',
                        ],
                        [
                            'label' => 'Pengaturan perusahaan',
                            'route' => 'company.settings',
                            'icon' => 'settings',
                            'active' => ['company.settings'],
                            'gate' => 'manage-company',
                        ],
                    ],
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
        ['label' => 'Ajukan cuti atau izin', 'route' => 'leaves.index', 'icon' => 'sun', 'gate' => 'module.attendance'],
        ['label' => 'Transaksi baru', 'route' => 'finance.transactions.create', 'icon' => 'wallet', 'gate' => 'manage-finance'],
        ['label' => 'Pengguna baru', 'route' => 'users.create', 'icon' => 'user-plus', 'gate' => 'module.users'],
    ],
];
