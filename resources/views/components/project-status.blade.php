@props(['project'])

{{-- Satu tombol yang mengikuti keadaan proyek: selesaikan, buka lagi, atau lanjutkan. --}}
@if ($project->status === \App\Models\Project::STATUS_BERJALAN)
    @php $left = $project->tasks()->where('status', '!=', \App\Models\Task::STATUS_DONE)->count(); @endphp
    <x-confirm-form
        :action="route('projects.status', $project)"
        method="PATCH"
        :fields="['status' => \App\Models\Project::STATUS_SELESAI]"
        :danger="false"
        icon="check-circle"
        :class="$project->readyToFinish() ? 'btn-primary' : 'btn-secondary'"
        label="Tandai selesai"
        title="Tandai proyek selesai?"
        :description="$left > 0 ? 'Masih ada '.$left.' tugas yang belum selesai. Proyek tetap bisa ditutup dan dibuka lagi kapan saja.' : 'Semua tugas sudah beres. Proyek bisa dibuka lagi kapan saja.'"
        confirm-label="Tandai selesai"
    />
@else
    <form method="POST" action="{{ route('projects.status', $project) }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="status" value="berjalan">
        <button type="submit" class="btn-secondary"><x-icon :name="$project->status === \App\Models\Project::STATUS_SELESAI ? 'refresh' : 'play'" class="h-4 w-4" />{{ $project->status === \App\Models\Project::STATUS_SELESAI ? 'Buka kembali' : 'Lanjutkan' }}</button>
    </form>
@endif
