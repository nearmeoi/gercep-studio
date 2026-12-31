@extends('layouts.app')

@section('title', 'Cuti & izin')
@section('section', 'Perusahaan')

@section('content')
<div class="space-y-5">
    <x-page-header title="Cuti & izin" :crumbs="['Perusahaan' => route('attendances.index')]" description="Akhir pekan tidak dihitung. Libur nasional belum otomatis dikurangi." />

    @if ($pending->isNotEmpty() || $upcoming->isNotEmpty())
        <section class="card overflow-hidden">
            <h2 class="card-title border-b border-line-soft px-5 py-4">Pengajuan tim</h2>
            <x-field-error name="decision_note" class="px-5 pt-3" />
            <div class="divide-y divide-line-soft">
                @foreach ($pending->concat($upcoming) as $leave)
                    <div class="px-5 py-4" x-data="{ rejecting: false }">
                        <div class="flex flex-wrap items-center gap-3">
                            <x-avatar :user="$leave->user" size="h-9 w-9" text="text-xs" />
                            <div class="min-w-0 flex-1">
                                <p class="text-[13.5px] font-semibold text-ink">{{ $leave->user->name }} · {{ \App\Models\LeaveRequest::TYPES[$leave->type] }} {{ $leave->days }} hari</p>
                                <p class="mt-0.5 text-xs leading-5 text-muted">{{ $leave->period_label }} · {{ $leave->reason }}</p>
                            </div>
                            <div class="flex w-full items-center gap-2 pl-12 sm:w-auto sm:pl-0">
                                @if ($leave->isPending())
                                    <form method="POST" action="{{ route('leaves.decide', $leave) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="disetujui">
                                        <button type="submit" class="btn-primary btn-sm"><x-icon name="check" class="h-3.5 w-3.5" />Setujui</button>
                                    </form>
                                @else
                                    <x-status-badge type="leave" :status="$leave->status" />
                                @endif
                                <button type="button" class="btn-ghost btn-sm" @click="rejecting = !rejecting">{{ $leave->isPending() ? 'Tolak' : 'Batalkan' }}</button>
                            </div>
                        </div>
                        <form x-show="rejecting" x-cloak method="POST" action="{{ route('leaves.decide', $leave) }}" class="mt-3 flex max-w-lg flex-col gap-2 sm:ml-12 sm:flex-row">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="ditolak">
                            <input type="text" name="decision_note" maxlength="255" required class="input flex-1" placeholder="Alasannya" aria-label="Alasan">
                            <button type="submit" class="btn-danger shrink-0">Simpan</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="grid items-start gap-4 lg:grid-cols-12">
        <section class="card p-5 lg:order-last lg:col-span-5">
            <p class="text-xs font-semibold text-muted">Sisa jatah cuti {{ today()->year }}</p>
            <p class="mt-1 text-[24px] font-bold tabular-nums text-ink">{{ $remaining }} <span class="text-[13.5px] font-medium text-muted">dari {{ $quota }} hari</span></p>
            <form method="POST" action="{{ route('leaves.store') }}" class="mt-5 flex flex-col gap-3.5 border-t border-line-soft pt-5">
                @csrf
                <div>
                    <label for="type" class="label">Jenis</label>
                    <select id="type" name="type" class="select">
                        @foreach (\App\Models\LeaveRequest::TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}{{ $key === 'cuti' ? ' (mengurangi jatah)' : '' }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="type" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="start_date" class="label">Mulai</label>
                        <input id="start_date" name="start_date" type="date" class="input tabular-nums" value="{{ old('start_date') }}" required>
                    </div>
                    <div>
                        <label for="end_date" class="label">Sampai</label>
                        <input id="end_date" name="end_date" type="date" class="input tabular-nums" value="{{ old('end_date') }}" required>
                    </div>
                </div>
                <div class="-mt-2 empty:hidden"><x-field-error name="start_date" /><x-field-error name="end_date" /></div>
                <div>
                    <label for="reason" class="label">Alasan</label>
                    <textarea id="reason" name="reason" rows="2" maxlength="500" class="textarea min-h-[64px]" placeholder="Hanya terlihat oleh Anda dan admin" required>{{ old('reason') }}</textarea>
                    <x-field-error name="reason" />
                </div>
                <button type="submit" class="btn-primary w-full"><x-icon name="send" class="h-4 w-4" />Ajukan</button>
            </form>
        </section>

        <section class="card overflow-hidden lg:col-span-7">
            <h2 class="card-title border-b border-line-soft px-5 py-4">Pengajuan saya</h2>
            @if ($leaves->isEmpty())
                <x-empty-state icon="sun" title="Belum ada pengajuan" description="Istirahat juga bagian dari pekerjaan yang baik." />
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($leaves as $leave)
                        <div class="px-5 py-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[13.5px] font-semibold text-ink">{{ \App\Models\LeaveRequest::TYPES[$leave->type] }} {{ $leave->days }} hari</p>
                                    <p class="mt-0.5 text-xs text-muted">{{ $leave->period_label }}</p>
                                </div>
                                <x-status-badge type="leave" :status="$leave->status" />
                            </div>
                            <p class="mt-1.5 text-xs leading-5 text-subtle">{{ $leave->reason }}</p>
                            @if ($leave->decision_note)
                                <p class="mt-2 rounded-lg bg-surface-muted px-3 py-2 text-xs leading-5 text-subtle">{{ $leave->decider?->name }}: {{ $leave->decision_note }}</p>
                            @endif
                            @if ($leave->isPending())
                                <x-confirm-form :action="route('leaves.destroy', $leave)" title="Tarik pengajuan ini?" description="Jatah cuti yang tertahan akan kembali." confirm-label="Tarik" label="Tarik kembali" icon="x" class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-muted hover:text-[var(--danger-text)]" />
                            @endif
                        </div>
                    @endforeach
                </div>
                @if ($leaves->hasPages())
                    <div class="border-t border-line-soft px-5 py-3">{{ $leaves->links() }}</div>
                @endif
            @endif
        </section>
    </div>
</div>
@endsection
