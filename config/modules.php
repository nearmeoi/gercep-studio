<?php

use App\Models\User;

return [
    /*
    |--------------------------------------------------------------------------
    | Registry Modul Gercep Studio
    |--------------------------------------------------------------------------
    |
    | Satu sumber kebenaran untuk kartu portal, sidebar kontekstual,
    | pencarian global, dan langkah tutorial. Modul yang belum siap ditandai
    | enabled => false sehingga tidak muncul di antarmuka mana pun.
    |
    */
    'modules' => [
        'dashboard' => [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'description' => 'Ringkasan pipeline, follow-up, dan progres proyek.',
            'icon' => 'dashboard',
            'image' => 'images/portal/dashboard.jpg',
            'route' => 'dashboard',
            'gate' => 'module.dashboard',
            'enabled' => true,
            'tint' => 'info',
            'routes' => ['dashboard'],
            'sidebar' => [
                [
                    'label' => 'Ringkasan',
                    'route' => 'dashboard',
                    'icon' => 'dashboard',
                    'active' => ['dashboard'],
                ],
                [
                    'label' => 'Klien',
                    'route' => 'clients.index',
                    'icon' => 'users',
                    'active' => ['clients.*'],
                    'badge' => 'overdue',
                ],
                [
                    'label' => 'Proyek',
                    'route' => 'projects.index',
                    'icon' => 'folder',
                    'active' => ['projects.*', 'tasks.*', 'milestones.*', 'revisions.*'],
                    'badge' => 'projects',
                ],
            ],
        ],

        'clients' => [
            'key' => 'clients',
            'label' => 'Klien',
            'description' => 'Catat lead, follow-up, dan status pipeline klien.',
            'icon' => 'users',
            'image' => 'images/portal/klien.jpg',
            'route' => 'clients.index',
            'gate' => 'module.clients',
            'enabled' => true,
            'tint' => 'teal',
            'routes' => ['clients.*'],
            'sidebar' => [
                [
                    'label' => 'Daftar klien',
                    'route' => 'clients.index',
                    'icon' => 'users',
                    'active' => ['clients.index', 'clients.show', 'clients.edit', 'clients.projects.*', 'clients.follow-ups.*'],
                    'exclude_query' => ['overdue'],
                    'badge' => 'clients',
                ],
                [
                    'label' => 'Follow-up terlambat',
                    'route' => 'clients.index',
                    'params' => ['overdue' => 1],
                    'icon' => 'bell',
                    'active' => ['clients.index'],
                    'query' => ['overdue'],
                    'badge' => 'overdue',
                ],
                [
                    'label' => 'Klien baru',
                    'route' => 'clients.create',
                    'icon' => 'user-plus',
                    'active' => ['clients.create', 'clients.projects.create'],
                ],
            ],
        ],

        'relations' => [
            'key' => 'relations',
            'label' => 'Relasi',
            'description' => 'Kelola jaringan kontak, interaksi, dan pipeline referral.',
            'icon' => 'link',
            'route' => 'relations.index',
            'gate' => 'module.relations',
            'enabled' => true,
            'tint' => 'teal',
            'routes' => ['relations.*', 'referrals.*'],
            'sidebar' => [
                [
                    'label' => 'Database relasi',
                    'route' => 'relations.index',
                    'icon' => 'users',
                    'active' => ['relations.index', 'relations.show', 'relations.edit'],
                    'exclude_query' => ['import'],
                    'badge' => 'relations',
                ],
                [
                    'label' => 'Pipeline referral',
                    'route' => 'referrals.index',
                    'icon' => 'trending-up',
                    'active' => ['referrals.*'],
                    'badge' => 'referrals',
                ],
                [
                    'label' => 'Tambah relasi',
                    'route' => 'relations.create',
                    'icon' => 'user-plus',
                    'active' => ['relations.create'],
                ],
                [
                    'label' => 'Impor relasi',
                    'route' => 'relations.index',
                    'params' => ['import' => 1],
                    'icon' => 'upload',
                    'active' => ['relations.index'],
                    'query' => ['import'],
                ],
            ],
        ],

        'projects' => [
            'key' => 'projects',
            'label' => 'Proyek',
            'description' => 'Kelola proyek, tugas, tim, dan papan Kanban.',
            'icon' => 'folder',
            'image' => 'images/portal/proyek.jpg',
            'route' => 'projects.index',
            'gate' => 'module.projects',
            'enabled' => true,
            'tint' => 'purple',
            'routes' => ['projects.*', 'tasks.*', 'milestones.*', 'revisions.*', 'team.calendar'],
            'sidebar' => [
                [
                    'label' => 'Daftar proyek',
                    'route' => 'projects.index',
                    'icon' => 'folder',
                    'active' => [
                        'projects.index', 'projects.show', 'projects.create', 'projects.edit',
                        'projects.weekly', 'projects.report', 'projects.calendar', 'projects.kanban',
                        'projects.team', 'projects.team.*', 'projects.archive', 'projects.archive.*', 'projects.finance',
                        'projects.finance.*', 'projects.tasks.*', 'tasks.*', 'milestones.*', 'revisions.*',
                    ],
                    'badge' => 'projects',
                ],
                [
                    'label' => 'Kanban lintas proyek',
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
                    'label' => 'Proyek baru',
                    'route' => 'projects.create',
                    'icon' => 'plus',
                    'active' => ['projects.create'],
                ],
            ],
        ],

        'archive' => [
            'key' => 'archive',
            'label' => 'Arsip',
            'description' => 'Semua dokumen proyek dalam satu arsip terpusat.',
            'icon' => 'archive',
            'image' => 'images/portal/arsip.jpg',
            'route' => 'archive.index',
            'gate' => 'module.archive',
            'enabled' => true,
            'tint' => 'warning',
            'routes' => ['archive.*'],
            'sidebar' => [
                [
                    'label' => 'Semua dokumen',
                    'route' => 'archive.index',
                    'icon' => 'archive',
                    'active' => ['archive.index'],
                    'exclude_query' => ['upload'],
                    'badge' => 'documents',
                ],
                [
                    'label' => 'Unggah dokumen',
                    'route' => 'archive.index',
                    'params' => ['upload' => 1],
                    'icon' => 'upload',
                    'active' => ['archive.index'],
                    'query' => ['upload'],
                ],
            ],
        ],

        'finance' => [
            'key' => 'finance',
            'label' => 'Keuangan',
            'description' => 'Ringkasan, transaksi, cadangan, dan kategori keuangan.',
            'icon' => 'wallet',
            'image' => 'images/portal/keuangan.jpg',
            'route' => 'finance.index',
            'gate' => 'module.finance',
            'enabled' => true,
            'tint' => 'danger',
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

        'users' => [
            'key' => 'users',
            'label' => 'Pengguna',
            'description' => 'Kelola akun, role, dan akses anggota tim.',
            'icon' => 'user',
            'image' => 'images/portal/pengguna.jpg',
            'route' => 'users.index',
            'gate' => 'module.users',
            'enabled' => true,
            'tint' => 'success',
            'routes' => ['users.*'],
            'sidebar' => [
                [
                    'label' => 'Daftar Pengguna',
                    'route' => 'users.index',
                    'params' => ['daftar' => 1],
                    'icon' => 'list',
                    'active' => ['users.index'],
                    'query' => ['daftar'],
                    'badge' => 'users',
                ],
                [
                    'label' => 'Tambah Pengguna',
                    'route' => 'users.create',
                    'icon' => 'user-plus',
                    'active' => ['users.create'],
                ],
            ],
        ],
    ],

    'account' => [
        [
            'label' => 'Profil saya',
            'description' => 'Ubah data dan reset password sendiri.',
            'route' => 'users.edit',
            'icon' => 'settings',
            'gate' => 'module.users',
            'current_user' => true,
        ],
    ],
];
