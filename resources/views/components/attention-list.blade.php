@props(['attention', 'limit' => null])

@php
    $rows = collect();
    foreach ($attention['tasks'] as $task) {
        $rows->push(['url' => $task['url'], 'icon' => $task['icon'], 'tone' => $task['tone'], 'title' => $task['label'], 'meta' => null, 'count' => $task['count']]);
    }
    foreach ($attention['revisions'] as $revision) {
        $rows->push(['url' => route('projects.show', $revision->project_id).'#revisi', 'icon' => 'message', 'tone' => 'badge-amber', 'title' => $revision->title, 'meta' => 'Revisi klien · '.$revision->project?->name, 'count' => null]);
    }
    foreach ($attention['overdue'] as $client) {
        $rows->push(['url' => route('clients.show', $client), 'icon' => 'clock', 'tone' => 'badge-red', 'title' => $client->name, 'meta' => 'Follow-up terlambat '.(int) $client->next_follow_up_date->diffInDays(today()).' hari', 'count' => null]);
    }
    $hidden = $limit ? max(0, $rows->count() - $limit) : 0;
@endphp

@if ($rows->isEmpty())
    <p class="px-3 pb-3 pt-1 text-[13.5px] text-muted">Semua beres. Tidak ada yang menunggu tindakan Anda.</p>
@else
    @foreach ($limit ? $rows->take($limit) : $rows as $row)
        <a href="{{ $row['url'] }}" class="row-link">
            <span class="badge {{ $row['tone'] }} h-9 w-9 shrink-0 justify-center rounded-xl px-0"><x-icon :name="$row['icon']" class="h-4 w-4" /></span>
            <span class="min-w-0 flex-1">
                <span class="block text-[13.5px] font-semibold leading-5 text-ink {{ $row['meta'] ? 'truncate' : '' }}">{{ $row['title'] }}</span>
                @if ($row['meta'])
                    <span class="block truncate text-xs text-muted">{{ $row['meta'] }}</span>
                @endif
            </span>
            @if ($row['count'])
                <span class="text-[13.5px] font-bold tabular-nums text-subtle">{{ $row['count'] }}</span>
            @endif
        </a>
    @endforeach
    @if ($hidden > 0)
        <button type="button" class="menu-item justify-center text-brand-600" @click="notificationsOpen = true">Lihat {{ $hidden }} lainnya</button>
    @elseif ($attention['overdue_count'] > $attention['overdue']->count())
        <a href="{{ route('clients.index', ['overdue' => 1]) }}" class="menu-item justify-center text-brand-600">Semua follow-up terlambat ({{ $attention['overdue_count'] }})</a>
    @endif
@endif
