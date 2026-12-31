@props(['project'])

@php
    $viewer = auth()->user();
    $canEdit = $viewer->can('update', $project);
    $isFinance = $viewer->isFinanceTeam();
    $showAmount = $viewer->can('viewFinance', $project);
    $done = $project->milestones->where('is_completed', true)->count();
@endphp

{{-- Tahap & termin: selesai -> disetujui klien -> ditagih. --}}
<section class="card scroll-mt-24" id="milestone">
    <div class="flex items-start justify-between gap-3 border-b border-line-soft px-5 py-4">
        <h2 class="card-title">Tahap &amp; termin</h2>
        <span class="text-[13px] tabular-nums text-muted">{{ $done }}/{{ $project->milestones->count() }}</span>
    </div>
    <div class="px-5 py-4">
        @if ($project->milestones->isEmpty())
            <p class="py-2 text-xs leading-5 text-muted">Belum ada tahap. Bagi proyek menjadi beberapa tahap supaya klien tahu apa yang sudah jadi.</p>
        @else
            <ul class="space-y-4">
                @foreach ($project->milestones as $milestone)
                    @php $invoice = $milestone->invoice; @endphp
                    <li x-data="{ editing: false }">
                        <div class="group flex items-start gap-2.5">
                            @if ($canEdit)
                                <form method="POST" action="{{ route('milestones.toggle', $milestone) }}" class="mt-0.5 shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="flex h-5 w-5 items-center justify-center rounded-full border transition {{ $milestone->is_completed ? 'border-ink bg-ink text-surface' : 'border-line-strong bg-surface text-transparent hover:border-brand-500 hover:text-brand-500' }}" title="{{ $milestone->is_completed ? 'Buka kembali' : 'Tandai selesai' }}" aria-label="{{ $milestone->is_completed ? 'Buka kembali' : 'Tandai selesai' }}: {{ $milestone->title }}">
                                        <x-icon name="check" class="h-3 w-3" />
                                    </button>
                                </form>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="text-[13.5px] font-semibold leading-5 text-ink">{{ $milestone->title }}</p>
                                <p class="text-xs {{ $milestone->isOverdue() ? 'font-semibold text-[var(--danger-text)]' : 'text-muted' }}">
                                    {{ $milestone->due_date?->translatedFormat('d M Y') ?? 'Tanpa tanggal' }}{{ $milestone->isOverdue() ? ' · terlambat' : '' }}@if ($showAmount && $milestone->amount) · <span class="font-semibold tabular-nums text-subtle">{{ \App\Support\Rupiah::format($milestone->amount) }}</span>@endif
                                </p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    @if ($milestone->approved_at)
                                        <span class="badge badge-green" title="{{ $milestone->approved_by_name }}, {{ $milestone->approved_at->translatedFormat('d M Y H:i') }}"><x-icon name="check" class="h-3 w-3" />Disetujui klien</span>
                                    @elseif ($milestone->is_completed)
                                        <span class="badge badge-amber">Menunggu klien</span>
                                        @if ($canEdit)
                                            <form method="POST" action="{{ route('milestones.approve', $milestone) }}">
                                                @csrf
                                                <button type="submit" class="text-xs font-semibold text-brand-600 hover:text-brand-700" title="Klien menyetujui lewat WhatsApp, email, atau rapat">Catat persetujuan</button>
                                            </form>
                                        @endif
                                    @endif
                                    @if ($isFinance)
                                        @if ($invoice)
                                            <a href="{{ route('finance.invoices.show', $invoice) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 hover:text-brand-700"><x-status-badge type="invoice" :status="$invoice->display_status" />{{ $invoice->number }}</a>
                                        @elseif ($milestone->amount)
                                            <a href="{{ route('finance.invoices.create', ['milestone_id' => $milestone->id]) }}" class="{{ $milestone->approved_at ? 'btn-secondary btn-sm' : 'text-xs font-semibold text-brand-600 hover:text-brand-700' }}">Buat tagihan</a>
                                        @endif
                                    @endif
                                </div>
                            </div>
                            @if (($canEdit || $isFinance) && ! $invoice)
                                <button type="button" class="reveal icon-btn -mr-1.5 h-7 w-7 shrink-0" @click="editing = !editing" :aria-expanded="editing" aria-label="Ubah {{ $milestone->title }}"><x-icon name="pencil" class="h-3.5 w-3.5" /></button>
                            @endif
                        </div>
                        @if (($canEdit || $isFinance) && ! $invoice)
                            <div x-show="editing" x-cloak class="mt-2.5 rounded-xl border border-line-soft bg-surface-muted p-3">
                                <form method="POST" action="{{ route('milestones.update', $milestone) }}" class="space-y-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="title" required maxlength="160" value="{{ $milestone->title }}" class="input" aria-label="Nama tahap">
                                    <input type="date" name="due_date" value="{{ $milestone->due_date?->format('Y-m-d') }}" class="input" aria-label="Target tanggal">
                                    @if ($isFinance)
                                        <input type="number" name="amount" min="0" step="1" value="{{ $milestone->amount }}" class="input tabular-nums" placeholder="Nilai termin (Rp)" aria-label="Nilai termin">
                                    @endif
                                    <button type="submit" class="btn-primary btn-sm">Simpan</button>
                                </form>
                                @if ($canEdit)
                                    <x-confirm-form :action="route('milestones.destroy', $milestone)" title="Hapus tahap ini?" :description="'Tahap '.$milestone->title.' akan dihapus dari proyek dan halaman publik.'" label="Hapus tahap" class="btn-ghost btn-sm mt-1 text-[var(--danger-text)]" />
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canEdit)
            <div x-data="{ adding: {{ old('title') !== null ? 'true' : 'false' }} }" class="mt-3">
            <button type="button" x-show="! adding" class="menu-item -mx-3 text-muted" @click="adding = true; $nextTick(() => $refs.stage.focus())"><x-icon name="plus" class="h-4 w-4" />Tambah tahap</button>
            <form x-show="adding" x-cloak method="POST" action="{{ route('projects.milestones.store', $project) }}" class="space-y-2">
                @csrf
                <input x-ref="stage" type="text" name="title" required maxlength="160" value="{{ old('title') }}" placeholder="Misalnya Desain final" class="input" aria-label="Nama tahap baru">
                <x-field-error name="title" />
                <div class="flex flex-wrap items-center gap-2">
                    <input type="date" name="due_date" value="{{ old('due_date') }}" class="input min-w-[130px] flex-1" aria-label="Target tanggal">
                    @if ($isFinance)
                        <input type="number" name="amount" min="0" step="1" value="{{ old('amount') }}" class="input min-w-[130px] flex-1 tabular-nums" placeholder="Nilai termin (Rp)" aria-label="Nilai termin">
                    @endif
                    <button type="submit" class="btn-secondary shrink-0"><x-icon name="plus" class="h-3.5 w-3.5" />Tambah</button>
                </div>
            </form>
            </div>
        @endif
    </div>
</section>
