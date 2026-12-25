@props(['name'])

@php
    $iconClass = 'h-5 w-5 shrink-0';
@endphp

<svg {{ $attributes->merge(['class' => $iconClass]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('dashboard')
            <rect x="3" y="3" width="7" height="7" rx="2"></rect>
            <rect x="14" y="3" width="7" height="7" rx="2"></rect>
            <rect x="3" y="14" width="7" height="7" rx="2"></rect>
            <rect x="14" y="14" width="7" height="7" rx="2"></rect>
            @break
        @case('orders')
            <path d="M6 3h12a2 2 0 0 1 2 2v16H4V5a2 2 0 0 1 2-2Z"></path>
            <path d="M8 7h8M8 11h8M8 15h5"></path>
            @break
        @case('catalog')
            <path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"></path>
            <path d="m4 7.5 8 4.5 8-4.5M12 12v9"></path>
            @break
        @case('reports')
            <path d="M4 20V10M10 20V4M16 20v-7M22 20H2"></path>
            @break
        @case('staff')
            <circle cx="9" cy="8" r="3"></circle>
            <path d="M3 20v-2a6 6 0 0 1 12 0v2M16 5.2a3 3 0 0 1 0 5.6M17 14a5 5 0 0 1 4 4.9V20"></path>
            @break
        @case('address')
            <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"></path>
            <circle cx="12" cy="10" r="2.5"></circle>
            @break
        @case('home')
            <path d="m3 11 9-8 9 8"></path>
            <path d="M5 10v11h14V10M9 21v-6h6v6"></path>
            @break
        @case('settings')
            <circle cx="12" cy="12" r="3"></circle>
            <path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-2.83 2.83-.06-.06a1.7 1.7 0 0 0-1.88-.34 1.7 1.7 0 0 0-1.03 1.55V21h-4v-.08A1.7 1.7 0 0 0 8.96 19.4a1.7 1.7 0 0 0-1.88.34l-.06.06-2.83-2.83.06-.06A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-1.55-1.03H3v-4h.08A1.7 1.7 0 0 0 4.6 8.96a1.7 1.7 0 0 0-.34-1.88l-.06-.06 2.83-2.83.06.06A1.7 1.7 0 0 0 8.96 4.6 1.7 1.7 0 0 0 10 3.05V3h4v.08a1.7 1.7 0 0 0 1.03 1.55 1.7 1.7 0 0 0 1.88-.34l.06-.06 2.83 2.83-.06.06A1.7 1.7 0 0 0 19.4 8.96 1.7 1.7 0 0 0 20.95 10H21v4h-.08A1.7 1.7 0 0 0 19.4 15Z"></path>
            @break
        @case('login')
            <path d="M10 17l5-5-5-5M15 12H3M14 3h7v18h-7"></path>
            @break
        @case('register')
            <circle cx="9" cy="7" r="4"></circle>
            <path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"></path>
            @break
        @case('collapse')
            <path d="m15 18-6-6 6-6"></path>
            @break
        @case('cashier')
            <rect x="3" y="4" width="18" height="12" rx="2"></rect>
            <path d="M7 8h4M7 12h2M14 8h3M14 12h3M5 20h14a2 2 0 0 0 2-2v-2H3v2a2 2 0 0 0 2 2Z"></path>
            @break
        @case('printer')
            <path d="M6 9V3h12v6"></path>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="7" rx="1"></rect>
            @break
    @endswitch
</svg>
