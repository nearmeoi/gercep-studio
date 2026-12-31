@props([
    'entries',
    'viewer',
    'showProject' => true,
    'canManage' => false,
    'project' => null,
    'compact' => false,
])

@php
    // Versi ringkas (juga dipakai di ponsel) menaruh proyek di bawah judul transaksi.
    $columnClass = $compact ? 'hidden' : 'hidden md:table-cell';
    $inlineClass = $compact ? '' : 'md:hidden';
@endphp

@if ($entries->isEmpty())
    <x-empty-state
        icon="wallet"
        title="Belum ada transaksi"
        description="Transaksi keuangan yang dicatat akan tampil di sini lengkap dengan kategori dan nominalnya."
    />
@else
    <div class="overflow-x-auto">
        <table class="w-full {{ $compact ? '' : ($showProject ? 'md:min-w-[760px]' : 'md:min-w-[600px]') }} text-left">
            <thead>
                <tr class="table-head">
                    <th class="hidden px-4 py-2.5 md:table-cell">Tanggal</th>
                    <th class="px-4 py-2.5">Transaksi</th>
                    @if ($showProject)
                        <th class="{{ $columnClass }} px-4 py-2.5">Proyek</th>
                    @endif
                    <th class="{{ $columnClass }} px-4 py-2.5">Jenis</th>
                    <th class="px-4 py-2.5 text-right">Nominal</th>
                    @if ($canManage)
                        <th class="sticky-action px-2 py-2.5 text-right md:px-4">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($entries as $entry)
                    @php
                        $source = $canManage ? $entry->source() : null;
                        $visible = $entry->nominalVisibleTo($viewer);
                        $nominalClass = $entry->isIncome()
                            ? 'text-[var(--success-text)]'
                            : ($entry->isAllocation() ? 'text-[var(--warning-text)]' : 'text-[var(--danger-text)]');
                    @endphp
                    <tr class="table-row align-top">
                        <td class="hidden whitespace-nowrap px-4 py-3 text-xs font-medium text-muted md:table-cell">
                            {{ $entry->entry_date?->translatedFormat('d M Y') }}
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-[12.5px] font-semibold leading-5 text-ink">{{ $entry->label }}</p>
                            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted">
                                <span class="md:hidden">{{ $entry->entry_date?->translatedFormat('d M Y') }}</span>
                                <span><span class="text-faint md:hidden">· </span>{{ $entry->category_name }}</span>
                                @if ($entry->account)
                                    <span>· {{ $entry->account->name }}</span>
                                @endif
                                @if ($entry->isSalary())
                                    <span class="text-faint">·</span>
                                    <span class="inline-flex items-center gap-1">
                                        <x-icon name="user" class="h-3 w-3 text-faint" />
                                        {{ $entry->user?->name ?? 'Anggota' }}
                                    </span>
                                @endif
                                @if ($entry->percentage !== null)
                                    <span class="text-faint">·</span>
                                    <span>{{ rtrim(rtrim(number_format((float) $entry->percentage, 2, ',', '.'), '0'), ',') }}% kontrak</span>
                                @endif
                            </p>
                            @if ($showProject && $entry->project)
                                <p class="mt-0.5 text-xs text-muted {{ $inlineClass }}">{{ $entry->project->name }}</p>
                            @endif
                            @if ($entry->notes)
                                <p class="mt-1 max-w-md text-xs leading-4 text-faint">{{ $entry->notes }}</p>
                            @endif
                        </td>
                        @if ($showProject)
                            <td class="{{ $columnClass }} px-4 py-3 text-xs text-muted">
                                @if ($entry->project)
                                    <a href="{{ route('projects.finance', $entry->project) }}" class="font-medium text-subtle hover:text-brand-600">
                                        {{ $entry->project->name }}
                                    </a>
                                @else
                                    <span class="badge">Non-proyek</span>
                                @endif
                            </td>
                        @endif
                        <td class="{{ $columnClass }} px-4 py-3">
                            <x-finance.type-badge :type="$entry->type" />
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right text-[12.5px] font-semibold tabular-nums {{ $visible ? $nominalClass : 'text-faint' }}">
                            @if ($visible)
                                {{ $entry->isIncome() ? '+' : ($entry->isAllocation() ? '' : '−') }} {{ \App\Support\Rupiah::format($entry->nominal) }}
                            @else
                                <span class="inline-flex items-center gap-1 text-xs font-medium">
                                    <x-icon name="lock" class="h-3 w-3" />
                                    Disembunyikan
                                </span>
                            @endif
                        </td>
                        @if ($canManage)
                            <td class="sticky-action px-2 py-3 md:px-4">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($entry->proof_path)
                                        <a href="{{ route('finance.transactions.proof', $entry) }}" class="icon-btn hidden sm:inline-flex" title="Unduh bukti" aria-label="Unduh bukti {{ $entry->label }}">
                                            <x-icon name="download" class="h-4 w-4" />
                                        </a>
                                    @endif
                                    @if ($source)
                                        <a href="{{ $source['url'] }}" class="icon-btn" title="Buka {{ strtolower($source['label']) }}" aria-label="Buka {{ strtolower($source['label']) }} {{ $entry->label }}">
                                            <x-icon name="arrow-up-right" class="h-4 w-4" />
                                        </a>
                                    @else
                                    <a href="{{ route('finance.transactions.edit', $entry) }}" class="icon-btn" title="Ubah transaksi" aria-label="Ubah {{ $entry->label }}">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </a>
                                    <x-confirm-form
                                        :action="$project ? route('projects.finance.entries.destroy', [$project, $entry]) : route('finance.transactions.destroy', $entry)"
                                        title="Hapus transaksi ini?"
                                        :description="'Transaksi '.$entry->label.' akan dihapus dari catatan keuangan.'"
                                        label="Hapus"
                                        icon="trash"
                                        icon-only
                                        class="icon-btn text-[var(--danger-text)]"
                                    />
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
