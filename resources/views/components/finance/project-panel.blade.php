@props([
    'project',
    'summary',
    'entries',
    'categories',
    'users',
    'canManage' => false,
    'isFinanceTeam' => false,
])

<div class="space-y-5" data-tour="finance-project-tab">
    <x-finance.summary-cards :summary="$summary" />

    <div class="grid gap-4 xl:grid-cols-12">
        <div class="min-w-0 space-y-4 xl:col-span-8">
            <section class="card overflow-hidden">
                <div class="flex flex-col gap-3 border-b border-line-soft px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="card-title">Transaksi proyek</h2>
                        <p class="mt-0.5 text-xs text-muted">
                            {{ $summary['entries_count'] }} transaksi tercatat.
                            @if (! $canManage)
                                Tampilan baca-saja untuk anggota proyek.
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($canManage)
                            <a href="{{ route('finance.transactions.index', ['project_id' => $project->id]) }}" class="btn-secondary btn-sm">
                                <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                                Kelola di modul
                            </a>
                        @else
                            <span class="badge"><x-icon name="eye" class="h-3 w-3" />Baca saja</span>
                        @endif
                    </div>
                </div>

                <x-finance.entry-table
                    :entries="$entries"
                    :viewer="auth()->user()"
                    :show-project="false"
                    :can-manage="$canManage"
                    :project="$project"
                />
            </section>

            @if ($canManage)
                <section class="card p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="card-title">Tambah transaksi proyek</h2>
                            <p class="mt-0.5 text-xs text-muted">Catat pembayaran klien, pengeluaran, atau cadangan khusus proyek ini.</p>
                        </div>
                        <span class="badge">{{ $project->name }}</span>
                    </div>

                    <div class="mt-5">
                        @include('finance._entry-form', [
                            'entry' => new \App\Models\FinanceEntry(['type' => \App\Models\FinanceEntry::TYPE_MASUK, 'entry_date' => today(), 'project_id' => $project->id]),
                            'action' => route('projects.finance.entries.store', $project),
                            'method' => 'POST',
                            'cancelUrl' => route('projects.finance', $project),
                            'submitLabel' => 'Simpan transaksi proyek',
                            'lockProject' => true,
                            'lockedProject' => $project,
                        ])
                    </div>
                </section>
            @endif
        </div>

        <div class="min-w-0 space-y-4 xl:col-span-4">
            @if ($canManage)
                <x-project-stages :project="$project" />

                <section class="card overflow-hidden">
                    <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                        <h2 class="card-title">Tagihan proyek</h2>
                        <a href="{{ route('finance.invoices.create', ['project_id' => $project->id]) }}" class="btn-secondary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" />Tagihan</a>
                    </div>
                    @if ($project->invoices->isEmpty())
                        <p class="px-5 py-4 text-xs text-muted">Belum ada tagihan untuk proyek ini.</p>
                    @else
                        <x-finance.invoice-rows :invoices="$project->invoices" :show-client="false" compact />
                    @endif
                </section>

                <section class="card p-5">
                    <h2 class="card-title">Pengaturan kontrak</h2>
                    <p class="mt-0.5 text-xs text-muted">Nilai kontrak menjadi dasar sisa tagihan dan persentase cadangan.</p>

                    <form method="POST" action="{{ route('projects.finance.update', $project) }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="nilai_kontrak" class="label">Nilai kontrak (Rp)</label>
                            <input
                                id="nilai_kontrak"
                                name="nilai_kontrak"
                                type="number"
                                min="0"
                                step="1"
                                class="input tabular-nums"
                                value="{{ old('nilai_kontrak', (int) $project->nilai_kontrak) }}"
                                required
                            >
                            @if ($project->quote && (int) $project->nilai_kontrak !== $project->quote->total)
                                <p class="help-text">Penawaran <a href="{{ route('quotes.show', $project->quote) }}" class="font-semibold text-brand-600">{{ $project->quote->number }}</a> yang diterima bernilai {{ \App\Support\Rupiah::format($project->quote->total) }}.</p>
                            @endif
                            <x-field-error name="nilai_kontrak" />
                        </div>

                        <div>
                            <label for="finance_notes" class="label">Catatan keuangan</label>
                            <textarea id="finance_notes" name="finance_notes" rows="3" class="textarea min-h-[84px]" maxlength="5000" placeholder="Termin, vendor, atau catatan internal">{{ old('finance_notes', $project->finance_notes) }}</textarea>
                            <x-field-error name="finance_notes" />
                        </div>

                        <button type="submit" class="btn-primary w-full">
                            <x-icon name="check" class="h-4 w-4" />
                            Simpan pengaturan
                        </button>
                    </form>
                </section>
            @elseif ($project->finance_notes)
                <section class="card p-5">
                    <h2 class="card-title">Catatan keuangan</h2>
                    <p class="mt-2 whitespace-pre-line text-xs leading-5 text-muted">{{ $project->finance_notes }}</p>
                </section>
            @endif

            <section class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-muted">Komisi referral</p>
                        <p class="mt-1 text-xs text-muted">Dihitung otomatis dari data referral klien.</p>
                    </div>
                    <x-icon name="sparkles" class="h-4 w-4 text-faint" />
                </div>

                @if ($summary['referral'] !== null)
                    <p class="mt-3 text-[20px] font-semibold leading-none tabular-nums text-ink">{{ \App\Support\Rupiah::format($summary['referral']) }}</p>
                    <p class="mt-1.5 text-xs leading-4 text-muted">
                        {{ $project->client?->commission_eligible_to ?: $project->client?->referred_by ?: 'Referral' }}
                        @if ($project->client?->commission_rate !== null)
                            · {{ rtrim(rtrim(number_format((float) $project->client->commission_rate, 2, ',', '.'), '0'), ',') }}% dari nilai proyek klien
                        @endif
                    </p>
                    <span class="badge mt-2">{{ $project->client?->commission_status_label ?? 'Belum dibayar' }}</span>
                @else
                    <p class="mt-3 text-[12px] text-muted">Proyek ini bukan proyek referral, sehingga tidak ada komisi terhitung.</p>
                @endif
            </section>

            <section class="card p-5">
                <div class="flex items-start gap-2.5">
                    <x-icon name="lock" class="mt-0.5 h-4 w-4 shrink-0 text-faint" />
                    <div>
                        <p class="text-xs font-semibold text-ink">Data keuangan privat</p>
                        <p class="mt-1 text-xs leading-4 text-muted">Keuangan proyek tidak pernah tampil di halaman publik. Staff anggota hanya dapat membaca tab ini; perubahan hanya untuk tim keuangan.</p>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
