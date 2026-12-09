@extends('layouts.app')

@section('title', 'Kalender tim')
@section('section', 'Kalender')

@php
    $monthStart = $month->copy()->startOfMonth();
    $gridStart = $monthStart->copy()->startOfWeek(\Illuminate\Support\Carbon::MONDAY);
    $gridEnd = $month->copy()->endOfMonth()->endOfWeek(\Illuminate\Support\Carbon::SUNDAY);
    $eventsByDate = $events->groupBy('date');
    $prevMonth = $month->copy()->subMonthNoOverflow()->format('Y-m');
    $nextMonth = $month->copy()->addMonthNoOverflow()->format('Y-m');
@endphp

@section('content')
<div class="space-y-5">
    <div>
        <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
            <a href="{{ route('dashboard') }}" class="hover:text-subtle">Dashboard</a>
            <span>/</span>
            <span>Kalender tim</span>
        </div>
        <div class="mt-2 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-[26px] font-semibold tracking-[-0.03em] text-ink">Kalender tim</h1>
                    <span class="badge badge-gray"><x-icon name="lock" class="h-2.5 w-2.5" />Admin</span>
                </div>
                <p class="mt-1 text-[13px] text-muted">Semua tenggat tugas, milestone, dan deadline lintas proyek dalam satu kalender.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('team.calendar', ['month' => $prevMonth]) }}" class="btn-secondary btn-sm" aria-label="Bulan sebelumnya">
                    <x-icon name="chevron-left" class="h-3.5 w-3.5" />
                </a>
                <span class="min-w-[132px] text-center text-[12px] font-semibold text-ink">{{ $month->translatedFormat('F Y') }}</span>
                <a href="{{ route('team.calendar', ['month' => $nextMonth]) }}" class="btn-secondary btn-sm" aria-label="Bulan berikutnya">
                    <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
                <a href="{{ route('team.calendar') }}" class="btn-ghost btn-sm">Bulan ini</a>
            </div>
        </div>
    </div>

    <div class="card overflow-hidden" data-tour="team-calendar">
        <div class="grid grid-cols-7 border-b border-line bg-surface-muted">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day)
                <div class="px-2 py-2.5 text-center text-[10px] font-bold uppercase tracking-[0.06em] text-faint">{{ $day }}</div>
            @endforeach
        </div>

        <div class="grid grid-cols-7">
            @for ($date = $gridStart->copy(); $date->lte($gridEnd); $date->addDay())
                @php $dayEvents = $eventsByDate->get($date->toDateString(), collect()); @endphp
                <div class="min-h-[116px] border-b border-r border-line-soft p-2 {{ $date->month !== $month->month ? 'bg-surface-muted/60' : 'bg-white' }} {{ $date->isToday() ? 'ring-1 ring-inset ring-brand-300' : '' }}">
                    <div class="flex items-center justify-between gap-1">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full text-[10.5px] font-semibold {{ $date->isToday() ? 'bg-brand-500 text-white' : ($date->month !== $month->month ? 'text-faint' : 'text-subtle') }}">{{ $date->day }}</span>
                        @if ($dayEvents->isNotEmpty())
                            <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                        @endif
                    </div>
                    <div class="mt-1.5 space-y-1">
                        @foreach ($dayEvents->take(3) as $event)
                            <a href="{{ $event['url'] }}" class="block truncate rounded px-1.5 py-1 text-[9.5px] font-medium leading-4 {{ $event['type'] === 'milestone' ? 'bg-amber-50 text-amber-800' : ($event['type'] === 'deadline' ? 'bg-rose-50 text-rose-700' : 'bg-brand-50 text-brand-700') }}" title="{{ $event['title'] }} · {{ $event['subtitle'] }}">{{ $event['title'] }}</a>
                        @endforeach
                        @if ($dayEvents->count() > 3)
                            <p class="px-1 text-[9px] font-semibold text-faint">+{{ $dayEvents->count() - 3 }} lagi</p>
                        @endif
                    </div>
                </div>
            @endfor
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="card flex items-center gap-3 p-4">
            <span class="h-2.5 w-2.5 rounded-full bg-brand-500"></span>
            <div>
                <p class="text-[11.5px] font-semibold text-ink">Tenggat tugas</p>
                <p class="text-[10px] text-muted">{{ $events->where('type', 'task')->count() }} item bulan ini</p>
            </div>
        </div>
        <div class="card flex items-center gap-3 p-4">
            <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
            <div>
                <p class="text-[11.5px] font-semibold text-ink">Milestone</p>
                <p class="text-[10px] text-muted">{{ $events->where('type', 'milestone')->count() }} item bulan ini</p>
            </div>
        </div>
        <div class="card flex items-center gap-3 p-4">
            <span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span>
            <div>
                <p class="text-[11.5px] font-semibold text-ink">Deadline proyek</p>
                <p class="text-[10px] text-muted">{{ $events->where('type', 'deadline')->count() }} item bulan ini</p>
            </div>
        </div>
    </div>
</div>
@endsection
