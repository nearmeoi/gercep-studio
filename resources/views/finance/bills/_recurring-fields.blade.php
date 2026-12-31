@php
    $bagErrors = $errors->getBag($bag);
    $value = fn (string $field, $default) => $bagErrors->isNotEmpty() ? old($field) : $default;
@endphp

<div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
    <div>
        <label for="{{ $bag }}-title" class="label">Nama biaya</label>
        <input id="{{ $bag }}-title" name="title" type="text" maxlength="160" class="input" value="{{ $value('title', $expense->title) }}" placeholder="Contoh: Internet kantor" required>
    </div>
    <div>
        <label for="{{ $bag }}-vendor" class="label">Vendor</label>
        <input id="{{ $bag }}-vendor" name="vendor_name" type="text" maxlength="120" class="input" value="{{ $value('vendor_name', $expense->vendor_name) }}" required>
    </div>
    <div>
        <label for="{{ $bag }}-nominal" class="label">Nominal (Rp)</label>
        <input id="{{ $bag }}-nominal" name="nominal" type="number" min="1" step="1" class="input tabular-nums" value="{{ $value('nominal', $expense->nominal) }}" required>
    </div>
    <div>
        <label for="{{ $bag }}-frequency" class="label">Seberapa sering</label>
        <select id="{{ $bag }}-frequency" name="frequency" class="select">
            @foreach (\App\Models\RecurringExpense::FREQUENCIES as $key => $label)
                <option value="{{ $key }}" @selected($value('frequency', $expense->frequency) === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="{{ $bag }}-date" class="label">Jatuh tempo berikutnya</label>
        <input id="{{ $bag }}-date" name="next_due_date" type="date" class="input tabular-nums" value="{{ $value('next_due_date', $expense->next_due_date?->format('Y-m-d')) }}" required>
    </div>
    <div>
        <label for="{{ $bag }}-category" class="label">Kategori</label>
        <select id="{{ $bag }}-category" name="finance_category_id" class="select">
            <option value="">Tanpa kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((int) $value('finance_category_id', $expense->finance_category_id) === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
</div>
@foreach ($bagErrors->all() as $message)
    <p class="error-text"><x-icon name="alert-circle" class="mt-px h-3.5 w-3.5 shrink-0" /><span>{{ $message }}</span></p>
@endforeach
