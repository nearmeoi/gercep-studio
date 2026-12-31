@props(['name'])

{{-- Ilustrasi portal: putih transparan di atas warna modul. Kelas art-* bergerak saat kartunya disorot. --}}
<svg {{ $attributes->merge(['class' => 'portal-art']) }} viewBox="0 0 240 180" fill="none" aria-hidden="true">
    @switch($name)
        @case('home')
            <circle class="art-rise" cx="172" cy="62" r="34" fill="#fff" fill-opacity=".3" />
            <rect x="52" y="42" width="112" height="128" rx="16" fill="#fff" />
            <g class="art-draw">
                <circle cx="78" cy="74" r="10" fill="rgb(var(--tile))" /><path d="m73.5 74 3.5 3.5 6-7" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
            </g>
            <circle cx="78" cy="106" r="8.5" stroke="rgb(var(--tile))" stroke-opacity=".45" stroke-width="3" /><circle cx="78" cy="138" r="8.5" stroke="rgb(var(--tile))" stroke-opacity=".45" stroke-width="3" />
            <path d="M98 74h46M98 106h34M98 138h42" stroke="rgb(var(--tile))" stroke-opacity=".32" stroke-width="7" stroke-linecap="round" />
            @break
        @case('executive')
            <rect x="34" y="34" width="176" height="126" rx="16" fill="#fff" />
            <g fill="rgb(var(--tile))" fill-opacity=".28"><rect class="art-grow" x="56" y="106" width="20" height="36" rx="4" /><rect class="art-grow" x="86" y="88" width="20" height="54" rx="4" /><rect class="art-grow" x="116" y="98" width="20" height="44" rx="4" /><rect class="art-grow" x="146" y="72" width="20" height="70" rx="4" /></g>
            <path d="m66 92 30-20 30 10 32-28 28-6" stroke="rgb(var(--tile))" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" />
            <circle class="art-pop" cx="186" cy="48" r="12" fill="rgb(var(--tile))" stroke="#fff" stroke-width="5" />
            @break
        @case('sales')
            <g class="art-left"><path d="M44 40h92a16 16 0 0 1 16 16v38a16 16 0 0 1-16 16H84l-24 20v-20H44a16 16 0 0 1-16-16V56a16 16 0 0 1 16-16Z" fill="#fff" fill-opacity=".34" /><path d="M52 66h66M52 86h42" stroke="#fff" stroke-width="7" stroke-linecap="round" /></g>
            <g class="art-right"><path d="M108 82h84a16 16 0 0 1 16 16v34a16 16 0 0 1-16 16h-8v20l-24-20h-52a16 16 0 0 1-16-16V98a16 16 0 0 1 16-16Z" fill="#fff" /><path d="m132 115 12 12 24-25" stroke="rgb(var(--tile))" stroke-width="8" stroke-linecap="round" stroke-linejoin="round" /></g>
            @break
        @case('projects')
            <g fill="#fff" fill-opacity=".24"><rect x="30" y="36" width="54" height="128" rx="12" /><rect x="94" y="36" width="54" height="128" rx="12" /><rect x="158" y="36" width="54" height="128" rx="12" /></g>
            <g fill="#fff" fill-opacity=".72"><rect x="38" y="46" width="38" height="28" rx="6" /><rect x="38" y="82" width="38" height="36" rx="6" /><rect x="166" y="46" width="38" height="36" rx="6" /></g>
            <g class="art-lift"><rect x="98" y="58" width="54" height="50" rx="9" fill="#fff" /><path d="M108 74h30M108 90h18" stroke="rgb(var(--tile))" stroke-width="6" stroke-linecap="round" /><circle cx="141" cy="91" r="6" fill="rgb(var(--tile))" /></g>
            @break
        @case('finance')
            <rect x="40" y="58" width="146" height="102" rx="18" fill="#fff" />
            <path d="M40 76a18 18 0 0 1 18-18h110a18 18 0 0 1 18 18v6H40v-6Z" fill="rgb(var(--tile))" fill-opacity=".2" />
            <path d="M150 98h44a8 8 0 0 1 8 8v22a8 8 0 0 1-8 8h-44a19 19 0 0 1 0-38Z" fill="rgb(var(--tile))" stroke="#fff" stroke-width="5" /><circle cx="153" cy="117" r="6" fill="#fff" />
            <g class="art-coin"><circle cx="104" cy="38" r="22" fill="#fff" fill-opacity=".5" /><circle cx="104" cy="38" r="13" stroke="#fff" stroke-width="4" /></g>
            @break
        @default
            <path d="M136 164V74a10 10 0 0 1 10-10h42a10 10 0 0 1 10 10v90" fill="#fff" fill-opacity=".34" />
            <path d="M46 164V40a14 14 0 0 1 14-14h72a14 14 0 0 1 14 14v124H46Z" fill="#fff" />
            <g fill="rgb(var(--tile))" class="art-windows"><rect x="64" y="48" width="18" height="18" rx="4" /><rect x="96" y="48" width="18" height="18" rx="4" /><rect x="64" y="80" width="18" height="18" rx="4" /><rect x="96" y="80" width="18" height="18" rx="4" /></g>
            <path d="M80 164v-32a8 8 0 0 1 8-8h16a8 8 0 0 1 8 8v32" fill="rgb(var(--tile))" fill-opacity=".45" />
            <path d="M28 164h184" stroke="#fff" stroke-width="7" stroke-linecap="round" />
    @endswitch
</svg>
