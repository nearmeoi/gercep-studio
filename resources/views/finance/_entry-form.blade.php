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
    $types = [
        'masuk' => ['label' => 'Uang masuk', 'icon' => 'trending-up', 'hint' => 'Diterima dari klien atau sumber lain', 'hue' => 'hue-3'],
        'keluar' => ['label' => 'Uang keluar', 'icon' => 'wallet', 'hint' => 'Bayaran tim, hosting, alat, dan lainnya', 'hue' => 'hue-4'],
        'alokasi' => ['label' => 'Sisihkan', 'icon' => 'shield', 'hint' => 'Cadangan garansi atau pajak, uangnya belum keluar', 'hue' => 'hue-0'],
    ];
    $hasExtras = $errors->hasAny(['proof', 'notes']) || filled(old('notes', $entry->notes));
@endphp

<form
    method="POST"
    enctype="multipart/form-data"
    action="{{ $action }}"
    class="space-y-5"
    x-data="{
        type: @js($selectedType),
        projectId: @js((string) $selectedProject),
        nominal: @js(preg_replace('/\D/', '', (string) $selectedNominal)),
        percentage: @js((string) $selectedPercentage),
        category: @js((string) $selectedCategory),
        saved: @js((string) $entry->finance_category_id),
        categories: @js($categories->map(fn ($category) => ['id' => (string) $category->id, 'name' => $category->name, 'kind' => $category->kind])->values()),
        contracts: @js($contracts),
        get contract() { return Number(this.contracts[this.projectId] || 0); },
        get options() { return this.categories.filter((item) => [this.type, 'semua'].includes(item.kind) || item.id === this.saved); },
        thousands(value) { return value === '' ? '' : Number(value).toLocaleString('id-ID'); },
        typeNominal(input) { this.nominal = input.value.replace(/\D/g, '').slice(0, 13); this.percentage = ''; input.value = this.thousands(this.nominal); },
        fromPercentage() {
            const percent = parseFloat(String(this.percentage).replace(',', '.'));
            this.nominal = Number.isFinite(percent) ? String(Math.round(this.contract * percent / 100)) : '';
        },
        changeType() {
            this.percentage = '';
            if (! this.options.some((item) => item.id === this.category)) this.category = '';
        },
    }"
>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <fieldset>
        <legend class="sr-only">Jenis transaksi</legend>
        <div class="grid grid-cols-3 gap-2 sm:gap-3">
            @foreach ($types as $value => $option)
                <label class="{{ $option['hue'] }} flex cursor-pointer flex-col items-center gap-1.5 rounded-2xl border border-line p-3 text-center transition hover:border-[rgb(var(--module))] has-[:checked]:border-[rgb(var(--module))] has-[:checked]:bg-[rgb(var(--module)/.08)] has-[:checked]:shadow-[0_0_0_1px_rgb(var(--module))] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-300">
                    <input type="radio" name="type" value="{{ $value }}" class="sr-only" x-model="type" @change="changeType()" @checked($selectedType === $value) required>
                    <x-icon :name="$option['icon']" class="h-5 w-5 text-[rgb(var(--module))]" />
                    <span class="text-[13.5px] font-bold text-ink">{{ $option['label'] }}</span>
                    <span class="hidden text-xs leading-4 text-muted sm:block">{{ $option['hint'] }}</span>
                </label>
            @endforeach
        </div>
        <x-field-error name="type" />
    </fieldset>

    @if (($unpaid ?? collect())->isNotEmpty())
        <p class="rounded-xl bg-surface-muted px-4 py-3 text-[13.5px] leading-5 text-muted" x-show="type === 'masuk'">
            Klien membayar tagihan? Catat lewat
            @foreach ($unpaid as $invoice)<a href="{{ route('finance.invoices.show', $invoice) }}" class="font-semibold text-brand-600">{{ $invoice->number }}</a>{{ $loop->last ? '' : ', ' }}@endforeach
            supaya tagihannya ikut lunas.
        </p>
    @endif

    <div class="flex flex-wrap items-start gap-3">
        <div class="min-w-0 flex-1 basis-56">
            <label for="nominal" class="label">Nominal</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-[17px] font-semibold text-muted">Rp</span>
                <input id="nominal" name="nominal" type="text" inputmode="numeric" autocomplete="off" class="input h-14 pl-12 text-[24px] font-bold tabular-nums tracking-[-0.02em]" value="{{ $selectedNominal === '' || $selectedNominal === null ? '' : number_format((int) preg_replace('/\D/', '', (string) $selectedNominal), 0, ',', '.') }}" :value="thousands(nominal)" @input="typeNominal($el)" placeholder="0" required>
            </div>
            <x-field-error name="nominal" />
        </div>
        <div class="w-36" x-show="type === 'alokasi' && contract > 0" x-cloak>
            <label for="percentage" class="label">atau % kontrak</label>
            <input id="percentage" name="percentage" type="number" min="0" max="100" step="0.01" class="input h-14 text-[20px] font-bold tabular-nums" x-model="percentage" @input="fromPercentage()" :disabled="type !== 'alokasi' || percentage === '' && contract <= 0" placeholder="5">
            <x-field-error name="percentage" />
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @if ($lockProject && $lockedProject)
            <input type="hidden" name="project_id" value="{{ $lockedProject->id }}">
        @else
            <div class="sm:col-span-2">
                <label for="project_id" class="label">Proyek</label>
                <select id="project_id" name="project_id" class="select" x-model="projectId" @change="percentage !== '' && fromPercentage()">
                    <option value="">Tanpa proyek (operasional studio)</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected((string) $selectedProject === (string) $project->id)>{{ $project->name }}</option>
                    @endforeach
                </select>
                <p class="help-text" x-show="type === 'alokasi' && projectId === ''" x-cloak>Pilih proyeknya: cadangan selalu disisihkan dari satu proyek.</p>
                <x-field-error name="project_id" />
            </div>
        @endif

        <div>
            <label for="finance_category_id" class="label">Untuk apa</label>
            <select id="finance_category_id" name="finance_category_id" class="select" x-model="category">
                <option value="">Pilih kategori</option>
                <template x-for="item in options" :key="item.id">
                    <option :value="item.id" :selected="item.id === category" x-text="item.name"></option>
                </template>
            </select>
            <x-field-error name="finance_category_id" />
        </div>

        <div>
            <label for="label" class="label">Keterangan</label>
            <input id="label" name="label" type="text" class="input" value="{{ old('label', $entry->label) }}" maxlength="160" placeholder="Kosongkan bila kategori sudah cukup">
            <x-field-error name="label" />
        </div>

        <div class="sm:col-span-2" x-show="type === 'keluar'" @if ($selectedType !== 'keluar') x-cloak @endif>
            <label for="user_id" class="label">Dibayarkan ke anggota tim (opsional)</label>
            <select id="user_id" name="user_id" class="select" :disabled="type !== 'keluar'">
                <option value="">Bukan bayaran anggota</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected((string) $selectedUser === (string) $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
            <x-field-error name="user_id" />
        </div>

        <div>
            <label for="entry_date" class="label">Tanggal</label>
            <input id="entry_date" name="entry_date" type="date" class="input tabular-nums" value="{{ $selectedDate }}" required>
            <x-field-error name="entry_date" />
        </div>

        <div x-show="type !== 'alokasi'" @if ($selectedType === 'alokasi') x-cloak @endif>
            <label for="account_id" class="label" x-text="type === 'masuk' ? 'Masuk ke rekening' : 'Dibayar dari rekening'">Rekening</label>
            <select id="account_id" name="account_id" class="select" :disabled="type === 'alokasi'">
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
    </div>

    <details class="group" @if ($hasExtras) open @endif>
        <summary class="flex w-fit cursor-pointer list-none items-center gap-1.5 text-[13.5px] font-semibold text-brand-600 [&::-webkit-details-marker]:hidden"><x-icon name="chevron-right" class="h-4 w-4 transition group-open:rotate-90" />{{ $entry->proof_path ? 'Bukti dan catatan' : 'Tambah bukti atau catatan' }}</summary>
        <div class="mt-3 grid gap-4 sm:grid-cols-2">
            <div x-show="type !== 'alokasi'">
                <label for="proof" class="label">Bukti transaksi</label>
                <input id="proof" name="proof" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="input file-input" :disabled="type === 'alokasi'">
                <p class="help-text">{{ $entry->proof_path ? 'Sudah ada: '.$entry->proof_name.'. Pilih berkas baru untuk mengganti.' : 'PDF atau foto struk, maksimal 5 MB.' }}</p>
                <x-field-error name="proof" />
            </div>
            <div>
                <label for="notes" class="label">Catatan</label>
                <textarea id="notes" name="notes" rows="2" class="textarea min-h-[64px]" maxlength="5000">{{ old('notes', $entry->notes) }}</textarea>
                <x-field-error name="notes" />
            </div>
        </div>
    </details>

    <div class="flex items-center justify-end gap-2 border-t border-line-soft pt-4">
        <a href="{{ $cancelUrl ?? url()->previous() }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />{{ $submitLabel ?? 'Simpan transaksi' }}</button>
    </div>
</form>
