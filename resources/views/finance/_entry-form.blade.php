@php
    $projects = $projects ?? collect($lockedProject ? [$lockedProject] : []);
    $selectedType = old('type', $entry->type ?? \App\Models\FinanceEntry::TYPE_MASUK);
    $selectedProject = old('project_id', $entry->project_id ?? ($lockedProject->id ?? ''));
    $selectedCategory = old('finance_category_id', $entry->finance_category_id ?? '');
    $selectedUser = old('user_id', $entry->user_id ?? '');
    $selectedDate = old('entry_date', $entry->entry_date?->format('Y-m-d') ?? today()->format('Y-m-d'));
    $selectedNominal = old('nominal', $entry->nominal ?? '');
    $selectedPercentage = old('percentage', $entry->percentage ?? '');
    $accounts = \App\Models\FinanceAccount::query()
        ->where(fn ($query) => $query->active()->orWhere('id', $entry->account_id))
        ->orderBy('id')
        ->get(['id', 'name']);
    // Transaksi baru langsung memakai rekening utama; transaksi lama tetap apa adanya.
    $selectedAccount = old('account_id', $entry->exists ? $entry->account_id : $accounts->first()?->id);
    $contracts = $projects->mapWithKeys(fn ($project) => [(string) $project->id => (int) ($project->nilai_kontrak ?? 0)]);
@endphp

<form
    method="POST"
    enctype="multipart/form-data"
    action="{{ $action }}"
    class="space-y-5"
    x-data="{
        type: @js($selectedType),
        projectId: @js((string) $selectedProject),
        percentage: @js((string) $selectedPercentage),
        contracts: @js($contracts),
        get contract() { return Number(this.contracts[this.projectId] || 0); },
        get computedNominal() {
            const pct = parseFloat(String(this.percentage).replace(',', '.'));
            if (!Number.isFinite(pct) || this.contract <= 0) return 0;
            return Math.round(this.contract * pct / 100);
        },
        get formattedComputed() {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(this.computedNominal);
        }
    }"
>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="type" class="label">Jenis transaksi</label>
            <select id="type" name="type" class="select" x-model="type" required>
                @foreach (\App\Models\FinanceEntry::TYPES as $value => $label)
                    <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <x-field-error name="type" />
        </div>

        <div>
            <label for="entry_date" class="label">Tanggal</label>
            <input id="entry_date" name="entry_date" type="date" class="input tabular-nums" value="{{ $selectedDate }}" required>
            <x-field-error name="entry_date" />
        </div>

        @if ($lockProject && $lockedProject)
            <div class="sm:col-span-2">
                <span class="label">Proyek</span>
                <div class="flex items-center gap-2 rounded-lg border border-line bg-surface-muted px-3 py-2 text-[13.5px] font-medium text-subtle">
                    <x-icon name="folder" class="h-4 w-4 text-faint" />
                    {{ $lockedProject->name }}
                </div>
                <input type="hidden" name="project_id" value="{{ $lockedProject->id }}">
            </div>
        @else
            <div class="sm:col-span-2">
                <label for="project_id" class="label">Proyek</label>
                <select id="project_id" name="project_id" class="select" x-model="projectId">
                    <option value="">Tanpa proyek — operasional studio</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected((string) $selectedProject === (string) $project->id)>
                            {{ $project->name }}
                        </option>
                    @endforeach
                </select>
                <p class="help-text">Cadangan wajib terhubung ke proyek karena nominal persentasenya dihitung dari nilai kontrak.</p>
                <x-field-error name="project_id" />
            </div>
        @endif

        <div>
            <label for="finance_category_id" class="label">Kategori</label>
            <select id="finance_category_id" name="finance_category_id" class="select">
                <option value="">Tanpa kategori</option>
                @foreach ($categories->groupBy('kind') as $kind => $group)
                    <optgroup label="{{ \App\Models\FinanceCategory::KINDS[$kind] ?? ucfirst((string) $kind) }}">
                        @foreach ($group as $category)
                            <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <x-field-error name="finance_category_id" />
        </div>

        <div>
            <label for="label" class="label">Label transaksi</label>
            <input id="label" name="label" type="text" class="input" value="{{ old('label', $entry->label) }}" maxlength="160" placeholder="Contoh: Termin 1 pembayaran klien" required>
            <x-field-error name="label" />
        </div>

        <div>
            <label for="nominal" class="label">Nominal (Rp)</label>
            <input id="nominal" name="nominal" type="number" min="0" step="1" class="input tabular-nums" value="{{ $selectedNominal }}" placeholder="0">
            <p class="help-text" x-show="type === 'alokasi'" x-cloak>Jika persentase diisi, nominal dihitung otomatis dari nilai kontrak dan kolom ini diabaikan.</p>
            <x-field-error name="nominal" />
        </div>

        <div x-show="type === 'alokasi'" x-cloak>
            <label for="percentage" class="label">Persentase dari kontrak (%)</label>
            <input id="percentage" name="percentage" type="number" min="0" max="100" step="0.01" class="input tabular-nums" x-model="percentage" placeholder="Contoh: 5">
            <p class="mt-1.5 text-xs leading-4 text-muted" x-show="percentage !== ''">
                Nominal hasil: <span class="font-semibold text-ink" x-text="formattedComputed"></span>
                <span class="text-faint">·</span>
                <span x-text="'Kontrak ' + new Intl.NumberFormat('id-ID').format(contract)"></span>
            </p>
            <x-field-error name="percentage" />
        </div>

        <div x-show="type !== 'alokasi'" x-cloak>
            <label for="account_id" class="label">Rekening</label>
            <select id="account_id" name="account_id" class="select">
                <option value="">Belum dipilih</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected((string) $selectedAccount === (string) $account->id)>{{ $account->name }}</option>
                @endforeach
            </select>
            @if ($accounts->isEmpty())
                <p class="help-text"><a href="{{ route('finance.accounts.index') }}" class="font-semibold text-brand-600">Tambah rekening</a> agar saldonya terhitung.</p>
            @endif
            <x-field-error name="account_id" />
        </div>

        <div x-show="type !== 'alokasi'" x-cloak>
            <label for="proof" class="label">Bukti transaksi (opsional)</label>
            <input id="proof" name="proof" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="input file-input">
            <p class="help-text">{{ $entry->proof_path ? 'Sudah ada: '.$entry->proof_name.'. Pilih berkas baru untuk mengganti.' : 'PDF atau foto struk, maksimal 5 MB.' }}</p>
            <x-field-error name="proof" />
        </div>

        <div x-show="type === 'keluar'" x-cloak>
            <label for="user_id" class="label">Anggota penerima (opsional)</label>
            <select id="user_id" name="user_id" class="select">
                <option value="">Bukan gaji anggota</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected((string) $selectedUser === (string) $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
            <p class="help-text">Untuk gaji anggota. Staff hanya melihat nominal gajinya sendiri di tab proyek.</p>
            <x-field-error name="user_id" />
        </div>

        <div class="sm:col-span-2">
            <label for="notes" class="label">Catatan</label>
            <textarea id="notes" name="notes" rows="3" class="textarea min-h-[84px]" maxlength="5000" placeholder="Termin, vendor, atau keterangan tambahan">{{ old('notes', $entry->notes) }}</textarea>
            <x-field-error name="notes" />
        </div>
    </div>

    <div class="flex flex-col-reverse gap-2 border-t border-line-soft pt-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="flex items-start gap-1.5 text-xs leading-4 text-faint">
            <x-icon name="lock" class="mt-px h-3.5 w-3.5 shrink-0" />
            Data keuangan tidak pernah ditampilkan di halaman publik.
        </p>
        <div class="flex items-center gap-2 sm:justify-end">
            <a href="{{ $cancelUrl ?? url()->previous() }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" />
                {{ $submitLabel ?? 'Simpan transaksi' }}
            </button>
        </div>
    </div>
</form>
