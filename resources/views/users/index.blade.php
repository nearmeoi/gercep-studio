@extends('layouts.app')

@section('title', 'Pengguna')
@section('section', 'Pengguna')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
                <a href="{{ route('dashboard') }}" class="hover:text-subtle">Dashboard</a>
                <span>/</span>
                <span>Pengguna</span>
            </div>
            <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.03em] text-ink">Pengguna</h1>
            <p class="mt-1 text-[13px] text-muted">Kelola akun tim, kode karyawan, role, dan akses login.</p>
        </div>
        <a href="{{ route('users.create') }}" class="btn-primary self-start sm:self-auto">
            <x-icon name="user-plus" class="h-4 w-4" />
            Tambah pengguna
        </a>
    </div>

    <div class="grid grid-cols-2 gap-3 {{ auth()->user()->isSuperadmin() ? 'md:grid-cols-3 xl:grid-cols-5' : 'lg:grid-cols-4' }}">
        <div class="card p-4">
            <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-muted">Total akun</p>
            <p class="mt-2 text-[24px] font-semibold leading-none tabular-nums text-ink">{{ $stats['total'] }}</p>
            <p class="mt-1.5 text-[10.5px] text-faint">terdaftar di sistem</p>
        </div>
        @if (auth()->user()->isSuperadmin())
            <div class="card p-4">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-muted">Superadmin</p>
                <p class="mt-2 text-[24px] font-semibold leading-none tabular-nums text-ink">{{ $stats['superadmins'] }}</p>
                <p class="mt-1.5 text-[10.5px] text-faint">akses tertinggi</p>
            </div>
        @endif
        <div class="card p-4">
            <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-muted">Direktur / Admin</p>
            <p class="mt-2 text-[24px] font-semibold leading-none tabular-nums text-ink">{{ $stats['directors'] }}</p>
            <p class="mt-1.5 text-[10.5px] text-faint">akses penuh</p>
        </div>
        <div class="card p-4">
            <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-muted">Staff</p>
            <p class="mt-2 text-[24px] font-semibold leading-none tabular-nums text-ink">{{ $stats['staff'] }}</p>
            <p class="mt-1.5 text-[10.5px] text-faint">kelola klien &amp; proyek</p>
        </div>
        <div class="card p-4">
            <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-muted">Nonaktif</p>
            <p class="mt-2 text-[24px] font-semibold leading-none tabular-nums {{ $stats['inactive'] > 0 ? 'text-[#AE2E24]' : 'text-ink' }}">{{ $stats['inactive'] }}</p>
            <p class="mt-1.5 text-[10.5px] text-faint">tidak dapat login</p>
        </div>
    </div>

    <div class="card overflow-hidden" data-tour="users">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line-soft px-5 py-3.5">
            <div class="flex items-center gap-2">
                <h2 class="text-[13px] font-semibold text-ink">Daftar akun</h2>
                <span class="rounded-full bg-[#F1F2F4] px-1.5 text-[10px] font-semibold text-muted">{{ $users->total() }}</span>
            </div>
            <p class="flex items-center gap-1.5 text-[10.5px] text-faint">
                <x-icon name="id-card" class="h-3.5 w-3.5" />
                Login menggunakan Kode Karyawan
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left lg:min-w-0">
                <thead class="table-head">
                    <tr>
                        <th class="px-5 py-2.5">Kode</th>
                        <th class="px-5 py-2.5">Nama &amp; email</th>
                        <th class="px-5 py-2.5">Role</th>
                        <th class="px-5 py-2.5">Status</th>
                        <th class="hidden px-5 py-2.5 xl:table-cell">Login terakhir</th>
                        <th class="px-5 py-2.5"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr class="table-row {{ $user->id === auth()->id() ? 'bg-surface-muted' : '' }}">
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md bg-[#F1F2F4] px-2 py-1 font-mono text-[11px] font-semibold text-subtle">
                                    {{ $user->employee_code }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <x-avatar :user="$user" size="h-8 w-8" text="text-[10px]" />
                                    <div class="min-w-0">
                                        <p class="flex items-center gap-1.5 text-[12.5px] font-semibold text-ink">
                                            {{ $user->name }}
                                            @if ($user->id === auth()->id())
                                                <span class="rounded bg-surface-hover px-1 text-[9px] font-bold uppercase tracking-[0.06em] text-faint">Anda</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-[10.5px] text-muted">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5"><x-status-badge type="role" :status="$user->role" /></td>
                            <td class="px-5 py-3.5">
                                @if ($user->is_active)
                                    <span class="badge badge-green">Aktif</span>
                                @else
                                    <span class="badge badge-gray">Nonaktif</span>
                                @endif
                            </td>
                            <td class="hidden px-5 py-3.5 xl:table-cell">
                                <span class="text-[11px] text-muted">{{ $user->last_login_at?->translatedFormat('d M Y, H:i') ?? 'Belum pernah login' }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('users.edit', $user) }}" class="btn-secondary btn-sm">
                                        <x-icon name="pencil" class="h-3 w-3" />
                                        Edit
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-line-soft px-5 py-3">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
