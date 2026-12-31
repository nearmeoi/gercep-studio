@props(['value' => null, 'label' => 'Seberapa tertarik?'])

{{-- Satu ketukan. Boleh dikosongkan bila belum ketahuan. --}}
<fieldset>
    <legend class="label">{{ $label }}</legend>
    <div class="flex flex-wrap gap-2">
        @foreach (\App\Models\Client::INTERESTS as $key => $text)
            <label class="choice" data-interest="{{ $key }}">
                <input type="radio" name="interest" value="{{ $key }}" class="sr-only" @checked(old('interest', $value) === $key)>
                {{ $text }}
            </label>
        @endforeach
    </div>
    <x-field-error name="interest" />
</fieldset>
