@php $total = app(\App\Services\AttentionService::class)->for(auth()->user())['total']; @endphp

<button
    type="button"
    {{ $attributes->merge(['class' => 'icon-btn relative h-10 w-10 shrink-0']) }}
    @click="notificationsOpen = !notificationsOpen"
    :aria-expanded="notificationsOpen"
    aria-haspopup="dialog"
    aria-label="Notifikasi{{ $total > 0 ? ', '.$total.' perlu ditindaklanjuti' : '' }}"
>
    <x-icon name="bell" class="h-[19px] w-[19px]" />
    @if ($total > 0)
        <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-danger" aria-hidden="true"></span>
    @endif
</button>
