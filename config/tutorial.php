<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tur singkat
    |--------------------------------------------------------------------------
    |
    | Muncul sekali di Beranda dan bisa dilewati kapan saja. Jaga tetap pendek:
    | fitur per modul cukup dijelaskan lewat halaman kosong dan teks bantuan.
    |
    */
    'steps' => [
        [
            'id' => 'my-work',
            'route' => 'dashboard',
            'target' => '[data-tour="my-work"]',
            'title' => 'Mulai hari dari sini',
            'body' => 'Tugas Anda diurutkan dari tenggat terdekat, jadi Anda langsung tahu apa yang perlu dikerjakan.',
            'placement' => 'right',
        ],
        [
            'id' => 'modules',
            'route' => 'dashboard',
            'target' => '[data-tour="rail-modules"]',
            'target_mobile' => '[data-tour="mobile-modules"]',
            'title' => 'Pindah modul sekali klik',
            'body' => 'Semua modul yang bisa Anda buka ada di sini. Tiap modul punya warna sendiri supaya posisi Anda mudah dikenali.',
            'placement' => 'right',
            'drawer' => true,
        ],
        [
            'id' => 'quick-create',
            'route' => 'dashboard',
            'target' => '[data-tour="quick-create"]',
            'title' => 'Tambah data dari mana saja',
            'body' => 'Tombol Buat selalu ada di atas: klien, proyek, dokumen, dan lainnya tanpa berpindah halaman dulu.',
            'placement' => 'bottom',
        ],
        [
            'id' => 'notifications',
            'route' => 'dashboard',
            'target' => '[data-tour="notifications"]',
            'target_mobile' => '[data-tour="mobile-notifications"]',
            'title' => 'Yang perlu ditindaklanjuti',
            'body' => 'Lonceng hanya berisi hal penting: follow-up terlambat dan revisi baru dari klien.',
            'placement' => 'right',
            'drawer' => true,
        ],
        [
            'id' => 'closing',
            'route' => 'dashboard',
            'title' => 'Siap dipakai!',
            'body' => 'Tur ini bisa diulang kapan saja lewat Pengaturan. Selamat bekerja.',
            'final' => true,
        ],
    ],
];
