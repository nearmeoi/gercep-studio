@php
    $searchItems = collect([
        ['label' => 'Dashboard', 'meta' => 'Ringkasan aktivitas', 'type' => 'Halaman', 'url' => route('dashboard'), 'icon' => 'dashboard'],
        ['label' => 'Klien', 'meta' => 'Client Tracker', 'type' => 'Halaman', 'url' => route('clients.index'), 'icon' => 'users'],
        ['label' => 'Proyek', 'meta' => 'Project Management', 'type' => 'Halaman', 'url' => route('projects.index'), 'icon' => 'folder'],
    ]);

    if (auth()->user()->isDirector()) {
        $searchItems = $searchItems->merge([
            ['label' => 'Pengguna', 'meta' => 'Manajemen akses tim', 'type' => 'Halaman', 'url' => route('users.index'), 'icon' => 'user'],
            ['label' => 'Daftar Pengguna', 'meta' => 'Manajemen akses tim', 'type' => 'Halaman', 'url' => route('users.index', ['daftar' => 1]), 'icon' => 'list'],
            ['label' => 'Tambah Pengguna', 'meta' => 'Manajemen akses tim', 'type' => 'Halaman', 'url' => route('users.create'), 'icon' => 'user-plus'],
        ]);
    }
@endphp

<div
    x-show="globalSearch"
    x-cloak
    x-init="$watch('globalSearch', value => { if (value) setTimeout(() => $refs.globalSearchInput?.focus(), 60) })"
    class="fixed inset-0 z-[85] flex items-start justify-center px-4 pt-[10vh]"
    role="dialog"
    aria-modal="true"
    aria-labelledby="global-search-title"
>
    <div class="absolute inset-0 bg-[#0B1220]/55 backdrop-blur-[2px]" @click="globalSearch = false"></div>

    <div x-transition class="relative w-full max-w-xl overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_24px_70px_rgba(15,23,42,0.28)]">
        <h2 id="global-search-title" class="sr-only">Pencarian global</h2>

        <div class="flex items-center gap-3 border-b border-[#E2E8F0] px-4 py-3">
            <x-icon name="search" class="h-5 w-5 shrink-0 text-[#475569]" />
            <input
                x-model="searchQuery"
                x-ref="globalSearchInput"
                type="search"
                class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[15px] font-medium text-[#1E293B] placeholder:text-[#64748B] focus:ring-0"
                placeholder="Cari halaman..."
                aria-label="Kata kunci pencarian"
                autocomplete="off"
            >
            <button type="button" class="rounded-md border border-[#E2E8F0] px-2 py-1 text-[11px] font-bold text-[#475569]" @click="globalSearch = false" aria-label="Tutup pencarian">Esc</button>
        </div>

        <div class="max-h-[52vh] overflow-y-auto p-2 scrollbar-thin">
            @forelse ($searchItems as $item)
                <a
                    href="{{ $item['url'] }}"
                    data-search="{{ \Illuminate\Support\Str::lower($item['label'].' '.$item['meta'].' '.$item['type']) }}"
                    x-show="searchQuery.trim() === '' || $el.dataset.search.includes(searchQuery.trim().toLowerCase())"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition hover:bg-[#F1F5F9]"
                >
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#EFF6FF] text-[#1D4ED8]">
                        <x-icon :name="$item['icon']" class="h-4 w-4" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[13.5px] font-semibold text-[#1E293B]">{{ $item['label'] }}</span>
                        <span class="mt-0.5 block truncate text-[12.5px] font-medium text-[#475569]">{{ $item['meta'] }}</span>
                    </span>
                    <span class="shrink-0 rounded-full bg-[#F1F5F9] px-2 py-0.5 text-[10.5px] font-bold uppercase tracking-[0.04em] text-[#475569]">{{ $item['type'] }}</span>
                </a>
            @empty
                <p class="px-3 py-5 text-[13.5px] font-medium leading-6 text-[#475569]">Belum ada halaman yang bisa dicari.</p>
            @endforelse
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-[#E2E8F0] bg-[#F8FAFC] px-4 py-2.5">
            <p class="text-[11.5px] font-medium text-[#475569]">Cari menu dan halaman aplikasi.</p>
            <p class="text-[11.5px] font-medium text-[#475569]">Tekan Esc untuk menutup</p>
        </div>
    </div>
</div>
