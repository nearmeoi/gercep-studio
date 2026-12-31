@props(['project'])

{{-- Kepala yang sama di semua tab proyek, supaya hanya isinya yang berganti. --}}
<div {{ $attributes }}>
    @if (auth()->user()->can('view', $project))
        <x-back :href="route('projects.index')" label="Proyek" />
    @else
        <x-back :href="route('finance.projects')" label="Keuangan per proyek" />
    @endif
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="page-title">{{ $project->name }}</h1>
                <x-status-badge type="project" :status="$project->status" />
                @if ($project->isArchived())
                    <span class="badge"><x-icon name="archive" class="h-3 w-3" />Diarsipkan</span>
                @endif
                {{ $badge ?? '' }}
            </div>
            <p class="mt-1 text-[13.5px] text-muted">
                @if ($project->client)
                    <a href="{{ route('clients.show', $project->client) }}" class="hover:text-ink">{{ $project->client->company ?: $project->client->name }}</a>
                @else
                    Tanpa klien
                @endif
                @if ($project->deadline)
                    · sampai {{ $project->deadline->translatedFormat('d M Y') }}
                @endif
            </p>
        </div>
        <div class="flex shrink-0 items-center gap-1.5">{{ $slot }}</div>
    </div>
</div>
