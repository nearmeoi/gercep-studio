@props(['name', 'label', 'options', 'value' => ''])

<fieldset>
    <legend class="label">{{ $label }}</legend>
    <div class="flex flex-wrap gap-2">
        @foreach ($options as $key => $text)
            <label class="choice"><input type="radio" name="{{ $name }}" value="{{ $key }}" class="sr-only" @checked((string) $key === (string) $value)>{{ $text }}</label>
        @endforeach
    </div>
</fieldset>
