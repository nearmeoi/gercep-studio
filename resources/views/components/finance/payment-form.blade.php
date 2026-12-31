@props(['action', 'nominal', 'accounts', 'label' => 'Catat pembayaran', 'fixed' => false, 'accountId' => null])

{{-- Formulir pembayaran bersama: hasilnya selalu satu transaksi pada rekening terpilih. --}}
@if ($accounts->isEmpty())
    <p class="text-[13.5px] leading-5 text-muted">
        Belum ada rekening aktif.
        <a href="{{ route('finance.accounts.index') }}" class="font-semibold text-brand-600 hover:text-brand-700">Tambah rekening</a>
        dulu agar pembayaran tercatat di tempat yang benar.
    </p>
@else
    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="flex flex-col gap-3.5">
        @csrf
        @if ($fixed)
            <input type="hidden" name="nominal" value="{{ $nominal }}">
        @else
            <div>
                <label for="pay-nominal" class="label">Nominal (Rp)</label>
                <input id="pay-nominal" name="nominal" type="number" min="1" max="{{ $nominal }}" step="1" value="{{ old('nominal', $nominal) }}" class="input tabular-nums" required>
                <x-field-error name="nominal" />
            </div>
        @endif
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="pay-date" class="label">Tanggal</label>
                <input id="pay-date" name="entry_date" type="date" max="{{ today()->format('Y-m-d') }}" value="{{ old('entry_date', today()->format('Y-m-d')) }}" class="input tabular-nums" required>
                <x-field-error name="entry_date" />
            </div>
            <div>
                <label for="pay-account" class="label">Rekening</label>
                <select id="pay-account" name="account_id" class="select" required>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((int) old('account_id', $accountId) === $account->id)>{{ $account->name }}</option>
                    @endforeach
                </select>
                <x-field-error name="account_id" />
            </div>
        </div>
        <div>
            <label for="pay-proof" class="label">Bukti (opsional)</label>
            <input id="pay-proof" name="proof" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="input file-input">
            <x-field-error name="proof" />
        </div>
        <button type="submit" class="btn-primary w-full">
            <x-icon name="check" class="h-4 w-4" />
            {{ $label }}
        </button>
    </form>
@endif
