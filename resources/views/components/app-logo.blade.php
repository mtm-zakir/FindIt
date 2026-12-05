@props([
    'sidebar' => false,
    'square' => false,
])

@php
    $systemName = \App\Models\SystemSetting::getValue('system_name', config('app.name', 'FindIt'));
    $wideLogo = \App\Models\SystemSetting::getValue('logo_wide_path', 'images/logo-wide.png');
    $squareLogo = \App\Models\SystemSetting::getValue('logo_square_path', 'images/logo-square.png');
@endphp

@if($sidebar)
    <a {{ $attributes->class('flex w-full min-w-0 items-center justify-start in-data-flux-sidebar-collapsed-desktop:justify-center py-0.5 transition-all duration-200') }}>
        <img
            src="{{ asset($wideLogo) }}"
            alt="{{ $systemName }}"
            class="block h-11 max-w-full object-contain in-data-flux-sidebar-collapsed-desktop:hidden"
        />
        <img
            src="{{ asset($squareLogo) }}"
            alt="{{ $systemName }}"
            class="hidden h-10 w-10 shrink-0 object-contain in-data-flux-sidebar-collapsed-desktop:block"
        />
    </a>
@else
    <a {{ $attributes->class('flex items-center justify-center') }}>
        <img
            src="{{ asset($square ? $squareLogo : $wideLogo) }}"
            alt="{{ $systemName }}"
            class="{{ $square ? 'h-20 w-20 object-contain' : 'h-12 max-w-full object-contain' }}"
        />
    </a>
@endif
