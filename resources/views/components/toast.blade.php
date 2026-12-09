@php
    $messages = collect([
        'success' => session('success'),
        'error' => session('error'),
        'info' => session('info'),
    ])->filter();
@endphp

<div class="app-toast pointer-events-none fixed inset-x-0 top-4 z-[100] flex flex-col items-center gap-2 px-4 sm:inset-x-auto sm:right-5 sm:items-end">
    @foreach ($messages as $type => $message)
        <div
            x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 5500)"
            x-show="show"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-xl border border-line bg-white p-3.5 shadow-pop"
            role="status"
            aria-live="polite"
        >
            <span class="mt-0.5 shrink-0 {{ $type === 'success' ? 'text-[#216E4E]' : ($type === 'error' ? 'text-[#AE2E24]' : 'text-brand-600') }}">
                <x-icon :name="$type === 'success' ? 'check-circle' : ($type === 'error' ? 'alert-circle' : 'sparkles')" class="h-4 w-4" />
            </span>
            <p class="flex-1 pt-1 text-[12.5px] font-medium leading-5 text-subtle">{{ $message }}</p>
            <button type="button" class="mt-0.5 rounded p-1 text-faint hover:bg-[#F1F2F4] hover:text-ink" @click="show = false" aria-label="Tutup notifikasi">
                <x-icon name="x" class="h-3.5 w-3.5" />
            </button>
        </div>
    @endforeach
</div>
