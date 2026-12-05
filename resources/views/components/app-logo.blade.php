@props([
    'sidebar' => false,
    'square' => false,
])

@if($sidebar)
    <a {{ $attributes->class('flex w-full min-w-0 items-center justify-start in-data-flux-sidebar-collapsed-desktop:justify-center py-0.5 transition-all duration-200') }}>
        <img
            src="{{ asset('images/logo-wide.png') }}"
            alt="{{ config('app.name', 'FindIt') }}"
            class="block h-11 max-w-full object-contain in-data-flux-sidebar-collapsed-desktop:hidden"
        />
        <img
            src="{{ asset('images/logo-square.png') }}"
            alt="{{ config('app.name', 'FindIt') }}"
            class="hidden h-10 w-10 shrink-0 object-contain in-data-flux-sidebar-collapsed-desktop:block"
        />
    </a>
@else
    <a {{ $attributes->class('flex items-center justify-center') }}>
        <img
            src="{{ asset($square ? 'images/logo-square.png' : 'images/logo-wide.png') }}"
            alt="{{ config('app.name', 'FindIt') }}"
            class="{{ $square ? 'h-20 w-20 object-contain' : 'h-12 max-w-full object-contain' }}"
        />
    </a>
@endif
