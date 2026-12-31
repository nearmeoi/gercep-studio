@php
    $bagErrors = $errors->getBag($bag);
    $value = fn (string $field) => $bagErrors->isNotEmpty() ? old($field) : $account->{$field};
    $prefix = $bag.'-';
@endphp

<div class="grid gap-3 {{ ($stacked ?? false) ? '' : 'sm:grid-cols-2 lg:grid-cols-3' }}">
    <div>
        <label for="{{ $prefix }}name" class="label">Nama</label>
        <input id="{{ $prefix }}name" name="name" type="text" maxlength="80" class="input" value="{{ $value('name') }}" placeholder="Contoh: BCA Operasional" required>
    </div>
    <div>
        <label for="{{ $prefix }}kind" class="label">Jenis</label>
        <select id="{{ $prefix }}kind" name="kind" class="select">
            @foreach (\App\Models\FinanceAccount::KINDS as $kind => $label)
                <option value="{{ $kind }}" @selected($value('kind') === $kind)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="{{ $prefix }}opening" class="label">Saldo awal (Rp)</label>
        <input id="{{ $prefix }}opening" name="opening_balance" type="number" step="1" class="input tabular-nums" value="{{ $value('opening_balance') ?? 0 }}" required>
        <p class="help-text">Saldo sebelum transaksi pertama yang dicatat di sini.</p>
    </div>
    <div>
        <label for="{{ $prefix }}bank" class="label">Nama bank (opsional)</label>
        <input id="{{ $prefix }}bank" name="bank_name" type="text" maxlength="80" class="input" value="{{ $value('bank_name') }}">
    </div>
    <div>
        <label for="{{ $prefix }}number" class="label">Nomor rekening (opsional)</label>
        <input id="{{ $prefix }}number" name="account_number" type="text" maxlength="40" class="input tabular-nums" value="{{ $value('account_number') }}">
    </div>
    <div>
        <label for="{{ $prefix }}holder" class="label">Atas nama (opsional)</label>
        <input id="{{ $prefix }}holder" name="account_holder" type="text" maxlength="120" class="input" value="{{ $value('account_holder') }}">
    </div>
</div>
@foreach ($bagErrors->all() as $message)
    <p class="error-text"><x-icon name="alert-circle" class="mt-px h-3.5 w-3.5 shrink-0" /><span>{{ $message }}</span></p>
@endforeach
