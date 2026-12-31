@props(['current' => null])

{{-- Absen satu ketuk, dipakai di Beranda dan halaman Absensi. --}}
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
    @if ($current === null)
        <form method="POST" action="{{ route('attendances.store') }}" class="flex items-center gap-2">
            @csrf
            <button type="submit" name="place" value="kantor" class="btn-primary"><x-icon name="building" class="h-4 w-4" />Masuk kantor</button>
            <button type="submit" name="place" value="remote" class="btn-ghost">Kerja remote</button>
        </form>
    @elseif ($current->isOpen())
        <p class="mr-1 text-[13.5px] text-muted">{{ \App\Models\Attendance::PLACES[$current->place] }} sejak {{ $current->checked_in_at->format('H.i') }}</p>
        <form method="POST" action="{{ route('attendances.checkout') }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn-secondary"><x-icon name="moon" class="h-4 w-4" />Selesai kerja</button>
        </form>
    @else
        <p class="text-[13.5px] text-muted">Kerja hari ini {{ $current->duration_label }}</p>
        <form method="POST" action="{{ route('attendances.reopen') }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn-ghost">Lanjut kerja</button>
        </form>
    @endif
</div>
