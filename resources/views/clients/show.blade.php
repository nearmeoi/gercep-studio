@extends('layouts.app')

@section('title', $client->name)
@section('section', 'Klien')

@php
    $whatsappUrl = $client->whatsappUrl();
    $followUpHasErrors = $errors->hasAny(['follow_up_date', 'note', 'next_follow_up_date', 'status']);
@endphp

@section('content')
<div class="space-y-5">
    <div>
        <x-back :href="route('clients.index')" label="Klien" />

        <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-start gap-3.5">
                <x-avatar :user="null" :name="$client->name" size="h-12 w-12" text="text-[15px]" />
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="page-title">{{ $client->name }}</h1>
                        <span data-tour="client-status"><x-status-badge type="client" :status="$client->status" /></span>
                        <x-status-badge type="source" :status="$client->source" />
                    </div>
                    <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[13px] text-muted">
                        <span class="flex items-center gap-1.5"><x-icon name="building" class="h-3.5 w-3.5 text-faint" />{{ $client->company ?: 'Tanpa perusahaan' }}</span>
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
                @if ($client->status === \App\Models\Client::STATUS_DEAL)
                    @if ($hasConvertedProject)
                        @if ($client->convertedProject)
                            <a href="{{ route('projects.show', $client->convertedProject) }}" class="btn-secondary">
                                <x-icon name="folder" class="h-4 w-4" />
                                Lihat proyek
                            </a>
                        @else
                            <span class="badge badge-green">Sudah dikonversi</span>
                        @endif
                    @else
                        <a href="{{ route('clients.projects.create', $client) }}" class="btn-primary" data-tour="client-convert">
                            <x-icon name="plus" class="h-4 w-4" />
                            Jadikan Proyek
                        </a>
                    @endif
                @endif
                <x-more-menu>
                    <a href="{{ route('clients.edit', $client) }}" class="menu-item"><x-icon name="pencil" class="h-4 w-4 text-faint" />Ubah data klien</a>
                    <a href="{{ route('quotes.create', ['client_id' => $client->id]) }}" class="menu-item"><x-icon name="file-text" class="h-4 w-4 text-faint" />Buat penawaran</a>
                    @if (auth()->user()->isAdmin())
                        <x-confirm-form
                            :action="route('clients.destroy', $client)"
                            title="Hapus klien ini?"
                            :description="'Data klien '.$client->name.' beserta riwayat follow-up akan dihapus permanen. Klien dengan proyek terhubung tidak dapat dihapus.'"
                            label="Hapus klien"
                            class="menu-item text-[var(--danger-text)]"
                            style="display: flex"
                        />
                    @endif
                </x-more-menu>
            </div>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-12">
        <div class="space-y-4 xl:col-span-8">
            <section class="card" id="follow-up" x-data="{ open: {{ $followUpHasErrors ? 'true' : 'false' }} }">
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <div class="flex items-center gap-2">
                        <div>
                            <h2 class="card-title">Riwayat follow-up</h2>
                        </div>
                    </div>
                    <button type="button" class="btn-secondary btn-sm" @click="open = !open">
                        <x-icon name="plus" class="h-3.5 w-3.5" />
                        <span x-text="open ? 'Tutup' : 'Tambah'">Tambah</span>
                    </button>
                </div>

                <div x-show="open" x-cloak x-transition class="border-b border-line-soft bg-[#FAFBFC] px-5 py-4">
                    <form method="POST" action="{{ route('clients.follow-ups.store', $client) }}" class="space-y-3">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="follow_up_date" class="label">Tanggal follow-up <span class="text-danger">*</span></label>
                                <input id="follow_up_date" name="follow_up_date" type="date" value="{{ old('follow_up_date', today()->format('Y-m-d')) }}" required class="input @error('follow_up_date') border-danger @enderror">
                                <x-field-error name="follow_up_date" />
                            </div>
                            <div>
                                <label for="follow_status" class="label">Status klien <span class="text-danger">*</span></label>
                                <select id="follow_status" name="status" required class="select @error('status') border-danger @enderror">
                                    @foreach (\App\Models\Client::STATUSES as $key => $label)
                                        <option value="{{ $key }}" @selected(old('status', $client->status) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-field-error name="status" />
                            </div>
                        </div>
                        <div>
                            <label for="note" class="label">Catatan follow-up <span class="text-danger">*</span></label>
                            <textarea id="note" name="note" rows="3" required maxlength="5000" class="textarea @error('note') border-danger @enderror" placeholder="Apa yang dibahas? Apa hasilnya?">{{ old('note') }}</textarea>
                            <x-field-error name="note" />
                        </div>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                            <div class="w-full sm:max-w-[220px]">
                                <label for="next_follow_up_date" class="label">Follow-up berikutnya</label>
                                <input id="next_follow_up_date" name="next_follow_up_date" type="date" value="{{ old('next_follow_up_date', $client->next_follow_up_date?->format('Y-m-d')) }}" class="input @error('next_follow_up_date') border-danger @enderror">
                                <x-field-error name="next_follow_up_date" />
                            </div>
                            <button type="submit" class="btn-primary">
                                <x-icon name="send" class="h-3.5 w-3.5" />
                                Simpan follow-up
                            </button>
                        </div>
                    </form>
                </div>

                <div class="px-5 py-5">
                    @if ($client->followUps->isEmpty())
                        <x-empty-state icon="message" title="Belum ada follow-up" description="Catat interaksi pertama untuk mulai membangun riwayat klien.">
                            <button type="button" class="btn-secondary btn-sm" @click="open = true">Tambah follow-up</button>
                        </x-empty-state>
                    @else
                        <ol class="relative ml-1.5 space-y-6 border-l border-line pl-5">
                            @foreach ($client->followUps as $followUp)
                                <li class="relative">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-xs font-semibold text-ink">{{ $followUp->follow_up_date->translatedFormat('d F Y') }}</p>
                                        <x-status-badge type="client" :status="$followUp->status" />
                                        @if ($loop->first && $followUp->next_follow_up_date)
                                            <span class="badge {{ $followUp->next_follow_up_date->lt(today()) && ! in_array($followUp->status, \App\Models\Client::CLOSED_STATUSES, true) ? 'badge-red' : 'badge-gray' }}">
                                                <x-icon name="calendar" class="h-3 w-3" />
                                                Berikutnya {{ $followUp->next_follow_up_date->translatedFormat('d M') }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-1.5 whitespace-pre-line text-[13.5px] leading-6 text-subtle">{{ $followUp->note }}</p>
                                    <p class="mt-1.5 text-xs text-faint">
                                        Dicatat oleh {{ $followUp->user?->name ?? 'Sistem' }} · {{ $followUp->created_at->translatedFormat('d M Y, H:i') }}
                                    </p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </section>

            <section class="card" data-tour="client-prospect">
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <div class="flex items-center gap-2">
                        <div>
                            <h2 class="card-title">Calon proyek</h2>
                        </div>
                    </div>
                </div>
                <div class="space-y-4 px-5 py-5">
                    @if ($client->prospective_project_name || $client->prospective_project_description)
                        @if ($client->prospective_project_name)
                            <div>
                                <p class="section-label">Nama calon proyek</p>
                                <p class="mt-1 text-[13.5px] font-semibold text-ink">{{ $client->prospective_project_name }}</p>
                            </div>
                        @endif
                        @if ($client->prospective_project_description)
                            <div>
                                <p class="section-label">Deskripsi calon proyek</p>
                                <p class="prose-lite mt-1.5">{{ $client->prospective_project_description }}</p>
                            </div>
                        @endif
                        <div class="flex flex-wrap items-center gap-3 border-t border-line-soft pt-3">
                            @if ($hasConvertedProject)
                                <span class="badge badge-green">Sudah dikonversi</span>
                                @if ($client->convertedProject)
                                    <a href="{{ route('projects.show', $client->convertedProject) }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Buka proyek hasil konversi</a>
                                @endif
                            @elseif ($client->status === \App\Models\Client::STATUS_DEAL)
                                <span class="text-xs text-muted">Klien sudah Deal dan siap dijadikan proyek.</span>
                            @else
                                <span class="text-xs text-muted">Data ini akan dipakai saat status klien menjadi Deal.</span>
                            @endif
                        </div>
                    @else
                        <div class="flex flex-col gap-3 rounded-lg border border-dashed border-line px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-[13px] font-semibold text-ink">Belum ada calon proyek.</p>
                                <p class="mt-0.5 text-xs leading-5 text-muted">Isi nama dan deskripsi agar form proyek otomatis terisi saat klien Deal.</p>
                            </div>
                            <a href="{{ route('clients.edit', $client) }}" class="btn-secondary btn-sm self-start sm:self-auto">
                                <x-icon name="pencil" class="h-3.5 w-3.5" />
                                Isi data
                            </a>
                        </div>
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <div class="flex items-center gap-2">
                        <div>
                            <h2 class="card-title">Kebutuhan &amp; catatan</h2>
                        </div>
                    </div>
                </div>
                <div class="px-5 py-5">
                    @if ($client->needs_notes)
                        <p class="prose-lite">{{ $client->needs_notes }}</p>
                    @else
                        <p class="text-[13.5px] italic text-faint">Belum ada catatan kebutuhan. Tambahkan lewat menu Edit.</p>
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <div class="flex items-center gap-2">
                        <div>
                            <h2 class="card-title">Proyek terhubung</h2>
                        </div>
                    </div>
                    <span class="badge badge-gray">{{ $client->projects->count() }} proyek</span>
                </div>

                @if ($client->projects->isEmpty())
                    <x-empty-state icon="folder" title="Belum ada proyek terhubung" description="Setelah status klien menjadi Deal, jadikan proyek agar progres bisa dipantau.">
                        @if ($client->status === \App\Models\Client::STATUS_DEAL && ! $hasConvertedProject)
                            <a href="{{ route('clients.projects.create', $client) }}" class="btn-secondary btn-sm">Jadikan Proyek</a>
                        @else
                            <a href="{{ route('projects.create', ['client_id' => $client->id]) }}" class="btn-secondary btn-sm">Buat proyek</a>
                        @endif
                    </x-empty-state>
                @else
                    <div class="divide-y divide-line-soft">
                        @foreach ($client->projects as $project)
                            <a href="{{ route('projects.show', $project) }}" class="flex items-start gap-3 px-5 py-4 transition hover:bg-[#FAFBFC]">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-hover text-xs font-bold text-subtle">
                                    {{ strtoupper(mb_substr($project->name, 0, 2)) }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="truncate text-[13.5px] font-semibold text-ink">{{ $project->name }}</p>
                                        <x-status-badge type="project" :status="$project->status" />
                                        @if ($project->is_conversion)
                                            <span class="badge badge-purple">Dari Deal</span>
                                        @endif
                                    </div>
                                    <div class="mt-2 flex items-center gap-3">
                                        <x-progress-bar :value="$project->progress_percent" class="flex-1" />
                                        <span class="w-8 text-right text-xs font-semibold tabular-nums text-subtle">{{ $project->progress_percent }}%</span>
                                    </div>
                                    <p class="mt-1.5 text-xs text-faint">{{ $project->done_tasks_count }}/{{ $project->tasks_count }} tugas selesai · {{ $project->deadline?->translatedFormat('d M Y') ?? 'tanpa deadline' }}</p>
                                </div>
                                <x-icon name="chevron-right" class="mt-2 h-4 w-4 shrink-0 text-faint" />
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="space-y-4 xl:col-span-4">
            <section class="card">
                <div class="border-b border-line-soft px-5 py-4">
                    <h2 class="card-title">Kontak &amp; jadwal</h2>
                </div>
                <div class="space-y-3 px-5 py-4">
                    @if ($whatsappUrl)
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" data-tour="client-wa" class="flex items-center gap-2.5 rounded-lg border border-line p-2.5 transition hover:border-line-strong hover:bg-surface-muted">
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-faint">WhatsApp</p>
                                <p class="truncate text-[13px] font-semibold text-ink">{{ $client->whatsapp }}</p>
                            </div>
                            <span class="ml-auto shrink-0 text-xs font-semibold text-[#216E4E]">Hubungi WA</span>
                            <x-icon name="external-link" class="h-3.5 w-3.5 text-faint" />
                        </a>
                    @else
                        <div class="flex items-center gap-2.5 rounded-lg border border-dashed border-line p-2.5">
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-faint">WhatsApp</p>
                                <p class="truncate text-[13px] font-medium text-muted">Nomor belum diisi</p>
                            </div>
                        </div>
                    @endif
                    @if ($client->email)
                        <a href="mailto:{{ $client->email }}" class="flex items-center gap-2.5 rounded-lg border border-line p-2.5 transition hover:border-line-strong hover:bg-surface-muted">
                            <x-icon name="mail" class="h-4 w-4 shrink-0 text-faint" />
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-faint">Email</p>
                                <p class="truncate text-[13px] font-semibold text-ink">{{ $client->email }}</p>
                            </div>
                            <x-icon name="external-link" class="ml-auto h-3.5 w-3.5 text-faint" />
                        </a>
                    @endif
                    <div class="rounded-lg bg-[#FAFBFC] p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-faint">Follow-up berikutnya</span>
                            @if ($client->isOverdue())
                                <span class="badge badge-red">Terlambat</span>
                            @endif
                        </div>
                        <p class="mt-1 flex items-center gap-1.5 text-[13.5px] font-semibold {{ $client->isOverdue() ? 'text-[#AE2E24]' : 'text-ink' }}">
                            <x-icon name="calendar" class="h-3.5 w-3.5" />
                            {{ $client->next_follow_up_date?->translatedFormat('d F Y') ?? 'Belum dijadwalkan' }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <h2 class="card-title">Penawaran</h2>
                    <a href="{{ route('quotes.create', ['client_id' => $client->id]) }}" class="btn-secondary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" />Buat</a>
                </div>
                @forelse ($client->quotes as $quote)
                    <a href="{{ route('quotes.show', $quote) }}" class="flex items-center gap-3 border-b border-line-soft px-5 py-3 transition last:border-b-0 hover:bg-surface-muted">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[13.5px] font-semibold text-ink">{{ $quote->title }}</span>
                            <span class="block text-xs tabular-nums text-muted">{{ $quote->number }} · {{ \App\Support\Rupiah::format($quote->total) }}</span>
                        </span>
                        <x-status-badge type="quote" :status="$quote->status" />
                    </a>
                @empty
                    <p class="px-5 py-4 text-xs text-muted">Belum ada penawaran untuk klien ini.</p>
                @endforelse
            </section>

            {{-- Nominal komisi hanya untuk tim keuangan. --}}
            @if ($client->isReferral() && auth()->user()->isFinanceTeam())
                <section class="card">
                    <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                        <x-icon name="sparkles" class="h-4 w-4 shrink-0 text-faint" />
                        <div class="flex-1">
                            <h2 class="card-title">Komisi referral</h2>
                            <p class="text-xs text-muted">{{ $client->contractTotal() > 0 ? 'Dihitung dari nilai kontrak proyek.' : 'Perkiraan, sampai proyek punya nilai kontrak.' }}</p>
                        </div>
                        <x-status-badge type="commission" :status="$client->commission_status" />
                    </div>
                    <div class="space-y-3 px-5 py-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs text-muted">Kode referral</span>
                            <span class="text-right text-xs font-semibold text-ink">{{ $client->referral_code ?: '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs text-muted">Penerima</span>
                            <span class="text-right text-xs font-semibold text-ink">{{ $client->commission_eligible_to ?: '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs text-muted">Perujuk</span>
                            @if ($client->relation)
                                <a href="{{ route('relations.show', $client->relation) }}" class="text-right text-xs font-semibold text-brand-600 hover:text-brand-700">
                                    {{ $client->relation->full_name }}
                                </a>
                            @else
                                <span class="text-right text-xs font-semibold text-ink">{{ $client->referred_by ?: '-' }}</span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs text-muted">Nilai proyek</span>
                            <span class="text-right text-xs font-semibold tabular-nums text-ink">Rp {{ number_format((float) $client->commissionBase(), 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs text-muted">Rate komisi</span>
                            <span class="text-right text-xs font-semibold text-ink">{{ rtrim(rtrim(number_format((float) $client->commission_rate, 2, ',', '.'), '0'), ',') }}%</span>
                        </div>
                        @if ($client->commission_paid_date)
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs text-muted">Dibayar pada</span>
                                <span class="text-right text-xs font-semibold text-ink">{{ $client->commission_paid_date->translatedFormat('d M Y') }}</span>
                            </div>
                        @endif
                        @if ($client->commission_proof_path)
                            <a href="{{ route('referrals.proof', $client) }}" class="flex items-center justify-center gap-1.5 rounded-lg border border-line px-3 py-2 text-xs font-semibold text-subtle transition hover:border-line-strong hover:bg-surface-muted">
                                <x-icon name="download" class="h-3.5 w-3.5" />
                                Unduh bukti komisi
                            </a>
                        @endif
                        <div class="rounded-lg border border-line-soft bg-surface-muted p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-muted">Total komisi</span>
                                <span class="text-[16px] font-bold tabular-nums text-ink">Rp {{ number_format((float) $client->commissionAmount(), 0, ',', '.') }}</span>
                            </div>
                            @if ($client->commission_paid_amount !== null && $client->commissionOutstanding() > 0)
                                <p class="mt-1 text-right text-xs font-semibold text-[#AE2E24]">Kurang bayar Rp {{ number_format($client->commissionOutstanding(), 0, ',', '.') }}</p>
                            @endif
                        </div>
                    </div>
                </section>
            @endif

            <x-fold title="Detail">
                <dl class="space-y-3 text-[13.5px]">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Dibuat oleh</dt>
                        <dd class="font-medium text-ink">{{ $client->creator?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Dibuat pada</dt>
                        <dd class="font-medium text-ink">{{ $client->created_at->translatedFormat('d M Y') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Diperbarui</dt>
                        <dd class="font-medium text-ink">{{ $client->updated_at->translatedFormat('d M Y') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Total proyek</dt>
                        <dd class="font-medium text-ink">{{ $client->projects->count() }}</dd>
                    </div>
                </dl>
            </x-fold>
        </div>
    </div>
</div>
@endsection
