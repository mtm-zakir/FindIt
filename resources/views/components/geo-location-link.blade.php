@props([
    'location',
    'title' => 'GPS Geo-Location',
])

@if (filled($location))
    <button
        type="button"
        x-data
        @click="$dispatch('open-geo-map', { location: @js($location), title: @js($title) })"
        {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 text-left font-semibold text-[#047857] underline decoration-emerald-300 underline-offset-2 transition hover:text-teal-800 hover:decoration-[#047857] cursor-pointer']) }}
        title="Click to view on map"
    >
        <flux:icon.map-pin class="size-3.5 shrink-0" />
        <span>{{ $location }}</span>
    </button>
@endif
