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

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-muted">Total akun</p>
            <p class="mt-2 text-[24px] font-semibold leading-none tabular-nums text-ink">{{ $stats['total'] }}</p>
            <p class="mt-1.5 text-[10.5px] text-faint">terdaftar di sistem</p>
        </div>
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

    <div class="card overflow-hidden">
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
            <table class="w-full min-w-[720px] text-left">
                <thead class="table-head">
                    <tr>
                        <th class="px-5 py-2.5">Kode</th>
                        <th class="px-5 py-2.5">Nama &amp; email</th>
                        <th class="px-5 py-2.5">Role</th>
                        <th class="px-5 py-2.5">Status</th>
                        <th class="hidden px-5 py-2.5 lg:table-cell">Login terakhir</th>
                        <th class="px-5 py-2.5"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr class="table-row {{ $user->id === auth()->id() ? 'bg-[#F7FAFF]' : '' }}">
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-md bg-[#F1F2F4] px-2 py-1 font-mono text-[11px] font-semibold text-subtle">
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
                                                <span class="rounded bg-info-soft px-1 text-[9px] font-bold uppercase tracking-[0.06em] text-brand-600">Anda</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-[10.5px] text-muted">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5"><x-status-badge type="role" :status="$user->role" /></td>
                            <td class="px-5 py-3.5">
                                @if ($user->is_active)
                                    <span class="badge badge-green"><span class="badge-dot"></span>Aktif</span>
                                @else
                                    <span class="badge badge-gray"><span class="badge-dot"></span>Nonaktif</span>
                                @endif
                            </td>
                            <td class="hidden px-5 py-3.5 lg:table-cell">
                                <span class="text-[11px] text-muted">{{ $user->last_login_at?->translatedFormat('d M Y, H:i') ?? 'Belum pernah login' }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('users.edit', $user) }}" class="btn-secondary btn-sm">
                                    <x-icon name="pencil" class="h-3 w-3" />
                                    Edit
                                </a>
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

    <div class="card border-dashed bg-[#FAFBFC] p-4">
        <div class="flex items-start gap-2.5">
            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white text-brand-600 shadow-sm">
                <x-icon name="shield" class="h-4 w-4" />
            </span>
            <div>
                <p class="text-[11.5px] font-semibold text-ink">Kebijakan akun</p>
                <p class="mt-0.5 text-[10.5px] leading-5 text-muted">
                    Tidak ada pendaftaran mandiri. Direktur/Admin membuat akun, menentukan kode karyawan, dan mereset password. Email hanya dipakai untuk mencocokkan akun saat login Google — bukan untuk login utama.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
