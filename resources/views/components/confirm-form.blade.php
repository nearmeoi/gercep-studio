@props([
    'action',
    'method' => 'DELETE',
    'title' => 'Hapus data ini?',
    'description' => 'Tindakan ini tidak dapat dibatalkan.',
    'confirmLabel' => 'Hapus',
    'label' => 'Hapus',
    'class' => 'btn-danger-soft',
    'icon' => 'trash',
    'iconOnly' => false,
    'danger' => true,
    'fields' => [],
])

<div {{ $attributes->merge(['class' => 'inline-flex']) }} x-data="{ open: false }">
    <button type="button" class="{{ $class }}" @click="open = true" @if ($iconOnly) title="{{ $label }}" aria-label="{{ $label }}" @endif>
        <x-icon :name="$icon" class="{{ $iconOnly ? 'h-4 w-4' : 'h-3.5 w-3.5' }}" />
        @unless ($iconOnly)
            {{ $label }}
        @endunless
    </button>

    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            x-transition.opacity.duration.150ms
            @keydown.escape.window="open = false"
            class="fixed inset-0 z-[80] flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirm-title"
        >
            <div class="absolute inset-0 bg-navy-950/40 backdrop-blur-[2px]" @click="open = false"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-pop" x-transition>
                <div class="{{ $danger ? 'text-[#AE2E24]' : 'text-brand-600' }}">
                    <x-icon :name="$danger ? 'alert-triangle' : $icon" class="h-6 w-6" />
                </div>
                <h3 id="confirm-title" class="mt-4 text-base font-semibold text-ink">{{ $title }}</h3>
                <p class="mt-1.5 text-[13.5px] leading-6 text-muted">{{ $description }}</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="open = false">Batal</button>
                    <form method="POST" action="{{ $action }}">
                        @csrf
                        @method($method)
                        @foreach ($fields as $name => $value)
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endforeach
                        <button type="submit" class="{{ $danger ? 'btn-danger' : 'btn-primary' }}">{{ $confirmLabel }}</button>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
