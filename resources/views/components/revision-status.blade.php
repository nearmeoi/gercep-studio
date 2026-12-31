@props(['status' => 'diajukan'])

@php
    $map = [
        'diajukan' => ['label' => 'Diajukan', 'icon' => 'send', 'class' => 'badge-amber'],
        'diproses' => ['label' => 'Diproses', 'icon' => 'timer', 'class' => 'badge-blue'],
        'selesai' => ['label' => 'Selesai', 'icon' => 'check-circle', 'class' => 'badge-green'],
        'ditolak' => ['label' => 'Ditolak', 'icon' => 'x', 'class' => 'badge-red'],
    ];

    $meta = $map[$status] ?? $map['diajukan'];
@endphp

<span {{ $attributes->merge(['class' => "badge {$meta['class']}"]) }}>
    <x-icon :name="$meta['icon']" class="h-3.5 w-3.5" />
    {{ $meta['label'] }}
</span>
