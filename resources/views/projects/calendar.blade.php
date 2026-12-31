@extends('layouts.app')

@section('title', 'Kalender · '.$project->name)
@section('section', 'Proyek')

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
    <x-project-header :project="$project" />

    <x-project-tabs :project="$project" />

    <div class="card overflow-hidden" data-tour="project-calendar">
        <div class="flex items-center gap-1 px-5 py-3">
            <h2 class="card-title flex-1">{{ $month->translatedFormat('F Y') }}</h2>
            @unless ($month->isSameMonth(today()))
                <a href="{{ route('projects.calendar', $project) }}" class="btn-ghost btn-sm">Bulan ini</a>
            @endunless
            <a href="{{ route('projects.calendar', ['project' => $project, 'month' => $prevMonth]) }}" class="icon-btn" aria-label="Bulan sebelumnya"><x-icon name="chevron-left" class="h-4 w-4" /></a>
            <a href="{{ route('projects.calendar', ['project' => $project, 'month' => $nextMonth]) }}" class="icon-btn" aria-label="Bulan berikutnya"><x-icon name="chevron-right" class="h-4 w-4" /></a>
        </div>
        <div class="grid grid-cols-7 border-b border-line bg-surface-muted">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day)
                <div class="px-2 py-2.5 text-center text-xs font-medium text-faint">{{ $day }}</div>
            @endforeach
        </div>

        <div class="grid grid-cols-7">
            @for ($date = $gridStart->copy(); $date->lte($gridEnd); $date->addDay())
                @php $dayEvents = $eventsByDate->get($date->toDateString(), collect()); @endphp
                <div class="min-h-[104px] border-b border-r border-line-soft p-2 {{ $date->month !== $month->month ? 'bg-surface-muted/60' : 'bg-white' }} {{ $date->isToday() ? 'ring-1 ring-inset ring-brand-300' : '' }}">
                    <div class="flex items-center justify-between gap-1">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full text-xs font-semibold {{ $date->isToday() ? 'bg-brand-500 text-white' : ($date->month !== $month->month ? 'text-faint' : 'text-subtle') }}">{{ $date->day }}</span>
                        @if ($dayEvents->isNotEmpty())
                            <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                        @endif
                    </div>
                    <div class="mt-1.5 space-y-1">
                        @foreach ($dayEvents->take(2) as $event)
                            <a href="{{ $event['url'] }}" class="block truncate rounded px-1.5 py-1 text-xs font-medium leading-4 {{ $event['type'] === 'milestone' ? 'bg-amber-50 text-amber-800' : ($event['type'] === 'deadline' ? 'bg-rose-50 text-rose-700' : 'bg-brand-50 text-brand-700') }}" title="{{ $event['title'] }} · {{ $event['subtitle'] }}">{{ $event['title'] }}</a>
                        @endforeach
                        @if ($dayEvents->count() > 2)
                            <p class="px-1 text-xs font-semibold text-faint">+{{ $dayEvents->count() - 2 }} lagi</p>
                        @endif
                    </div>
                </div>
            @endfor
        </div>
    </div>

    <div class="flex flex-wrap gap-x-5 gap-y-2 px-1 text-[13px] text-muted">
        <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-brand-500"></span>Tenggat tugas</span>
        <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>Tahap</span>
        <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span>Deadline proyek</span>
    </div>
</div>
@endsection
