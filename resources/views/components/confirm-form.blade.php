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
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-danger-soft text-[#AE2E24]">
                    <x-icon name="alert-triangle" class="h-5 w-5" />
                </div>
                <h3 id="confirm-title" class="mt-4 text-base font-semibold text-ink">{{ $title }}</h3>
                <p class="mt-1.5 text-[13px] leading-6 text-muted">{{ $description }}</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="open = false">Batal</button>
                    <form method="POST" action="{{ $action }}">
                        @csrf
                        @method($method)
                        <button type="submit" class="btn-danger">{{ $confirmLabel }}</button>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
