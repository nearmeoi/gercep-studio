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
    <div class="flex items-center justify-between gap-3">
        <div>
            <x-back :href="route('relations.index')" label="Relasi" />
            <h1 class="page-title">Komisi referral</h1>
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
            <a href="{{ route('clients.create', ['source' => 'referral']) }}" class="btn-primary">
                <x-icon name="user-plus" class="h-4 w-4" />
                Tambah referral
            </a>
            <x-more-menu>
                <a href="{{ route('referrals.export', $exportParams) }}" class="menu-item"><x-icon name="download" class="h-4 w-4 text-faint" />Ekspor CSV</a>
            </x-more-menu>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <x-stat label="Total komisi" :value="\App\Support\Rupiah::format($summary['commission'])" :hint="'Dari '.$summary['count'].' klien referral'" />
        <x-stat label="Belum dibayar" :value="\App\Support\Rupiah::format($summary['unpaid'])" :tone="$summary['unpaid'] > 0 ? 'amber' : null" />
    </div>

    <x-filter-bar :action="route('referrals.index')" :value="$filters['q']" placeholder="Cari kode, klien, atau perujuk" :fields="['relation_id', 'status', 'commission_status']">
        <select name="relation_id" class="select" aria-label="Relasi">
            <option value="">Semua relasi</option>
            @foreach ($relations as $relation)
                <option value="{{ $relation->id }}" @selected($filters['relation_id'] === $relation->id)>{{ $relation->full_name }}{{ $relation->company ? ' · '.$relation->company : '' }}</option>
            @endforeach
        </select>
        <select name="status" class="select" aria-label="Status klien">
            <option value="">Semua status</option>
            @foreach (\App\Models\Client::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="commission_status" class="select" aria-label="Status komisi">
            <option value="">Semua komisi</option>
            @foreach (\App\Models\Client::COMMISSION_STATUSES as $key => $label)
                <option value="{{ $key }}" @selected($filters['commission_status'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </x-filter-bar>
    <div class="card overflow-hidden">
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
                                <p class="mt-0.5 text-xs text-faint">{{ $client->created_at?->translatedFormat('d M Y') }}</p>
                            </td>
                            <td class="px-3 py-3.5">
                                <a href="{{ route('clients.show', $client) }}" class="group block">
                                    <p class="max-w-[200px] truncate text-[13.5px] font-semibold text-ink group-hover:text-brand-600">{{ $client->name }}</p>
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
                                        <p class="max-w-[180px] truncate text-xs text-muted">{{ $client->relation->company ?: $client->relation->relation_code }}</p>
                                    </a>
                                @else
                                    <p class="text-xs font-medium text-subtle">{{ $client->referred_by ?: '-' }}</p>
                                    <p class="text-xs text-faint">Tanpa tautan relasi</p>
                                @endif
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="text-xs font-medium tabular-nums text-subtle">Rp {{ number_format((float) $client->commissionBase(), 0, ',', '.') }}</span>
                            </td>
                            <td class="px-3 py-3.5">
                                <div class="flex flex-col items-start gap-1">
                                    <p class="text-xs font-semibold tabular-nums text-ink">Rp {{ number_format((float) $client->commissionAmount(), 0, ',', '.') }}</p>
                                    <p class="text-xs text-faint">{{ rtrim(rtrim(number_format((float) $client->commission_rate, 2, ',', '.'), '0'), ',') }}%</p>
                                    <x-status-badge type="commission" :status="$client->commission_status" />
                                    @if ($client->commission_paid_amount !== null && $client->commissionOutstanding() > 0)
                                        <span class="badge badge-red">Kurang bayar Rp {{ number_format($client->commissionOutstanding(), 0, ',', '.') }}</span>
                                    @endif
                                    <span class="text-xs text-faint">{{ $client->commission_paid_date?->translatedFormat('d M Y') ?? 'Belum dibayar' }}</span>
                                    @if ($client->commission_proof_path)
                                        <a href="{{ route('referrals.proof', $client) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700">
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
