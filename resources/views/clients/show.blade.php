@extends('layouts.app')

@section('title', $client->name)
@section('section', 'Klien')

@php
    $statusDots = [
        'baru' => 'bg-brand-400',
        'dihubungi' => 'bg-teal',
        'negosiasi' => 'bg-warning',
        'deal' => 'bg-success',
        'gagal' => 'bg-danger',
    ];
    $waNumber = preg_replace('/\D/', '', (string) $client->whatsapp);
    if (str_starts_with($waNumber, '0')) {
        $waNumber = '62'.substr($waNumber, 1);
    }
    $followUpHasErrors = $errors->hasAny(['follow_up_date', 'note', 'next_follow_up_date', 'status']);
@endphp

@section('content')
<div class="space-y-5">
    <div>
        <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
            <a href="{{ route('clients.index') }}" class="hover:text-subtle">Klien</a>
            <span>/</span>
            <span class="max-w-[240px] truncate">{{ $client->name }}</span>
        </div>

        <div class="mt-3 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex items-start gap-3.5">
                <x-avatar :user="null" :name="$client->name" size="h-12 w-12" text="text-[15px]" />
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-[24px] font-semibold tracking-[-0.03em] text-ink">{{ $client->name }}</h1>
                        <x-status-badge type="client" :status="$client->status" />
                        <x-status-badge type="source" :status="$client->source" />
                    </div>
                    <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[12px] text-muted">
                        <span class="flex items-center gap-1.5"><x-icon name="building" class="h-3.5 w-3.5 text-faint" />{{ $client->company ?: 'Tanpa perusahaan' }}</span>
                        <span class="text-faint">·</span>
                        <span class="flex items-center gap-1.5"><x-icon name="phone" class="h-3.5 w-3.5 text-faint" />{{ $client->whatsapp }}</span>
                        @if ($client->email)
                            <span class="text-faint">·</span>
                            <span class="flex items-center gap-1.5"><x-icon name="mail" class="h-3.5 w-3.5 text-faint" />{{ $client->email }}</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($client->status === \App\Models\Client::STATUS_DEAL)
                    <a href="{{ route('projects.create', ['client_id' => $client->id]) }}" class="btn-primary">
                        <x-icon name="plus" class="h-4 w-4" />
                        Buat proyek
                    </a>
                @endif
                <a href="#follow-up" class="btn-secondary">
                    <x-icon name="message" class="h-4 w-4" />
                    Tambah follow-up
                </a>
                <a href="{{ route('clients.edit', $client) }}" class="btn-secondary">
                    <x-icon name="pencil" class="h-3.5 w-3.5" />
                    Edit
                </a>
                @if (auth()->user()->isDirector())
                    <x-confirm-form
                        :action="route('clients.destroy', $client)"
                        title="Hapus klien ini?"
                        :description="'Data klien '.$client->name.' beserta riwayat follow-up akan dihapus permanen. Klien dengan proyek terhubung tidak dapat dihapus.'"
                        label="Hapus"
                        class="btn-secondary text-[#AE2E24]"
                        icon="trash"
                    />
                @endif
            </div>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-12">
        <div class="space-y-4 xl:col-span-8">
            <section class="card">
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-purple-soft text-[#5E4DB2]">
                            <x-icon name="file-text" class="h-4 w-4" />
                        </span>
                        <div>
                            <h2 class="card-title">Kebutuhan &amp; catatan</h2>
                            <p class="text-[11px] text-muted">Konteks internal untuk tim.</p>
                        </div>
                    </div>
                    <span class="badge badge-gray"><x-icon name="lock" class="h-3 w-3" />Internal</span>
                </div>
                <div class="px-5 py-5">
                    @if ($client->needs_notes)
                        <p class="prose-lite">{{ $client->needs_notes }}</p>
                    @else
                        <p class="text-[12.5px] italic text-faint">Belum ada catatan kebutuhan. Tambahkan lewat menu Edit.</p>
                    @endif
                </div>
            </section>

            <section class="card" id="follow-up" x-data="{ open: {{ $followUpHasErrors ? 'true' : 'false' }} }">
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-info-soft text-brand-600">
                            <x-icon name="message" class="h-4 w-4" />
                        </span>
                        <div>
                            <h2 class="card-title">Riwayat follow-up</h2>
                            <p class="text-[11px] text-muted">{{ $client->followUps->count() }} catatan · terbaru di atas.</p>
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
                                    <span class="absolute -left-[27px] top-0.5 flex h-3.5 w-3.5 items-center justify-center rounded-full bg-white ring-4 ring-white">
                                        <span class="h-2 w-2 rounded-full {{ $statusDots[$followUp->status] ?? 'bg-faint' }}"></span>
                                    </span>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-[11.5px] font-semibold text-ink">{{ $followUp->follow_up_date->translatedFormat('d F Y') }}</p>
                                        <x-status-badge type="client" :status="$followUp->status" />
                                        @if ($loop->first && $followUp->next_follow_up_date)
                                            <span class="badge {{ $followUp->next_follow_up_date->lt(today()) && ! in_array($followUp->status, \App\Models\Client::CLOSED_STATUSES, true) ? 'badge-red' : 'badge-gray' }}">
                                                <x-icon name="calendar" class="h-3 w-3" />
                                                Berikutnya {{ $followUp->next_follow_up_date->translatedFormat('d M') }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-1.5 whitespace-pre-line text-[12.5px] leading-6 text-subtle">{{ $followUp->note }}</p>
                                    <p class="mt-1.5 text-[10px] text-faint">
                                        Dicatat oleh {{ $followUp->user?->name ?? 'Sistem' }} · {{ $followUp->created_at->translatedFormat('d M Y, H:i') }}
                                    </p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-success-soft text-[#216E4E]">
                            <x-icon name="folder" class="h-4 w-4" />
                        </span>
                        <div>
                            <h2 class="card-title">Proyek terhubung</h2>
                            <p class="text-[11px] text-muted">Riwayat pekerjaan untuk klien ini.</p>
                        </div>
                    </div>
                    <span class="badge badge-gray">{{ $client->projects->count() }} proyek</span>
                </div>

                @if ($client->projects->isEmpty())
                    <x-empty-state icon="folder" title="Belum ada proyek terhubung" description="Setelah status klien menjadi Deal, buat proyek agar progres bisa dipantau.">
                        <a href="{{ route('projects.create', ['client_id' => $client->id]) }}" class="btn-secondary btn-sm">Buat proyek</a>
                    </x-empty-state>
                @else
                    <div class="divide-y divide-line-soft">
                        @foreach ($client->projects as $project)
                            <a href="{{ route('projects.show', $project) }}" class="flex items-start gap-3 px-5 py-4 transition hover:bg-[#FAFBFC]">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-info-soft text-[11px] font-bold text-brand-600">
                                    {{ strtoupper(mb_substr($project->name, 0, 2)) }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="truncate text-[13px] font-semibold text-ink">{{ $project->name }}</p>
                                        <x-status-badge type="project" :status="$project->status" />
                                    </div>
                                    <div class="mt-2 flex items-center gap-3">
                                        <x-progress-bar :value="$project->progress_percent" class="flex-1" :tone="$project->status === 'selesai' ? 'green' : 'brand'" />
                                        <span class="w-8 text-right text-[10.5px] font-semibold tabular-nums text-subtle">{{ $project->progress_percent }}%</span>
                                    </div>
                                    <p class="mt-1.5 text-[10.5px] text-faint">{{ $project->done_tasks_count }}/{{ $project->tasks_count }} tugas selesai · {{ $project->deadline?->translatedFormat('d M Y') ?? 'tanpa deadline' }}</p>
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
                    <p class="mt-0.5 text-[11px] text-muted">Hanya untuk tim internal.</p>
                </div>
                <div class="space-y-3 px-5 py-4">
                    <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2.5 rounded-lg border border-line p-2.5 transition hover:border-[#BAF3DB] hover:bg-success-soft/40">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-success-soft text-[#216E4E]"><x-icon name="message" class="h-3.5 w-3.5" /></span>
                        <div class="min-w-0">
                            <p class="text-[10px] font-medium text-faint">WhatsApp</p>
                            <p class="truncate text-[12px] font-semibold text-ink">{{ $client->whatsapp }}</p>
                        </div>
                        <x-icon name="external-link" class="ml-auto h-3.5 w-3.5 text-faint" />
                    </a>
                    @if ($client->email)
                        <a href="mailto:{{ $client->email }}" class="flex items-center gap-2.5 rounded-lg border border-line p-2.5 transition hover:border-brand-200 hover:bg-info-soft/40">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-info-soft text-brand-600"><x-icon name="mail" class="h-3.5 w-3.5" /></span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-medium text-faint">Email</p>
                                <p class="truncate text-[12px] font-semibold text-ink">{{ $client->email }}</p>
                            </div>
                            <x-icon name="external-link" class="ml-auto h-3.5 w-3.5 text-faint" />
                        </a>
                    @endif
                    <div class="rounded-lg bg-[#FAFBFC] p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-medium text-faint">Follow-up berikutnya</span>
                            @if ($client->isOverdue())
                                <span class="badge badge-red"><span class="badge-dot"></span>Terlambat</span>
                            @endif
                        </div>
                        <p class="mt-1 flex items-center gap-1.5 text-[12.5px] font-semibold {{ $client->isOverdue() ? 'text-[#AE2E24]' : 'text-ink' }}">
                            <x-icon name="calendar" class="h-3.5 w-3.5" />
                            {{ $client->next_follow_up_date?->translatedFormat('d F Y') ?? 'Belum dijadwalkan' }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="border-b border-line-soft px-5 py-4">
                    <h2 class="card-title">Pipeline</h2>
                    <p class="mt-0.5 text-[11px] text-muted">Posisi klien saat ini.</p>
                </div>
                <div class="px-5 py-4">
                    <ol class="space-y-0.5">
                        @foreach (\App\Models\Client::STATUSES as $key => $label)
                            @php $isCurrent = $client->status === $key; @endphp
                            <li class="relative flex items-center gap-2.5 rounded-md px-2 py-1.5 {{ $isCurrent ? 'bg-info-soft' : '' }}">
                                <span class="flex h-4 w-4 items-center justify-center rounded-full {{ $isCurrent ? 'bg-brand-500 text-white' : 'bg-[#EBECF0] text-transparent' }}">
                                    @if ($isCurrent)
                                        <x-icon name="check" class="h-2.5 w-2.5" />
                                    @endif
                                </span>
                                <span class="text-[12px] {{ $isCurrent ? 'font-semibold text-brand-700' : 'font-medium text-muted' }}">{{ $label }}</span>
                                @if ($isCurrent)
                                    <span class="ml-auto text-[9.5px] font-bold uppercase tracking-[0.06em] text-brand-600">Saat ini</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>

            @if ($client->isReferral())
                <section class="card">
                    <div class="flex items-center gap-2 border-b border-line-soft px-5 py-4">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-purple-soft text-[#5E4DB2]">
                            <x-icon name="sparkles" class="h-4 w-4" />
                        </span>
                        <div class="flex-1">
                            <h2 class="card-title">Komisi referral</h2>
                            <p class="text-[11px] text-muted">Dihitung dari nilai proyek.</p>
                        </div>
                        <x-status-badge type="commission" :status="$client->commission_status" />
                    </div>
                    <div class="space-y-3 px-5 py-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[11px] text-muted">Penerima</span>
                            <span class="text-right text-[11.5px] font-semibold text-ink">{{ $client->commission_eligible_to ?: '—' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[11px] text-muted">Perujuk</span>
                            <span class="text-right text-[11.5px] font-semibold text-ink">{{ $client->referred_by ?: '—' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[11px] text-muted">Nilai proyek</span>
                            <span class="text-right text-[11.5px] font-semibold tabular-nums text-ink">Rp {{ number_format((float) $client->project_value, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[11px] text-muted">Rate komisi</span>
                            <span class="text-right text-[11.5px] font-semibold text-ink">{{ rtrim(rtrim(number_format((float) $client->commission_rate, 2, ',', '.'), '0'), ',') }}%</span>
                        </div>
                        <div class="rounded-lg border border-purple-soft bg-purple-soft/60 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10.5px] font-semibold text-[#5E4DB2]">Total komisi</span>
                                <span class="text-[16px] font-bold tabular-nums text-[#5E4DB2]">Rp {{ number_format((float) $client->commissionAmount(), 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            <section class="card">
                <div class="border-b border-line-soft px-5 py-4">
                    <h2 class="card-title">Detail</h2>
                </div>
                <dl class="space-y-3 px-5 py-4 text-[11.5px]">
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
            </section>
        </div>
    </div>
</div>
@endsection
