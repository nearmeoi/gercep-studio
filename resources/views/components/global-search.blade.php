<div
    x-show="globalSearch"
    x-cloak
    @keydown.tab="trapFocus($event, 'globalSearchPanel')"
    class="fixed inset-0 z-[85] flex items-start justify-center px-4 pt-[10vh]"
    role="dialog"
    aria-modal="true"
    aria-labelledby="global-search-title"
>
    <div class="absolute inset-0 bg-[#0B1220]/55 backdrop-blur-[2px]" @click="closeGlobalSearch()"></div>

    <div x-ref="globalSearchPanel" x-transition class="relative w-full max-w-xl overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_24px_70px_rgba(15,23,42,0.28)]">
        <h2 id="global-search-title" class="sr-only">Pencarian global</h2>

        <div class="flex items-center gap-3 border-b border-[#E2E8F0] px-4 py-3 transition focus-within:border-[#60A5FA]">
            <x-icon name="search" class="h-5 w-5 shrink-0 text-[#475569]" />
            <input
                x-model="searchQuery"
                x-ref="globalSearchInput"
                type="search"
                maxlength="80"
                class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[15px] font-medium text-[#1E293B] placeholder:text-[#64748B] focus:outline-none focus:ring-0"
                placeholder="Cari menu, proyek, klien, orang..."
                aria-label="Kata kunci pencarian"
                aria-controls="global-search-results"
                autocomplete="off"
                @keydown.enter.prevent="openFirstSearchResult()"
            >
            <button type="button" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-[#E2E8F0] text-[11px] font-bold text-[#475569] lg:h-auto lg:w-auto lg:px-2 lg:py-1" @click="closeGlobalSearch()" aria-label="Tutup pencarian">
                <span class="hidden lg:inline">Esc</span>
                <x-icon name="x" class="h-4 w-4 lg:hidden" />
            </button>
        </div>

        <p class="sr-only" role="status" aria-live="polite" x-text="searchAnnouncement()"></p>

        <div id="global-search-results" x-ref="searchResults" class="max-h-[52vh] overflow-y-auto p-2 scrollbar-thin">
            <template x-for="group in searchGroups" :key="group.key">
                <section class="mb-1 last:mb-0">
                    <div class="flex items-center justify-between px-3 pb-1 pt-2">
                        <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-[#64748B]" x-text="group.label"></p>
                        <span class="text-[10px] font-semibold tabular-nums text-[#94A3B8]" x-text="group.items.length"></span>
                    </div>

                    <template x-for="item in group.items" :key="item.key">
                        <a
                            :href="item.url"
                            data-search-result
                            @click="closeGlobalSearch(false)"
                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition hover:bg-[#F1F5F9] focus:bg-[#F1F5F9] focus:outline-none"
                        >
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#F1F5F9] text-[#475569]" x-html="searchIcons[item.icon] || searchIcons.search"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[13.5px] font-semibold text-[#1E293B]" x-text="item.label"></span>
                                <span class="mt-0.5 block truncate text-[12.5px] font-medium text-[#475569]" x-text="item.meta"></span>
                            </span>
                            <span class="shrink-0 rounded-full bg-[#F1F5F9] px-2 py-0.5 text-[10.5px] font-bold uppercase tracking-[0.04em] text-[#475569]" x-text="item.badge"></span>
                        </a>
                    </template>
                </section>
            </template>

            <div x-show="searchLoading" x-cloak class="flex items-center gap-3 px-3 py-5 text-[13px] font-medium text-[#475569]">
                <span class="h-4 w-4 animate-spin rounded-full border-2 border-[#CBD5E1] border-t-[#475569]" aria-hidden="true"></span>
                Mencari...
            </div>

            <div x-show="!searchLoading && searchError" x-cloak class="px-3 py-5 text-[13.5px] font-medium leading-6 text-[#B42318]">
                Pencarian sedang bermasalah. Coba ketik ulang.
            </div>

            <div x-show="!searchLoading && !searchError && searchQuery.trim() !== '' && searchGroups.length === 0" x-cloak class="px-3 py-5 text-[13.5px] font-medium leading-6 text-[#475569]">
                Tidak ada hasil untuk &ldquo;<span class="font-semibold text-[#1E293B]" x-text="searchQuery.trim()"></span>&rdquo;.
            </div>
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-[#E2E8F0] bg-[#F8FAFC] px-4 py-2.5">
            <p class="hidden text-[11.5px] font-medium text-[#475569] sm:block">Menu, proyek, klien, tugas, dan orang.</p>
            <p class="ml-auto text-[11.5px] font-medium text-[#475569]">
                <span class="hidden lg:inline">Enter untuk buka · Esc untuk menutup</span>
                <span class="lg:hidden">Ketuk hasil untuk membuka</span>
            </p>
        </div>
    </div>
</div>
