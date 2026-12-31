@extends('layouts.app')

@section('title', $relation->full_name)
@section('section', 'Relasi')

@section('content')
@php
    $followupClasses = [
        'Perlu Disapa Segera' => 'badge-red',
        'Terjadwal' => 'badge-blue',
        'Menunggu Respon' => 'badge-yellow',
        'Selesai / Aman' => 'badge-green',
    ];
@endphp
<div class="space-y-5">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-faint">
                <a href="{{ route('relations.index') }}" class="hover:text-subtle">Relasi</a>
                <span>/</span>
                <span>{{ $relation->relation_code }}</span>
            </div>
            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                <h1 class="text-[26px] font-semibold tracking-[-0.03em] text-ink">{{ $relation->full_name }}</h1>
                @if ($relation->nickname)
                    <span class="badge badge-gray">{{ $relation->nickname }}</span>
                @endif
                <span class="badge {{ $followupClasses[$relation->followup_status] ?? 'badge-gray' }}">{{ $relation->followup_status }}</span>
            </div>
            <p class="mt-1 text-[13px] text-muted">
                {{ $relation->position ? $relation->position.' di ' : '' }}{{ $relation->company ?: 'Tanpa perusahaan' }}
                <span class="text-faint">·</span>
                {{ $relation->relation_category }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('relations.edit', $relation) }}" class="btn-secondary">
                <x-icon name="pencil" class="h-3.5 w-3.5" />
                Edit
            </a>
            <a href="{{ route('clients.create', ['source' => 'referral', 'relation_id' => $relation->id]) }}" class="btn-primary">
                <x-icon name="user-plus" class="h-4 w-4" />
                Tambah klien referral
            </a>
            @can('delete', $relation)
                @if ($relation->clients->isEmpty())
                    <x-confirm-form
                        :action="route('relations.destroy', $relation)"
                        title="Hapus relasi ini?"
                        :description="'Relasi '.$relation->full_name.' akan dihapus permanen dari database relasi.'"
                        confirm-label="Hapus relasi"
                        label="Hapus"
                        icon-only
                        class="icon-btn text-[#AE2E24] hover:bg-[#FFEDEB]"
                    />
                @else
                    <span class="icon-btn cursor-not-allowed text-faint" title="Relasi masih terhubung ke klien" aria-label="Relasi masih terhubung ke klien">
                        <x-icon name="lock" class="h-4 w-4" />
                    </span>
                @endif
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-12">
        <div class="space-y-4 xl:col-span-8">
            <section class="card">
                <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                    <x-icon name="id-card" class="h-4 w-4 shrink-0 text-faint" />
                    <div>
                        <h2 class="card-title">Profil relasi</h2>
                        <p class="text-xs text-muted">Kontak dan konteks perkenalan.</p>
                    </div>
                </div>
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div class="rounded-lg border border-line p-3">
                        <p class="text-[11px] font-medium text-faint">WhatsApp</p>
                        <p class="mt-0.5 text-[12.5px] font-semibold text-ink">{{ $relation->whatsapp_number ?: 'Belum diisi' }}</p>
                        @if ($relation->whatsapp_url)
                            <a href="{{ $relation->whatsapp_url }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-[#216E4E] hover:underline">
                                <x-icon name="message" class="h-3 w-3" />
                                Sapa via WhatsApp
                            </a>
                        @endif
                    </div>
                    <div class="rounded-lg border border-line p-3">
                        <p class="text-[11px] font-medium text-faint">Email / LinkedIn</p>
                        <p class="mt-0.5 break-words text-[12.5px] font-semibold text-ink">{{ $relation->email_linkedin ?: 'Belum diisi' }}</p>
                    </div>
                    <div class="rounded-lg border border-line p-3">
                        <p class="text-[11px] font-medium text-faint">Sumber kenal</p>
                        <p class="mt-0.5 text-[12.5px] font-semibold text-ink">{{ $relation->introduction_source }}</p>
                    </div>
                    <div class="rounded-lg border border-line p-3">
                        <p class="text-[11px] font-medium text-faint">Tingkat kedekatan</p>
                        <p class="mt-0.5 text-[12.5px] font-semibold text-ink">{{ $relation->closeness_level }}</p>
                    </div>
                    <div class="rounded-lg border border-line p-3 sm:col-span-2">
                        <p class="text-[11px] font-medium text-faint">Industri / keahlian</p>
                        <p class="mt-0.5 text-[12.5px] font-semibold text-ink">{{ $relation->industry_expertise ?: 'Belum diisi' }}</p>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                    <x-icon name="layers" class="h-4 w-4 shrink-0 text-faint" />
                    <div>
                        <h2 class="card-title">Kebutuhan &amp; catatan</h2>
                        <p class="text-xs text-muted">Konteks yang membantu saat menyapa kembali.</p>
                    </div>
                </div>
                <div class="space-y-4 px-5 py-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-faint">Kebutuhan teridentifikasi</p>
                        <p class="mt-1 whitespace-pre-line text-[12px] leading-6 text-subtle">{{ $relation->identified_needs ?: 'Belum ada catatan kebutuhan.' }}</p>
                    </div>
                    <div class="border-t border-line-soft pt-4">
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-faint">Catatan personal</p>
                        <p class="mt-1 whitespace-pre-line text-[12px] leading-6 text-subtle">{{ $relation->personal_notes ?: 'Belum ada catatan personal.' }}</p>
                    </div>
                </div>
            </section>

            <section class="card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line-soft px-5 py-3.5">
                    <div class="flex items-center gap-2">
                        <h2 class="text-[13px] font-semibold text-ink">Referral dari relasi ini</h2>
                        <span class="rounded-full bg-[#F1F2F4] px-1.5 text-[11px] font-semibold text-muted">{{ $referrals->count() }}</span>
                    </div>
                    @can('module.referrals')
                        <a href="{{ route('referrals.index', ['relation_id' => $relation->id]) }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Buka pipeline</a>
                    @endcan
                </div>
                @if ($referrals->isEmpty())
                    <x-empty-state icon="trending-up" title="Belum ada referral" description="Saat relasi ini mereferensikan klien, datanya akan muncul di sini dan di pipeline referral.">
                        <a href="{{ route('clients.create', ['source' => 'referral', 'relation_id' => $relation->id]) }}" class="btn-secondary btn-sm">Tambah klien referral</a>
                    </x-empty-state>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[620px] text-left">
                            <thead class="table-head">
                                <tr>
                                    <th class="px-5 py-2.5">Klien</th>
                                    @can('module.referrals')
                                        <th class="px-5 py-2.5">Nilai proyek</th>
                                        <th class="px-5 py-2.5">Komisi</th>
                                    @endcan
                                    <th class="px-5 py-2.5">Status</th>
                                    <th class="px-5 py-2.5"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($referrals as $referral)
                                    <tr class="table-row">
                                        <td class="px-5 py-3.5">
                                            <a href="{{ route('clients.show', $referral) }}" class="group block">
                                                <p class="text-[12.5px] font-semibold text-ink group-hover:text-brand-600">{{ $referral->name }}</p>
                                                <p class="text-xs text-muted">{{ $referral->referral_code }} · {{ $referral->company ?: 'Tanpa perusahaan' }}</p>
                                            </a>
                                        </td>
                                        @can('module.referrals')
                                        <td class="px-5 py-3.5">
                                            <span class="text-xs font-medium tabular-nums text-subtle">Rp {{ number_format((float) $referral->commissionBase(), 0, ',', '.') }}</span>
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <span class="text-xs font-semibold tabular-nums text-ink">Rp {{ number_format((float) $referral->commissionAmount(), 0, ',', '.') }}</span>
                                        </td>
                                        @endcan
                                        <td class="px-5 py-3.5">
                                            <div class="flex flex-col items-start gap-1">
                                                <x-status-badge type="client" :status="$referral->status" />
                                                @can('module.referrals')
                                                <x-status-badge type="commission" :status="$referral->commission_status" />
                                    @if ($referral->commission_paid_amount !== null && $referral->commissionOutstanding() > 0)
                                        <span class="badge badge-red">Kurang bayar Rp {{ number_format($referral->commissionOutstanding(), 0, ',', '.') }}</span>
                                    @endif
                                                @endcan
                                            </div>
                                        </td>
                                        <td class="px-5 py-3.5 text-right">
                                            <a href="{{ route('clients.show', $referral) }}" class="icon-btn" title="Buka klien" aria-label="Buka klien">
                                                <x-icon name="chevron-right" class="h-4 w-4" />
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <div class="space-y-4 xl:col-span-4">
            <section class="card">
                <div class="border-b border-line-soft px-5 py-4">
                    <h2 class="card-title">Ringkasan referral</h2>
                    <p class="mt-0.5 text-xs text-muted">Kontribusi relasi ini.</p>
                </div>
                <div class="space-y-3 px-5 py-4">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs text-muted">Jumlah referral</span>
                        <span class="text-[12px] font-semibold text-ink">{{ $referrals->count() }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs text-muted">Interaksi tercatat</span>
                        <span class="text-[12px] font-semibold text-ink">{{ $relation->interactionLogs->count() }}</span>
                    </div>
                    @can('module.referrals')
                    <div class="rounded-lg border border-line-soft bg-surface-muted p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-muted">Total komisi</span>
                            <span class="text-[16px] font-bold tabular-nums text-ink">Rp {{ number_format($commissionTotal, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    @endcan
                    <div class="border-t border-line-soft pt-3">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs text-muted">Interaksi terakhir</span>
                            <span class="text-right text-xs font-semibold text-ink">{{ $relation->last_interaction_date?->translatedFormat('d M Y') ?? 'Belum ada' }}</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-3">
                            <span class="text-xs text-muted">Follow-up berikutnya</span>
                            <span class="text-right text-xs font-semibold text-ink">{{ $relation->next_followup_date?->translatedFormat('d M Y') ?? 'Belum dijadwalkan' }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                    <x-icon name="message" class="h-4 w-4 shrink-0 text-faint" />
                    <div>
                        <h2 class="card-title">Catat interaksi</h2>
                        <p class="text-xs text-muted">Simpan hasil obrolan dan jadwal berikutnya.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('relations.interactions.store', $relation) }}" class="field-section space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="interaction_date" class="label">Tanggal <span class="text-danger">*</span></label>
                            <input id="interaction_date" name="interaction_date" type="date" value="{{ old('interaction_date', now()->format('Y-m-d')) }}" required class="input @error('interaction_date') border-danger @enderror">
                            <x-field-error name="interaction_date" />
                        </div>
                        <div>
                            <label for="interaction_type" class="label">Bentuk <span class="text-danger">*</span></label>
                            <select id="interaction_type" name="interaction_type" required class="select @error('interaction_type') border-danger @enderror">
                                @foreach (\App\Models\InteractionLog::TYPES as $type)
                                    <option value="{{ $type }}" @selected(old('interaction_type') === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                            <x-field-error name="interaction_type" />
                        </div>
                    </div>
                    <div>
                        <label for="summary" class="label">Ringkasan <span class="text-danger">*</span></label>
                        <textarea id="summary" name="summary" rows="3" required maxlength="2000" class="textarea @error('summary') border-danger @enderror" placeholder="Apa yang dibahas? Ada peluang atau tindak lanjut?">{{ old('summary') }}</textarea>
                        <x-field-error name="summary" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="log_next_followup_date" class="label">Follow-up</label>
                            <input id="log_next_followup_date" name="next_followup_date" type="date" value="{{ old('next_followup_date', $relation->next_followup_date?->format('Y-m-d') ?? now()->addDays(30)->format('Y-m-d')) }}" class="input @error('next_followup_date') border-danger @enderror">
                            <x-field-error name="next_followup_date" />
                        </div>
                        <div>
                            <label for="log_followup_status" class="label">Status <span class="text-danger">*</span></label>
                            <select id="log_followup_status" name="followup_status" required class="select @error('followup_status') border-danger @enderror">
                                @foreach (\App\Models\Relation::FOLLOWUP_STATUSES as $option)
                                    <option value="{{ $option }}" @selected(old('followup_status', $relation->followup_status) === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                            <x-field-error name="followup_status" />
                        </div>
                    </div>
                    <button type="submit" class="btn-primary w-full justify-center">
                        <x-icon name="send" class="h-4 w-4" />
                        Simpan interaksi
                    </button>
                </form>
            </section>

            <section class="card">
                <div class="border-b border-line-soft px-5 py-4">
                    <h2 class="card-title">Riwayat interaksi</h2>
                    <p class="mt-0.5 text-xs text-muted">Terbaru di atas.</p>
                </div>
                @if ($relation->interactionLogs->isEmpty())
                    <x-empty-state icon="clock" title="Belum ada interaksi" description="Catat obrolan pertama agar riwayat hubungan tidak hilang." />
                @else
                    <ol class="divide-y divide-line-soft">
                        @foreach ($relation->interactionLogs as $log)
                            <li class="px-5 py-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="badge badge-gray">{{ $log->interaction_type }}</span>
                                    <span class="text-[11px] font-medium text-faint">{{ $log->interaction_date->translatedFormat('d M Y') }}</span>
                                </div>
                                <p class="mt-1.5 whitespace-pre-line text-xs leading-5 text-subtle">{{ $log->summary }}</p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-faint">
                                    <span>{{ $log->user?->name ?? 'Sistem' }}</span>
                                    @if ($log->next_followup_date)
                                        <span>·</span>
                                        <span>Follow-up {{ $log->next_followup_date->translatedFormat('d M Y') }}</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
