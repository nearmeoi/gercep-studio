@props(['name'])

@error($name)
    <p {{ $attributes->merge(['class' => 'error-text']) }}>
        <x-icon name="alert-circle" class="mt-px h-3.5 w-3.5 shrink-0" />
        <span>{{ $message }}</span>
    </p>
@enderror
