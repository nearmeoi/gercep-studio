@props(['current' => null])

{{-- Tombol absen satu ketuk, dipakai di Beranda dan halaman Absensi. --}}
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
    @if ($current === null)
        @foreach (['kantor' => ['Masuk kantor', 'building', 'btn-primary'], 'remote' => ['Kerja remote', 'home', 'btn-secondary']] as $place => [$label, $icon, $class])
            <form method="POST" action="{{ route('attendances.store') }}">
                @csrf
                <input type="hidden" name="place" value="{{ $place }}">
                <button type="submit" class="{{ $class }}"><x-icon :name="$icon" class="h-4 w-4" />{{ $label }}</button>
            </form>
        @endforeach
    @elseif ($current->isOpen())
        <form method="POST" action="{{ route('attendances.checkout') }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn-primary"><x-icon name="moon" class="h-4 w-4" />Selesai kerja</button>
        </form>
    @endif
</div>
