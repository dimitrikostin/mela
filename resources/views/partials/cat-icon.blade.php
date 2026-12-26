{{-- Значок раздела. $icon — ключ из CategorySeeder::TREE --}}
<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
@switch($icon ?? '')
    @case('car')<path d="M5 16V11l2-5h10l2 5v5M3 16h18v2H3zM7 18v2M17 18v2"/><circle cx="7.5" cy="13.5" r="1"/><circle cx="16.5" cy="13.5" r="1"/>@break
    @case('phone')<rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18.5h2"/>@break
    @case('sofa')<path d="M4 11V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3"/><path d="M2 12a2 2 0 0 1 4 0v2h12v-2a2 2 0 0 1 4 0v5H2zM5 17v2M19 17v2"/>@break
    @case('shirt')<path d="M8 3l-5 3 2 4 2-1v12h10V9l2 1 2-4-5-3a4 4 0 0 1-8 0z"/>@break
    @case('toy')<circle cx="12" cy="13" r="6"/><circle cx="7" cy="6" r="2.2"/><circle cx="17" cy="6" r="2.2"/><path d="M10 12h.01M14 12h.01M10 15.5c1.2 1 2.8 1 4 0"/>@break
    @case('paw')<circle cx="7" cy="9" r="1.8"/><circle cx="17" cy="9" r="1.8"/><circle cx="10" cy="5.5" r="1.8"/><circle cx="14" cy="5.5" r="1.8"/><path d="M12 11c-3 0-5.5 4-5.5 6.5 0 1.5 1.2 2.5 2.7 2.5 1.1 0 1.7-.6 2.8-.6s1.7.6 2.8.6c1.5 0 2.7-1 2.7-2.5C17.5 15 15 11 12 11z"/>@break
    @case('ball')<circle cx="12" cy="12" r="9"/><path d="M12 7l4 3-1.5 4.5h-5L8 10zM12 3v4M21 10l-5 0M3 10h5M7 20l2.5-5.5M17 20l-2.5-5.5"/>@break
    @case('tools')<path d="M14.5 6.5a4 4 0 0 0 5 5l-8.5 8.5a2.1 2.1 0 0 1-3-3z"/><path d="M5 3l3 3-1 2-2 1-3-3"/>@break
    @default<rect x="4" y="4" width="16" height="16" rx="3"/>
@endswitch
</svg>
