@props(['name'])
{{-- Small inline SVG icon set (stroke icons, 24x24). Usage: <x-icon name="plus" /> --}}
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}>
    @switch($name)
        @case('home') <path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/> @break
        @case('box') <path d="m21 7.5-9-4.5-9 4.5m18 0v9l-9 4.5m9-13.5-9 4.5m0 9L3 16.5v-9m9 13.5v-9"/> @break
        @case('tag') <path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.2"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('edit') <path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z"/><path d="m13.5 6.5 4 4"/> @break
        @case('trash') <path d="M4 7h16M10 11v6m4-6v6M6 7l1 12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-12M9 7V4h6v3"/> @break
        @case('logout') <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 16l-4-4 4-4M6 12h10"/> @break
        @case('external') <path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/> @break
        @case('search') <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/> @break
        @case('menu') <path d="M4 7h16M4 12h16M4 17h16"/> @break
        @case('warning') <path d="M12 9v4m0 4h.01M10.3 3.9 2.4 17.5A2 2 0 0 0 4.1 20.5h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/> @break
        @case('check') <path d="m5 12.5 4.5 4.5L19 7.5"/> @break
        @case('x') <path d="M6 6l12 12M18 6 6 18"/> @break
        @case('lock') <rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/> @break
        @case('image') <rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="m21 16-5-5-9 9"/> @break
        @case('upload') <path d="M12 16V4m0 0L7 9m5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/> @break
        @case('coins') <circle cx="12" cy="12" r="9"/><path d="M14.8 9.2c-.5-.8-1.6-1.2-2.8-1.2-1.5 0-2.6.7-2.6 1.8 0 2.7 5.4 1.1 5.4 3.7 0 1.1-1.2 1.9-2.8 1.9-1.3 0-2.4-.5-3-1.4M12 6.5V8m0 8v1.5"/> @break
        @case('arrow-left') <path d="M19 12H5m6-6-6 6 6 6"/> @break
    @endswitch
</svg>
