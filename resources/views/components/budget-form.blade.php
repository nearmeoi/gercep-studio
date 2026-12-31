@props(['quote', 'people'])

@php
    $rows = fn (string $key, $saved, string $field) => collect(old($key, $saved->all()))
        ->map(fn ($row) => [$field => (string) ($row[$field] ?? ''), 'role' => (string) ($row['role'] ?? ''), 'amount' => (string) ($row['amount'] ?? '')])
        ->values()
        ->whenEmpty(fn ($rows) => $rows->push([$field => '', 'role' => '', 'amount' => '']))
        ->all();
    $rate = $quote->client->isReferral() ? (float) $quote->client->commission_rate : 0;
@endphp

{{-- Hitungan di sini pratinjau; server menghitung ulang saat disimpan. --}}
<form method="POST" action="{{ route('quotes.budget', $quote) }}" class="mt-4 space-y-5" x-data="{
    price: {{ $quote->total }},
    commission: {{ (int) round($quote->total * $rate / 100) }},
    team: @js($rows('team', $quote->budgetTeam(), 'user_id')),
    costs: @js($rows('costs', $quote->budgetCosts(), 'description')),
    sum(rows) { return rows.reduce((total, row) => total + (parseInt(row.amount) || 0), 0); },
    get profit() { return this.price - this.commission - this.sum(this.team) - this.sum(this.costs); },
    rupiah(value) { return (value < 0 ? '-' : '') + 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(value)); },
}">
    @csrf
    @method('PUT')
    @foreach ([['team', 'user_id', 'Bayaran tim', 'Tambah anggota'], ['costs', 'description', 'Biaya lain', 'Tambah biaya']] as [$key, $field, $title, $add])
        <fieldset>
            <legend class="label">{{ $title }}</legend>
            <div class="space-y-3 sm:space-y-2">
                <template x-for="(row, index) in {{ $key }}" :key="index">
                    <div class="grid grid-cols-[minmax(0,1fr)_32px] items-center gap-2 {{ $key === 'team' ? 'max-sm:[&>:nth-child(-n+2)]:col-span-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_150px_32px]' : 'max-sm:[&>:first-child]:col-span-2 sm:grid-cols-[minmax(0,1fr)_150px_32px]' }}">
                        @if ($key === 'team')
                            <select class="select" :name="`team[${index}][user_id]`" x-model="row.user_id" aria-label="Anggota">
                                <option value="">Pilih anggota</option>
                                @foreach ($people as $person)<option value="{{ $person->id }}" :selected="row.user_id === '{{ $person->id }}'">{{ $person->name }}</option>@endforeach
                            </select>
                            <input type="text" class="input" :name="`team[${index}][role]`" x-model="row.role" list="peran-tim" maxlength="60" placeholder="Sebagai apa" aria-label="Peran">
                        @else
                            <input type="text" class="input" :name="`costs[${index}][description]`" x-model="row.description" maxlength="160" placeholder="Contoh: Hosting dan domain" aria-label="Nama biaya">
                        @endif
                        <input type="number" class="input text-right tabular-nums" :name="`{{ $key }}[${index}][amount]`" x-model="row.amount" min="0" step="1" placeholder="Rp" aria-label="Nominal">
                        <button type="button" class="icon-btn h-8 w-8" @click="{{ $key }}.length > 1 ? {{ $key }}.splice(index, 1) : {{ $key }} = [{ {{ $field }}: '', role: '', amount: '' }]" aria-label="Hapus baris"><x-icon name="x" class="h-3.5 w-3.5" /></button>
                    </div>
                </template>
            </div>
            <button type="button" class="mt-2 flex items-center gap-1.5 text-[13.5px] font-semibold text-brand-600" @click="{{ $key }}.push({ {{ $field }}: '', role: '', amount: '' })"><x-icon name="plus" class="h-4 w-4" />{{ $add }}</button>
            @foreach (collect($errors->get($key.'.*'))->flatten()->unique() as $message)<p class="error-text">{{ $message }}</p>@endforeach
        </fieldset>
    @endforeach
    <datalist id="peran-tim">
        @foreach (['Project Manager', 'Desainer UI/UX', 'Frontend Developer', 'Backend Developer', 'Fullstack Developer', 'Mobile Developer', 'Penulis konten', 'Penguji (QA)'] as $role)<option value="{{ $role }}"></option>@endforeach
    </datalist>
    <div class="flex flex-wrap items-end justify-between gap-4 border-t border-line pt-4">
        <div>
            <p class="text-[13px] text-muted">Laba setelah semua biaya{{ $rate > 0 ? ' dan komisi '.\App\Support\Rupiah::format((int) round($quote->total * $rate / 100)) : '' }}</p>
            <p class="mt-0.5 text-[24px] font-bold tracking-[-0.02em] tabular-nums" :class="profit < 0 ? 'text-[var(--danger-text)]' : 'text-[var(--success-text)]'" aria-live="polite"><span x-text="rupiah(profit)">{{ \App\Support\Rupiah::format($quote->plannedProfit()) }}</span> <span class="text-[14px] font-semibold" x-text="Math.round(profit / price * 100) + '%'"></span></p>
        </div>
        <button type="submit" class="{{ $quote->isBudgeted() ? 'btn-secondary' : 'btn-primary' }}"><x-icon name="lock" class="h-4 w-4" />{{ $quote->isBudgeted() ? 'Simpan perubahan' : 'Kunci RAB' }}</button>
    </div>
</form>
