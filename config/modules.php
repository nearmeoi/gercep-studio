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
            'routes' => ['dashboard', 'profile.*'],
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
            'description' => 'Klien, follow-up, relasi, dan komisi referral.',
            'icon' => 'target',
            'route' => 'clients.index',
            'gate' => 'module.clients',
            'enabled' => true,
            'routes' => ['clients.*', 'relations.*', 'referrals.*'],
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
                    'gate' => 'module.relations',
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
            'description' => 'Ringkasan, transaksi, cadangan, dan kategori keuangan.',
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
                    'label' => 'Transaksi',
                    'route' => 'finance.transactions.index',
                    'icon' => 'list-checks',
                    'active' => ['finance.transactions.*'],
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
            'description' => 'Akun, role, dan akses anggota tim.',
            'icon' => 'building',
            'route' => 'users.index',
            'gate' => 'module.users',
            'enabled' => true,
            'routes' => ['users.*'],
            'sidebar' => [
                [
                    'label' => 'Pengguna',
                    'route' => 'users.index',
                    'icon' => 'users',
                    'active' => ['users.*'],
                    'badge' => 'users',
                ],
            ],
        ],
    ],

    // Isi tombol "Buat" dan fungsi cepat di pencarian global.
    'actions' => [
        ['label' => 'Klien baru', 'route' => 'clients.create', 'icon' => 'users', 'gate' => 'module.clients'],
        ['label' => 'Relasi baru', 'route' => 'relations.create', 'icon' => 'link', 'gate' => 'module.relations'],
        ['label' => 'Proyek baru', 'route' => 'projects.create', 'icon' => 'folder', 'gate' => 'module.projects'],
        ['label' => 'Unggah dokumen', 'route' => 'archive.index', 'params' => ['upload' => 1], 'icon' => 'upload', 'gate' => 'module.archive'],
        ['label' => 'Transaksi baru', 'route' => 'finance.transactions.create', 'icon' => 'wallet', 'gate' => 'manage-finance'],
        ['label' => 'Pengguna baru', 'route' => 'users.create', 'icon' => 'user-plus', 'gate' => 'module.users'],
    ],
];
