@extends('layouts.app')

@section('title', 'Tim · '.$project->name)
@section('section', 'Proyek')

@section('content')
<div class="space-y-5">
    <div>
        <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
            <a href="{{ route('projects.index') }}" class="hover:text-subtle">Proyek</a>
            <span>/</span>
            <a href="{{ route('projects.show', $project) }}" class="max-w-[220px] truncate hover:text-subtle">{{ $project->name }}</a>
            <span>/</span>
            <span>Tim</span>
        </div>
        <div class="mt-2">
            <h1 class="text-[26px] font-semibold tracking-[-0.03em] text-ink">Tim proyek</h1>
            <p class="mt-1 text-[13px] text-muted">Tetapkan Project Manager dan anggota yang bertanggung jawab pada proyek ini.</p>
        </div>
    </div>

    <x-project-tabs :project="$project" />

    <div class="grid gap-4 xl:grid-cols-12">
        <div class="space-y-4 xl:col-span-8">
            <section class="card overflow-hidden" data-tour="project-team">
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <div>
                        <h2 class="card-title">Anggota tim</h2>
                        <p class="mt-0.5 text-[11px] text-muted">{{ $project->members->count() }} orang ditambahkan ke proyek.</p>
                    </div>
                    <span class="badge badge-gray">{{ $project->members->count() }} anggota</span>
                </div>

                <div class="divide-y divide-line-soft">
                    @forelse ($project->members as $member)
                        <div class="flex items-center gap-3 px-5 py-3.5">
                            <x-avatar :user="$member" size="h-9 w-9" text="text-[11px]" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[12.5px] font-semibold text-ink">{{ $member->name }}</p>
                                <p class="truncate text-[10.5px] text-muted">{{ $member->role_label }} · {{ $member->employee_code }}</p>
                            </div>
                            @if ($member->pivot->project_role)
                                <span class="badge badge-purple">{{ $member->pivot->project_role }}</span>
                            @endif
                            @if ($project->manager_id === $member->id)
                                <span class="badge badge-green"><x-icon name="check" class="h-2.5 w-2.5" />PM</span>
                            @endif
                            <form method="POST" action="{{ route('projects.team.destroy', [$project, $member]) }}" onsubmit="return confirm('Keluarkan {{ $member->name }} dari tim proyek?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="icon-btn h-7 w-7 text-faint hover:text-[#AE2E24]" title="Keluarkan anggota" aria-label="Keluarkan {{ $member->name }}">
                                    <x-icon name="x" class="h-3.5 w-3.5" />
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center">
                            <p class="text-[12px] font-medium text-subtle">Belum ada anggota tim.</p>
                            <p class="mt-1 text-[11px] text-faint">Tambahkan anggota dari panel di samping agar tugas bisa dibagi.</p>
                        </div>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('projects.team.store', $project) }}" class="space-y-3 border-t border-line-soft bg-surface-muted px-5 py-4">
                    @csrf
                    <p class="text-[11px] font-bold uppercase tracking-[0.06em] text-muted">Tambah anggota</p>
                    <div class="grid gap-2 sm:grid-cols-[1fr_180px_auto]">
                        <select name="user_id" required class="select">
                            <option value="">Pilih pengguna aktif...</option>
                            @foreach ($availableUsers as $user)
                                <option value="{{ $user->id }}" @selected((int) old('user_id') === $user->id)>{{ $user->name }} · {{ $user->role_label }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="project_role" value="{{ old('project_role') }}" maxlength="60" class="input" placeholder="Peran (opsional)">
                        <button type="submit" class="btn-primary justify-center" @disabled($availableUsers->isEmpty())>
                            <x-icon name="plus" class="h-4 w-4" />
                            Tambah
                        </button>
                    </div>
                    @error('user_id')<p class="text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                    @error('project_role')<p class="text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                    @if ($availableUsers->isEmpty())
                        <p class="text-[10.5px] text-faint">Semua pengguna aktif sudah menjadi anggota tim.</p>
                    @endif
                </form>
            </section>
        </div>

        <div class="space-y-4 xl:col-span-4">
            <section class="card overflow-hidden">
                <div class="border-b border-line-soft px-5 py-4">
                    <h2 class="card-title">Project Manager</h2>
                    <p class="mt-0.5 text-[11px] text-muted">PIC utama koordinasi proyek.</p>
                </div>
                <div class="px-5 py-4">
                    @if ($project->manager)
                        <div class="flex items-center gap-3">
                            <x-avatar :user="$project->manager" size="h-10 w-10" text="text-[12px]" />
                            <div class="min-w-0">
                                <p class="truncate text-[12.5px] font-semibold text-ink">{{ $project->manager->name }}</p>
                                <p class="truncate text-[10.5px] text-muted">{{ $project->manager->role_label }}</p>
                            </div>
                        </div>
                    @else
                        <p class="text-[11.5px] text-faint">Belum ada Project Manager.</p>
                    @endif

                    <form method="POST" action="{{ route('projects.team.manager', $project) }}" class="mt-4 space-y-2 border-t border-line-soft pt-4">
                        @csrf
                        @method('PATCH')
                        <label for="manager_id" class="label">Ubah Project Manager</label>
                        <select id="manager_id" name="manager_id" class="select">
                            <option value="">Belum ditentukan</option>
                            @foreach (\App\Models\User::query()->active()->orderBy('name')->get(['id', 'name']) as $manager)
                                <option value="{{ $manager->id }}" @selected((int) old('manager_id', $project->manager_id) === $manager->id)>{{ $manager->name }}</option>
                            @endforeach
                        </select>
                        @error('manager_id')<p class="text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                        <button type="submit" class="btn-secondary w-full justify-center">
                            <x-icon name="check" class="h-3.5 w-3.5" />
                            Simpan PM
                        </button>
                    </form>
                </div>
            </section>

            <section class="card p-5">
                <div class="flex items-start gap-2.5">
                    <x-icon name="shield" class="mt-0.5 h-4 w-4 shrink-0 text-faint" />
                    <div>
                        <p class="text-[11.5px] font-semibold text-ink">Akses tim</p>
                        <p class="mt-1 text-[10.5px] leading-5 text-muted">Semua anggota dapat melihat proyek. Hanya pengguna dengan akses proyek yang dapat mengubah anggota dan PM.</p>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
