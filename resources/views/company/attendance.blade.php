@extends('layouts.app')

@section('title', 'Absensi')
@section('section', 'Perusahaan')

@section('content')
<div class="space-y-5">
    <x-page-header title="Absensi" :crumbs="['Perusahaan' => route('attendances.index')]" description="Satu ketuk saat mulai, satu ketuk saat selesai." />

    <section class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3.5">
            <span class="icon-tile"><x-icon :name="$current === null ? 'sun' : ($current->isOpen() ? 'timer' : 'check-circle')" class="h-5 w-5" /></span>
            <div>
                <p class="text-[15px] font-semibold text-ink">
                    {{ $current === null ? 'Belum absen hari ini' : ($current->isOpen() ? 'Sedang bekerja' : 'Hari ini selesai') }}
                </p>
                <p class="mt-0.5 text-[13.5px] text-muted">
                    @if ($current === null)
                        {{ today()->translatedFormat('l, d F Y') }}
                    @elseif ($current->isOpen())
                        {{ \App\Models\Attendance::PLACES[$current->place] }} sejak {{ $current->checked_in_at->format('H.i') }}
                    @else
                        {{ $current->checked_in_at->format('H.i') }} – {{ $current->checked_out_at->format('H.i') }}, {{ $current->duration_label }}
                    @endif
                </p>
            </div>
        </div>
        <x-attendance-actions :current="$current" />
    </section>

    <div class="grid items-start gap-4 lg:grid-cols-2">
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-line-soft px-5 py-4">
                <h2 class="card-title">Tim hari ini</h2>
                <span class="badge">{{ $present->count() }} dari {{ $team->count() }} masuk</span>
            </div>
            <div class="divide-y divide-line-soft">
                @foreach ($team as $member)
                    @php $today = $present->get($member->id); @endphp
                    <div class="flex items-center gap-3 px-5 py-3">
                        <x-avatar :user="$member" size="h-8 w-8" text="text-[10px]" />
                        <p class="min-w-0 flex-1 truncate text-[13.5px] font-semibold text-ink">{{ $member->name }}</p>
                        @if ($today)
                            <span class="badge {{ $today->place === 'remote' ? 'badge-blue' : 'badge-green' }}">{{ \App\Models\Attendance::PLACES[$today->place] }}</span>
                        @elseif ($away->has($member->id))
                            <span class="badge badge-amber">Tidak masuk</span>
                        @else
                            <span class="text-xs text-faint">Belum absen</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-line-soft px-5 py-3">
                <h2 class="card-title">Riwayat saya, {{ $month->translatedFormat('F Y') }}</h2>
                <div class="flex">
                    <a href="{{ route('attendances.index', ['bulan' => $month->copy()->subMonth()->format('Y-m')]) }}" class="icon-btn" aria-label="Bulan sebelumnya"><x-icon name="chevron-left" class="h-4 w-4" /></a>
                    <a href="{{ route('attendances.index', ['bulan' => $month->copy()->addMonth()->format('Y-m')]) }}" class="icon-btn" aria-label="Bulan berikutnya"><x-icon name="chevron-right" class="h-4 w-4" /></a>
                </div>
            </div>
            @if ($mine->isEmpty())
                <x-empty-state icon="calendar" title="Belum ada catatan" description="Absen di bulan ini akan muncul di sini." />
            @else
                <div class="max-h-[420px] divide-y divide-line-soft overflow-y-auto">
                    @foreach ($mine as $day)
                        <div class="flex items-center justify-between gap-3 px-5 py-3">
                            <div>
                                <p class="text-[13.5px] font-semibold text-ink">{{ $day->work_date->translatedFormat('l, d M') }}</p>
                                <p class="mt-0.5 text-xs text-muted">{{ \App\Models\Attendance::PLACES[$day->place] }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[13.5px] tabular-nums text-ink">{{ $day->checked_in_at->format('H.i') }} – {{ $day->checked_out_at?->format('H.i') ?? '…' }}</p>
                                <p class="mt-0.5 text-xs text-muted">{{ $day->duration_label ?? ($day->is($current) ? 'Sedang bekerja' : 'Lupa absen pulang') }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    @if ($recap)
        <section class="card overflow-hidden">
            <div class="border-b border-line-soft px-5 py-4">
                <h2 class="card-title">Rekap tim, {{ $month->translatedFormat('F Y') }}</h2>
                <p class="mt-0.5 text-xs text-muted">Dalam hari. Hanya admin yang melihat bagian ini.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="report-table">
                    <thead><tr><th>Anggota</th><th>Kantor</th><th>Remote</th><th>Cuti</th><th>Izin</th><th>Sakit</th></tr></thead>
                    <tbody>
                        @foreach ($recap as $row)
                            <tr><th>{{ $row['user']->name }}</th>@foreach (['kantor', 'remote', 'cuti', 'izin', 'sakit'] as $key)<td>{{ $row[$key] ?: '–' }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
