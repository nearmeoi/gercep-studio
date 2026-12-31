@extends('layouts.print')

@php
    use App\Support\Rupiah;

    $project = $order->project;
    // Surat lama belum menyimpan peran; ambil dari daftar tim proyek.
    $role = $order->role ?? $project->members()->whereKey($order->user_id)->first()?->pivot->project_role;
    $role = $role === 'Anggota' ? null : $role;
    $company_name = $company['company_name'];
@endphp

@section('title', 'SPK '.$order->number)
@section('back', auth()->user()->can('viewDocuments', $project) ? route('projects.archive', $project) : route('dashboard'))

@section('doc')
    <h1>Surat Perintah Kerja</h1>
    <p>{{ $order->number }}</p>
@endsection

@section('content')
    <p style="margin: 24px 0 0">{{ $company_name }} dengan ini memberi perintah kerja kepada:</p>

    <div class="grid" style="margin-top: 14px">
        <div>
            <div class="label">Nama</div>
            <div class="value">{{ $order->user?->name ?? 'Anggota tim' }}<small>{{ $order->user?->employee_code }}</small></div>
        </div>
        <div>
            <div class="label">Tanggal surat</div>
            <div class="value">{{ $order->issue_date->translatedFormat('d F Y') }}</div>
        </div>
        <div>
            <div class="label">Proyek</div>
            <div class="value">{{ $project->name }}<small>{{ $project->client ? 'Klien: '.($project->client->company ?: $project->client->name) : '' }}</small></div>
        </div>
        <div>
            <div class="label">Penanggung jawab proyek</div>
            <div class="value">{{ $project->manager?->name ?? '-' }}</div>
        </div>
        <div>
            <div class="label">Mulai</div>
            <div class="value">{{ ($project->start_date ?? $order->issue_date)->translatedFormat('d F Y') }}</div>
        </div>
        <div>
            <div class="label">Selesai</div>
            <div class="value">{{ $project->deadline?->translatedFormat('d F Y') ?? 'Mengikuti jadwal proyek' }}</div>
        </div>
        @if ($role)
            <div style="grid-column: 1 / -1">
                <div class="label">Peran dalam proyek</div>
                <div class="value">{{ $role }}</div>
            </div>
        @endif
        @if ($order->scope)
            <div style="grid-column: 1 / -1">
                <div class="label">Lingkup pekerjaan</div>
                <div class="value" style="font-weight: 400">{{ $order->scope }}</div>
            </div>
        @endif
        @if ($order->amount)
            <div style="grid-column: 1 / -1">
                <div class="label">Terbilang</div>
                <div class="value">{{ ucfirst(Rupiah::words($order->amount)) }} rupiah</div>
            </div>
        @endif
    </div>

    @if ($order->amount)
        <div class="sums"><div class="grand"><span>Bayaran</span><span>{{ Rupiah::format($order->amount) }}</span></div></div>
    @endif

    <p class="note">Pekerjaan dilaksanakan sesuai lingkup dan jadwal di atas. Perubahan lingkup, jadwal, atau bayaran perlu disetujui kedua pihak lebih dulu.</p>

    <div class="grid" style="text-align: center; break-inside: avoid">
        @foreach (['Pemberi perintah' => $order->signer?->name ?? $company_name, 'Penerima perintah' => $order->user?->name ?? ''] as $label => $name)
            <div>
                <div class="label">{{ $label }}</div>
                <div style="height: 72px"></div>
                <div class="value" style="border-top: 1px solid #d3c8e6; padding-top: 6px">{{ $name }}</div>
            </div>
        @endforeach
    </div>
@endsection
