@php
    $navItems = [
        [
            'title' => __('Profile'),
            'href' => route('profile.edit'),
            'active' => request()->routeIs('profile.*'),
            'icon' => 'user',
            'visible' => auth()->user()->can('Settings-Profile'),
        ],
        [
            'title' => __('Security'),
            'href' => route('security.edit'),
            'active' => request()->routeIs('security.*') || request()->routeIs('two-factor.*') || request()->routeIs('user-password.*'),
            'icon' => 'shield-check',
            'visible' => auth()->user()->can('Settings-Security'),
        ],
        [
            'title' => __('Company'),
            'href' => route('settings.company'),
            'active' => request()->routeIs('settings.company'),
            'icon' => 'building-office-2',
            'visible' => auth()->user()->can('Settings-Company'),
        ],
    ];

    $activeTab = collect($navItems)->first(fn ($item) => $item['active'] && $item['visible']);
@endphp

<div class="settings-page flex flex-1 flex-col gap-3 pb-20">
    {{-- Sticky Page Header (TEmplate2 Style) --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-1 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">
                Settings{{ $activeTab ? ' | '.$activeTab['title'] : '' }}
            </h1>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">
                Manage your profile, security, and system branding settings
            </p>
        </div>
    </div>

    {{-- Card: Left Nav + Right Content (TEmplate2 Structure in FindIt Emerald/Teal Theme) --}}
    <div class="mx-3 overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xs">
        <div class="flex flex-col lg:flex-row">
            {{-- Sidebar Nav --}}
            <div class="border-b border-zinc-200 lg:w-52 lg:shrink-0 lg:border-r lg:border-b-0">
                {{-- Mobile horizontal tabs --}}
                <div class="flex gap-1 overflow-x-auto px-2 py-1.5 lg:hidden">
                    @foreach ($navItems as $item)
                        @if ($item['visible'])
                            <a
                                href="{{ $item['href'] }}"
                                wire:navigate
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $item['active'] ? 'bg-emerald-50 text-[#047857] border border-emerald-200' : 'text-zinc-600 hover:bg-emerald-50/60 hover:text-[#047857]' }}"
                            >
                                <flux:icon :icon="$item['icon']" class="size-3.5" />
                                <span>{{ $item['title'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>

                {{-- Desktop vertical nav --}}
                <nav class="hidden flex-col gap-0.5 p-2 lg:flex" aria-label="{{ __('Settings') }}">
                    @foreach ($navItems as $item)
                        @if ($item['visible'])
                            <a
                                href="{{ $item['href'] }}"
                                wire:navigate
                                class="flex items-center gap-2.5 rounded-lg border px-3 py-2 text-[13px] transition {{ $item['active'] ? 'border-emerald-200 bg-emerald-50/90 font-semibold text-[#047857]' : 'border-transparent font-medium text-zinc-600 hover:bg-emerald-50/60 hover:text-[#047857]' }}"
                            >
                                <flux:icon :icon="$item['icon']" class="size-4 shrink-0" />
                                <span>{{ $item['title'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </nav>
            </div>

            {{-- Content Area --}}
            <div class="min-w-0 flex-1 p-4 sm:p-5 lg:p-6">
                <div class="mb-4 border-b border-zinc-100 pb-3">
                    <h2 class="text-base font-semibold leading-tight text-zinc-900">{{ $heading ?? '' }}</h2>
                    <p class="mt-0.5 text-xs text-zinc-500">{{ $subheading ?? '' }}</p>
                </div>

                <div class="w-full">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</div>
