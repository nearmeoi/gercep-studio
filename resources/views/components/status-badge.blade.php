@props(['type', 'status', 'label' => null])

@php
    $classes = [
        'client' => [
            'baru' => 'badge-blue',
            'dihubungi' => 'badge-teal',
            'negosiasi' => 'badge-yellow',
            'deal' => 'badge-green',
            'gagal' => 'badge-red',
        ],
        'project' => [
            'berjalan' => 'badge-blue',
            'selesai' => 'badge-green',
            'tertunda' => 'badge-yellow',
        ],
        'task' => [
            'belum' => 'badge-gray',
            'berjalan' => 'badge-blue',
            'ditinjau' => 'badge-purple',
            'done' => 'badge-green',
            'terhambat' => 'badge-red',
        ],
        'commission' => [
            'belum_dibayar' => 'badge-yellow',
            'sudah_dibayar' => 'badge-green',
        ],
        'source' => [
            'direct' => 'badge-gray',
            'referral' => 'badge-purple',
        ],
        'role' => [
            'superadmin' => 'badge-teal',
            'director' => 'badge-purple',
            'staff' => 'badge-blue',
        ],
    ];

    $labels = [
        'client' => ['baru' => 'Baru', 'dihubungi' => 'Dihubungi', 'negosiasi' => 'Negosiasi', 'deal' => 'Deal', 'gagal' => 'Gagal'],
        'project' => ['berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'tertunda' => 'Tertunda'],
        'task' => ['belum' => 'Belum', 'berjalan' => 'Berjalan', 'ditinjau' => 'Ditinjau', 'done' => 'Done', 'terhambat' => 'Terhambat'],
        'commission' => ['belum_dibayar' => 'Belum Dibayar', 'sudah_dibayar' => 'Sudah Dibayar'],
        'source' => ['direct' => 'Direct', 'referral' => 'Referral'],
        'role' => ['superadmin' => 'Superadmin', 'director' => 'Direktur / Admin', 'staff' => 'Staff'],
    ];

    $class = $classes[$type][$status] ?? 'badge-gray';
    $text = $label ?? ($labels[$type][$status] ?? ucfirst((string) $status));
@endphp

<span {{ $attributes->merge(['class' => "badge {$class}"]) }}>{{ $text }}</span>
