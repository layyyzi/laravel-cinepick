<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('coffee')
            <path d="M4 8h12v8a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4V8ZM16 9h2a3 3 0 0 1 0 6h-2M7 3v2M11 3v2M3 20h15"/>
            @break
        @case('mountain')
            <path d="m2 20 8-15 5 9 3-5 4 11H2ZM7 11l3 3 3-3"/>
            @break
        @case('message')
            <path d="M20 15a3 3 0 0 1-3 3H9l-5 3v-5a3 3 0 0 1-1-2V6a3 3 0 0 1 3-3h11a3 3 0 0 1 3 3v9Z"/>
            <path d="M7 8h9M7 12h6"/>
            @break
        @case('bulb')
            <path d="M9 18h6M9 21h6M8 14a7 7 0 1 1 8 0c-1 .8-1 1.8-1 4H9c0-2.2 0-3.2-1-4Z"/>
            @break
        @case('search')
            <circle cx="10.5" cy="10.5" r="6.5"/>
            <path d="m16 16 5 5"/>
            @break
        @case('arrow-right')
            <path d="M4 12h16m-6-6 6 6-6 6"/>
            @break
        @case('external')
            <path d="M7 17 17 7M7 7h10v10"/>
            @break
        @case('play')
            <path d="m9 5 10 7-10 7V5Z"/>
            @break
        @case('film')
            <rect x="3" y="3" width="18" height="18" rx="2"/>
            <path d="M7 3v18M17 3v18M3 8h4M3 16h4M17 8h4M17 16h4M7 12h10"/>
            @break
    @endswitch
</svg>
