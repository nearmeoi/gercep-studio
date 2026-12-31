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
        'interest' => [
            'panas' => 'badge-purple',
            'hangat' => 'badge-blue',
            'dingin' => 'badge-gray',
            'tidak' => 'badge-red',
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
            'finance' => 'badge-green',
            'staff' => 'badge-blue',
        ],
        'invoice' => [
            'draft' => 'badge-gray',
            'terkirim' => 'badge-blue',
            'sebagian' => 'badge-yellow',
            'terlambat' => 'badge-red',
            'lunas' => 'badge-green',
            'batal' => 'badge-gray',
        ],
        'bill' => [
            'belum' => 'badge-gray',
            'segera' => 'badge-yellow',
            'terlambat' => 'badge-red',
            'lunas' => 'badge-green',
        ],
        'claim' => [
            'diajukan' => 'badge-yellow',
            'disetujui' => 'badge-blue',
            'dibayar' => 'badge-green',
            'ditolak' => 'badge-red',
        ],
        'leave' => [
            'diajukan' => 'badge-yellow',
            'disetujui' => 'badge-green',
            'ditolak' => 'badge-red',
        ],
        'asset' => [
            'baik' => 'badge-green',
            'perlu_servis' => 'badge-yellow',
            'rusak' => 'badge-red',
            'dilepas' => 'badge-gray',
        ],
        'contract' => [
            'belum_ttd' => 'badge-yellow',
            'ttd' => 'badge-green',
            'aktif' => 'badge-green',
            'segera' => 'badge-yellow',
            'berakhir' => 'badge-gray',
        ],
        'payroll' => [
            'draft' => 'badge-gray',
            'dibayar' => 'badge-green',
        ],
        'quote' => [
            'draft' => 'badge-gray',
            'terkirim' => 'badge-blue',
            'diterima' => 'badge-green',
            'ditolak' => 'badge-red',
        ],
    ];

    $labels = [
        'interest' => \App\Models\Client::INTERESTS,
        'client' => ['baru' => 'Baru', 'dihubungi' => 'Dihubungi', 'negosiasi' => 'Negosiasi', 'deal' => 'Deal', 'gagal' => 'Gagal'],
        'project' => ['berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'tertunda' => 'Tertunda'],
        'task' => ['belum' => 'Belum', 'berjalan' => 'Berjalan', 'ditinjau' => 'Ditinjau', 'done' => 'Done', 'terhambat' => 'Terhambat'],
        'commission' => ['belum_dibayar' => 'Belum Dibayar', 'sudah_dibayar' => 'Sudah Dibayar'],
        'source' => ['direct' => 'Direct', 'referral' => 'Referral'],
        'role' => ['superadmin' => 'Superadmin', 'director' => 'Direktur / Admin', 'finance' => 'Staf Keuangan', 'staff' => 'Staff'],
        'invoice' => \App\Models\Invoice::DISPLAY_STATUSES,
        'quote' => \App\Models\Quote::STATUSES,
        'bill' => \App\Models\Bill::DISPLAY_STATUSES,
        'claim' => \App\Models\ExpenseClaim::STATUSES,
        'leave' => \App\Models\LeaveRequest::STATUSES,
        'asset' => \App\Models\Asset::CONDITIONS,
        'contract' => \App\Models\Contract::FILTERS + ['ttd' => 'Sudah ditandatangani'],
        'payroll' => \App\Models\PayrollRun::STATUSES,
    ];

    $class = $classes[$type][$status] ?? 'badge-gray';
    $text = $label ?? ($labels[$type][$status] ?? ucfirst((string) $status));
@endphp

<span {{ $attributes->merge(['class' => "badge {$class}"]) }}>{{ $text }}</span>
