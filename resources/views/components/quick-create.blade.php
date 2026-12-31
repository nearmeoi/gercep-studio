<div class="relative shrink-0" data-tour="quick-create">
    <button type="button" class="icon-btn h-9 w-9" @click="quickCreate = !quickCreate" :aria-expanded="quickCreate" aria-haspopup="menu" aria-label="Buat baru" title="Buat baru">
        <x-icon name="plus" class="h-[19px] w-[19px] transition duration-200" x-bind:class="quickCreate ? 'rotate-45' : ''" />
    </button>
    <div x-show="quickCreate" x-cloak x-transition @click.outside="quickCreate = false" class="menu right-0 mt-1.5 w-56">
        @foreach (app(\App\Support\ModuleRegistry::class)->actions(auth()->user()) as $action)
            <a href="{{ $action['url'] }}" class="menu-item">
                <x-icon :name="$action['icon']" class="h-4 w-4 shrink-0 text-faint" />
                {{ $action['label'] }}
            </a>
        @endforeach
    </div>
</div>
