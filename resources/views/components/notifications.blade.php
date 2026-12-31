@php $attention = app(\App\Services\AttentionService::class)->for(auth()->user()); @endphp

<div x-show="notificationsOpen" x-cloak class="fixed inset-0 z-[60]" @click="notificationsOpen = false" aria-hidden="true"></div>
<div x-show="notificationsOpen" x-cloak x-transition role="dialog" aria-label="Notifikasi" class="notif-panel scrollbar-thin">
    <p class="px-3 pb-1.5 pt-1 text-[15px] font-bold text-ink">Perlu ditindaklanjuti</p>
    <x-attention-list :attention="$attention" />
</div>
