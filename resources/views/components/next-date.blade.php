@props(['name', 'value' => null, 'label' => 'Ingatkan lagi', 'days' => [1 => 'Besok', 3 => '3 hari', 7 => '1 minggu', 30 => '1 bulan']])

{{-- Pilihan cepat mengisi kolom tanggalnya; tanggal lain tetap bisa dipilih sendiri. --}}
@php
    $dates = collect($days)->mapWithKeys(fn (string $text, int $ahead): array => [today()->addDays($ahead)->format('Y-m-d') => $text]);
@endphp
<div x-data="{ date: @js((string) old($name, $value)) }">
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    <div class="flex flex-wrap items-center gap-2">
        @foreach ($dates as $date => $text)
            <button type="button" class="choice" :class="date === '{{ $date }}' && 'is-on'" :aria-pressed="date === '{{ $date }}'" @click="date = '{{ $date }}'">{{ $text }}</button>
        @endforeach
        <button type="button" class="choice" :class="date === '' && 'is-on'" :aria-pressed="date === ''" @click="date = ''">Tidak perlu</button>
        <input id="{{ $name }}" name="{{ $name }}" type="date" x-model="date" value="{{ old($name, $value) }}" class="input w-[150px] py-1.5 text-[13px] tabular-nums">
    </div>
    <x-field-error :name="$name" />
</div>
