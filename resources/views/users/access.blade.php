@extends('layouts.app')

@section('title', 'Hak akses')
@section('section', 'Hak akses')

@section('content')
<div class="space-y-5">
    <x-page-header title="Hak akses" description="Ketuk modul untuk membuka atau menutupnya. Perubahan langsung berlaku." />

    <div class="card overflow-hidden">
        <div class="access-row access-head" aria-hidden="true">
            <span>Anggota</span>
            @foreach ($modules as $module)
                <span class="text-center" title="{{ $module['hint'] }}">{{ $module['label'] }}</span>
            @endforeach
            <span></span>
        </div>

        @foreach ($users as $user)
            <section class="access-row" data-access-row aria-label="Akses {{ $user->name }}">
                <div class="access-person">
                    <x-avatar :user="$user" size="h-9 w-9" text="text-[11px]" />
                    <div class="min-w-0">
                        <p class="truncate text-[14px] font-semibold text-ink">{{ $user->name }}</p>
                        <p class="truncate text-xs text-muted">{{ $user->role_label }}</p>
                    </div>
                </div>

                @if ($user->isAdmin())
                    <p class="access-full"><x-icon name="shield" class="h-4 w-4 shrink-0" />Selalu bisa membuka semua modul</p>
                @else
                    @foreach ($modules as $key => $module)
                        @php $allowed = $user->hasModule($key); @endphp
                        <form method="POST" action="{{ route('access.update', $user) }}" class="hue-{{ $module['hue'] }}" data-access-toggle data-default="{{ $user->roleAllowsModule($key) ? 1 : 0 }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="module" value="{{ $key }}">
                            <input type="hidden" name="allowed" value="{{ $allowed ? 0 : 1 }}">
                            <button type="submit" role="switch" class="access-switch" aria-checked="{{ $allowed ? 'true' : 'false' }}" aria-label="{{ $module['label'] }} untuk {{ $user->name }}" title="{{ $module['hint'] }}">
                                <span class="access-box"><x-icon name="check" class="h-4 w-4" /></span>
                                <span class="md:hidden">{{ $module['label'] }}</span>
                            </button>
                        </form>
                    @endforeach
                    <form method="POST" action="{{ route('access.reset', $user) }}" class="access-reset {{ $user->hasCustomAccess() ? '' : 'invisible' }}" data-access-reset>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="icon-btn" title="Kembalikan ke bawaan {{ $user->role_label }}" aria-label="Kembalikan akses {{ $user->name }} ke bawaan {{ $user->role_label }}"><x-icon name="refresh" class="h-4 w-4" /></button>
                    </form>
                @endif
            </section>
        @endforeach
    </div>

    <ul class="space-y-1.5 px-1 text-[13px] leading-5 text-muted">
        <li><b class="font-semibold text-ink">Keuangan</b> membuka semua nominal, termasuk gaji setiap orang. Berikan hanya kepada yang mengurus uang.</li>
        <li><b class="font-semibold text-ink">Proyek</b> tetap hanya menampilkan proyek yang diikuti orang tersebut.</li>
        <li><b class="font-semibold text-ink">Dashboard</b> menampilkan keadaan semua proyek dan tim. Angka uangnya hanya muncul bila Keuangan juga dibuka.</li>
    </ul>
</div>
@endsection
