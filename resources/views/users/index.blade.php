@extends('layouts.app')

@section('title', 'Pengguna')
@section('section', 'Pengguna')

@section('content')
<div class="space-y-5">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h1 class="page-title">Pengguna</h1>
            <p class="mt-1 text-[13.5px] text-muted">{{ $stats['total'] }} akun{{ $stats['inactive'] > 0 ? ', '.$stats['inactive'].' nonaktif' : '' }}. Masuk dengan kode karyawan.</p>
        </div>
        <a href="{{ route('users.create') }}" class="btn-primary shrink-0">
            <x-icon name="user-plus" class="h-4 w-4" />
            Tambah pengguna
        </a>
    </div>

    <div class="card overflow-hidden" data-tour="users">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="table-head">
                    <tr>
                        <th class="hidden px-5 py-2.5 sm:table-cell">Kode</th>
                        <th class="px-5 py-2.5">Nama &amp; email</th>
                        <th class="hidden px-5 py-2.5 md:table-cell">Peran</th>
                        <th class="px-5 py-2.5">Status</th>
                        <th class="hidden px-5 py-2.5 xl:table-cell">Login terakhir</th>
                        <th class="px-5 py-2.5"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr class="table-row ">
                            <td class="hidden px-5 py-3.5 sm:table-cell">
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md bg-[#F1F2F4] px-2 py-1 text-xs font-semibold text-subtle">
                                    {{ $user->employee_code }}
                                </span>
                            </td>
                            <td class="w-full max-w-0 px-5 py-3.5 lg:w-auto lg:max-w-none">
                                <div class="flex items-center gap-2.5">
                                    <x-avatar :user="$user" size="h-8 w-8" text="text-[10px]" />
                                    <div class="min-w-0">
                                        <p class="flex items-center gap-1.5 text-[13.5px] font-semibold text-ink">
                                            {{ $user->name }}
                                            @if ($user->id === auth()->id())
                                                <span class="rounded bg-surface-hover px-1 text-xs font-medium text-faint">Anda</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-xs text-muted"><span class="sm:hidden">{{ $user->employee_code }} · </span>{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="hidden px-5 py-3.5 md:table-cell"><x-status-badge type="role" :status="$user->role" /></td>
                            <td class="px-5 py-3.5">
                                @if ($user->is_active)
                                    <span class="badge badge-green">Aktif</span>
                                @else
                                    <span class="badge badge-gray">Nonaktif</span>
                                @endif
                            </td>
                            <td class="hidden px-5 py-3.5 xl:table-cell">
                                <span class="text-xs text-muted">{{ $user->last_login_at?->translatedFormat('d M Y, H:i') ?? 'Belum pernah login' }}</span>
                            </td>
                            <td class="sticky-action px-5 py-3.5">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('users.edit', $user) }}" class="icon-btn" aria-label="Ubah {{ $user->name }}">
                                        <x-icon name="pencil" class="h-4 w-4" />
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
