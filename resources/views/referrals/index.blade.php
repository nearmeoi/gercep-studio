@extends('layouts.app')

@section('title', 'Komisi referral')
@section('section', 'Relasi')

@section('content')
@php
    $exportParams = array_filter($filters, fn ($value) => $value !== null && $value !== '');
@endphp
<div
    class="space-y-5"
    x-data="{ openId: {{ old('client_id') ? (int) old('client_id') : 'null' }} }"
>
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-faint">
                <a href="{{ route('dashboard') }}" class="hover:text-subtle">Beranda</a>
                <span>/</span>
                <a href="{{ route('relations.index') }}" class="hover:text-subtle">Relasi</a>
                <span>/</span>
                <span>Komisi referral</span>
            </div>
            <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.03em] text-ink">Komisi referral</h1>
            <p class="mt-1 max-w-2xl text-[13px] text-muted">Pantau klien dari referral, nilai proyek, dan status komisi dalam satu tampilan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('referrals.export', $exportParams) }}" class="btn-secondary">
                <x-icon name="download" class="h-3.5 w-3.5" />
                Ekspor CSV
            </a>
            <a href="{{ route('clients.create', ['source' => 'referral']) }}" class="btn-primary">
                <x-icon name="user-plus" class="h-4 w-4" />
                Tambah referral
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-faint">Jumlah referral</p>
            <p class="mt-1.5 text-[24px] font-semibold tracking-[-0.02em] text-ink">{{ number_format($summary['count'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-muted">Klien dari relasi</p>
        </div>
        <div class="card p-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-faint">Nilai proyek</p>
            <p class="mt-1.5 text-[20px] font-semibold tracking-[-0.02em] text-ink">Rp {{ number_format($summary['project_value'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-muted">Akumulasi pipeline</p>
        </div>
        <div class="card p-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-faint">Total komisi</p>
            <p class="mt-1.5 text-[20px] font-semibold tracking-[-0.02em] text-ink">Rp {{ number_format($summary['commission'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-muted">Dari nilai kontrak × rate</p>
        </div>
        <div class="card p-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-faint">Belum dibayar</p>
            <p class="mt-1.5 text-[20px] font-semibold tracking-[-0.02em] text-[#AE2E24]">Rp {{ number_format($summary['unpaid'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-muted">Perlu diselesaikan</p>
        </div>
    </div>

    <div class="card p-3">
        <form method="GET" action="{{ route('referrals.index') }}" class="flex flex-col gap-2 xl:flex-row xl:items-center">
            <div class="relative min-w-0 flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-faint">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari kode referral, klien, atau perujuk..." class="input pl-9">
            </div>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 xl:w-auto">
                <select name="relation_id" class="select xl:w-52">
                    <option value="">Semua relasi</option>
                    @foreach ($relations as $relation)
                        <option value="{{ $relation->id }}" @selected($filters['relation_id'] === $relation->id)>{{ $relation->full_name }}{{ $relation->company ? ' · '.$relation->company : '' }}</option>
                    @endforeach
                </select>
                <select name="status" class="select xl:w-36">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Client::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="commission_status" class="select xl:w-44">
                    <option value="">Semua komisi</option>
                    @foreach (\App\Models\Client::COMMISSION_STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($filters['commission_status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-secondary">
                    <x-icon name="filter" class="h-3.5 w-3.5" />
                    Terapkan
                </button>
                @if ($filters['q'] !== '' || $filters['status'] || $filters['commission_status'] || $filters['relation_id'])
                    <a href="{{ route('referrals.index') }}" class="btn-ghost btn-sm">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line-soft px-5 py-3.5">
            <div class="flex items-center gap-2">
                <h2 class="text-[13px] font-semibold text-ink">Daftar referral</h2>
                <span class="rounded-full bg-[#F1F2F4] px-1.5 text-[11px] font-semibold text-muted">{{ $clients->total() }}</span>
            </div>
            <p class="text-xs text-faint">Klik Atur komisi untuk memperbarui status dan bukti</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left">
                <thead class="table-head">
                    <tr>
                        <th class="px-3 py-2.5">Referral</th>
                        <th class="px-3 py-2.5">Klien</th>
                        <th class="hidden px-3 py-2.5 xl:table-cell">Perujuk</th>
                        <th class="px-3 py-2.5">Nilai proyek</th>
                        <th class="px-3 py-2.5">Komisi &amp; status</th>
                        <th class="px-3 py-2.5"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clients as $client)
                        <tr class="table-row align-top">
                            <td class="px-3 py-3.5">
                                <p class="text-xs font-semibold text-ink">{{ $client->referral_code }}</p>
                                <p class="mt-0.5 text-[11px] text-faint">{{ $client->created_at?->translatedFormat('d M Y') }}</p>
                            </td>
                            <td class="px-3 py-3.5">
                                <a href="{{ route('clients.show', $client) }}" class="group block">
                                    <p class="max-w-[200px] truncate text-[12.5px] font-semibold text-ink group-hover:text-brand-600">{{ $client->name }}</p>
                                    <p class="max-w-[200px] truncate text-xs text-muted">{{ $client->company ?: 'Tanpa perusahaan' }}</p>
                                    <span class="mt-1 inline-flex">
                                        <x-status-badge type="client" :status="$client->status" />
                                    </span>
                                </a>
                            </td>
                            <td class="hidden px-3 py-3.5 xl:table-cell">
                                @if ($client->relation)
                                    <a href="{{ route('relations.show', $client->relation) }}" class="group block">
                                        <p class="max-w-[180px] truncate text-xs font-semibold text-ink group-hover:text-brand-600">{{ $client->relation->full_name }}</p>
                                        <p class="max-w-[180px] truncate text-[11px] text-muted">{{ $client->relation->company ?: $client->relation->relation_code }}</p>
                                    </a>
                                @else
                                    <p class="text-xs font-medium text-subtle">{{ $client->referred_by ?: '-' }}</p>
                                    <p class="text-[11px] text-faint">Tanpa tautan relasi</p>
                                @endif
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="text-xs font-medium tabular-nums text-subtle">Rp {{ number_format((float) $client->commissionBase(), 0, ',', '.') }}</span>
                            </td>
                            <td class="px-3 py-3.5">
                                <div class="flex flex-col items-start gap-1">
                                    <p class="text-xs font-semibold tabular-nums text-ink">Rp {{ number_format((float) $client->commissionAmount(), 0, ',', '.') }}</p>
                                    <p class="text-[11px] text-faint">{{ rtrim(rtrim(number_format((float) $client->commission_rate, 2, ',', '.'), '0'), ',') }}%</p>
                                    <x-status-badge type="commission" :status="$client->commission_status" />
                                    @if ($client->commission_paid_amount !== null && $client->commissionOutstanding() > 0)
                                        <span class="badge badge-red">Kurang bayar Rp {{ number_format($client->commissionOutstanding(), 0, ',', '.') }}</span>
                                    @endif
                                    <span class="text-[11px] text-faint">{{ $client->commission_paid_date?->translatedFormat('d M Y') ?? 'Belum dibayar' }}</span>
                                    @if ($client->commission_proof_path)
                                        <a href="{{ route('referrals.proof', $client) }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-600 hover:text-brand-700">
                                            <x-icon name="download" class="h-3 w-3" />
                                            Bukti
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('referrals.slip', $client) }}" target="_blank" rel="noopener noreferrer" class="icon-btn" title="Cetak slip" aria-label="Cetak slip">
                                        <x-icon name="file-text" class="h-4 w-4" />
                                    </a>
                                    <button type="button" class="icon-btn" @click="openId = openId === {{ $client->id }} ? null : {{ $client->id }}" title="Atur komisi" aria-label="Atur komisi">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr x-show="openId === {{ $client->id }}" x-cloak class="bg-surface-muted/60">
                            <td colspan="6" class="border-t border-line-soft px-5 py-4">
                                <form method="POST" action="{{ route('referrals.update', $client) }}" enctype="multipart/form-data" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-12 xl:items-end">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="client_id" value="{{ $client->id }}">
                                    <div class="xl:col-span-3">
                                        <label for="commission_status_{{ $client->id }}" class="label">Status komisi</label>
                                        <select id="commission_status_{{ $client->id }}" name="commission_status" required class="select @error('commission_status') border-danger @enderror">
                                            @foreach (\App\Models\Client::COMMISSION_STATUSES as $key => $label)
                                                <option value="{{ $key }}" @selected($client->commission_status === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <x-field-error name="commission_status" />
                                    </div>
                                    <div class="xl:col-span-2">
                                        <label for="commission_paid_date_{{ $client->id }}" class="label">Tanggal dibayar</label>
                                        <input id="commission_paid_date_{{ $client->id }}" name="commission_paid_date" type="date" value="{{ $client->commission_paid_date?->format('Y-m-d') }}" class="input @error('commission_paid_date') border-danger @enderror">
                                        <x-field-error name="commission_paid_date" />
                                    </div>
                                    <div class="xl:col-span-2">
                                        <label for="account_id_{{ $client->id }}" class="label">Dibayar dari</label>
                                        <select id="account_id_{{ $client->id }}" name="account_id" class="select">
                                            <option value="">Jangan catat transaksi</option>
                                            @foreach ($accounts as $account)
                                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                                            @endforeach
                                        </select>
                                        <x-field-error name="account_id" />
                                    </div>
                                    <div class="xl:col-span-2">
                                        <label for="project_value_{{ $client->id }}" class="label">Perkiraan nilai</label>
                                        <input id="project_value_{{ $client->id }}" name="project_value" type="number" min="0" step="1000" value="{{ $client->project_value }}" class="input @error('project_value') border-danger @enderror">
                                        <x-field-error name="project_value" />
                                    </div>
                                    <div class="xl:col-span-1">
                                        <label for="commission_rate_{{ $client->id }}" class="label">Rate (%)</label>
                                        <input id="commission_rate_{{ $client->id }}" name="commission_rate" type="number" min="0" max="100" step="0.5" value="{{ $client->commission_rate }}" class="input @error('commission_rate') border-danger @enderror">
                                        <x-field-error name="commission_rate" />
                                    </div>
                                    <div class="xl:col-span-2">
                                        <label for="commission_proof_{{ $client->id }}" class="label">Bukti komisi</label>
                                        <input id="commission_proof_{{ $client->id }}" name="commission_proof" type="file" accept=".jpg,.jpeg,.png,.pdf" class="input py-2 text-xs @error('commission_proof') border-danger @enderror">
                                        <x-field-error name="commission_proof" />
                                        @if ($client->commission_proof_path)
                                            <p class="help-text">Bukti lama akan diganti.</p>
                                        @endif
                                    </div>
                                    <div class="xl:col-span-2">
                                        <button type="submit" class="btn-primary w-full justify-center">
                                            <x-icon name="check" class="h-4 w-4" />
                                            Simpan
                                        </button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state icon="trending-up" title="Belum ada referral yang cocok" description="Ubah filter pencarian atau tautkan klien referral ke salah satu relasi.">
                                    <a href="{{ route('clients.create', ['source' => 'referral']) }}" class="btn-secondary btn-sm">Tambah klien referral</a>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($clients->hasPages())
            <div class="border-t border-line-soft px-5 py-3">
                {{ $clients->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
