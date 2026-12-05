@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-slate-50/70 text-zinc-900">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-white">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="globe-alt" :href="route('home')" :current="request()->routeIs('home')" wire:navigate>
                        {{ __('Public Portal') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                @if(auth()->user()->can('Items-Page') || auth()->user()->can('Claims-Page') || auth()->user()->can('Categories-Page'))
                    <flux:sidebar.group :heading="__('Lost & Found')" class="grid">
                        @can('Items-Page')
                            <flux:sidebar.item icon="archive-box" :href="route('items.index')" :current="request()->routeIs('items.index') || request()->routeIs('items.show') || request()->routeIs('items.edit')" wire:navigate>
                                {{ __('All Items') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('Items-Create')
                            <flux:sidebar.item icon="plus-circle" :href="route('items.create')" :current="request()->routeIs('items.create')" wire:navigate>
                                {{ __('Report Item') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('Claims-Page')
                            <flux:sidebar.item icon="document-check" :href="route('claims.index')" :current="request()->routeIs('claims.*')" wire:navigate>
                                {{ __('Claims') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('Categories-Page')
                            <flux:sidebar.item icon="tag" :href="route('categories.index')" :current="request()->routeIs('categories.*')" wire:navigate>
                                {{ __('Categories') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endif

                @if(auth()->user()->can('Users-Page') || auth()->user()->can('Roles-Page'))
                    <flux:sidebar.group :heading="__('Access Control')" class="grid">
                        @can('Users-Page')
                            <flux:sidebar.item icon="users" :href="route('users.index')" :current="request()->routeIs('users.*')" wire:navigate>
                                {{ __('Users') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('Roles-Page')
                            <flux:sidebar.item icon="shield-check" :href="route('roles.index')" :current="request()->routeIs('roles.*')" wire:navigate>
                                {{ __('Roles') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endif

                <flux:sidebar.group :heading="__('Account')" class="grid">
                    <flux:sidebar.item icon="cog-6-tooth" :href="route('profile.edit')" :current="request()->routeIs('profile.*') || request()->routeIs('user-password.*') || request()->routeIs('two-factor.*') || request()->routeIs('appearance.*')" wire:navigate>
                        {{ __('Settings') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        {{-- Top Admin Navbar (Desktop & Mobile - Template Style) --}}
        @php
            $pendingApprovalsCount = \App\Models\Item::query()->where('status', 'pending_approval')->count();
            $pendingClaimsCount = \App\Models\Claim::query()->where('status', 'pending')->count();
            $notificationCount = $pendingApprovalsCount + $pendingClaimsCount;
            $userRoleName = auth()->user()->roles->first()?->name ?? 'User';
        @endphp

        <flux:header class="no-print sticky top-0 z-30 border-b border-zinc-200/80 bg-white/90 px-4 backdrop-blur-md sm:px-6">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <div class="flex min-w-0 items-center gap-2 text-xs font-extrabold uppercase tracking-wide text-zinc-800 sm:text-sm">
                <span class="truncate">{{ $title ?? 'Dashboard' }}</span>
            </div>

            <flux:spacer />

            <div class="flex items-center gap-2 sm:gap-3">
                {{-- System Name & Welcome --}}
                <div class="mr-1 hidden flex-col text-right md:flex">
                    <span class="text-xs font-extrabold uppercase text-zinc-800">FindIt</span>
                    <span class="text-[11px] font-bold text-[#047857]">Welcome 👋</span>
                </div>

                {{-- Notifications Bell Dropdown --}}
                <flux:dropdown position="bottom" align="end">
                    <button
                        type="button"
                        class="relative inline-flex items-center justify-center rounded-lg border border-zinc-200 bg-white p-2 text-zinc-700 shadow-2xs transition hover:bg-zinc-100"
                        title="Notifications"
                    >
                        <flux:icon.bell class="size-4" />
                        @if ($notificationCount > 0)
                            <span class="absolute -top-1 -right-1 flex size-4.5 items-center justify-center rounded-full bg-rose-500 text-[10px] font-bold text-white shadow">
                                {{ $notificationCount }}
                            </span>
                        @endif
                    </button>

                    <flux:menu class="w-64">
                        <div class="px-3 py-2 text-xs font-semibold text-zinc-500 border-b border-zinc-100">
                            System Queue ({{ $notificationCount }})
                        </div>
                        <flux:menu.item :href="route('dashboard')" icon="clock" wire:navigate>
                            {{ $pendingApprovalsCount }} Pending Found Approvals
                        </flux:menu.item>
                        <flux:menu.item :href="route('dashboard')" icon="document-check" wire:navigate>
                            {{ $pendingClaimsCount }} Pending Ownership Claims
                        </flux:menu.item>
                    </flux:menu>
                </flux:dropdown>

                {{-- Settings Icon --}}
                <a
                    href="{{ route('profile.edit') }}"
                    wire:navigate
                    class="inline-flex items-center justify-center rounded-lg border border-zinc-200 bg-white p-2 text-zinc-700 shadow-2xs transition hover:bg-zinc-100"
                    title="Settings"
                >
                    <flux:icon.cog-6-tooth class="size-4" />
                </a>

                {{-- User Avatar + Name + Role + Live Time --}}
                <flux:dropdown position="bottom" align="end">
                    <button
                        type="button"
                        class="flex items-center gap-2 rounded-lg border border-zinc-200/80 bg-white px-2 py-1 text-left shadow-2xs transition hover:bg-zinc-50"
                    >
                        <flux:avatar
                            :name="auth()->user()->name"
                            :initials="auth()->user()->initials()"
                            size="sm"
                        />
                        <div class="hidden min-w-0 flex-col sm:flex">
                            <span class="max-w-[130px] truncate text-xs font-bold text-zinc-900">
                                {{ auth()->user()->name }}
                            </span>
                            <span
                                class="text-[10px] font-medium text-zinc-500 tabular-nums"
                                x-data="{ time: new Date().toLocaleTimeString('en-US', { hour12: true, hour: 'numeric', minute: '2-digit', second: '2-digit' }) }"
                                x-init="setInterval(() => { time = new Date().toLocaleTimeString('en-US', { hour12: true, hour: 'numeric', minute: '2-digit', second: '2-digit' }) }, 1000)"
                                x-text="'{{ $userRoleName }} • ' + time"
                            ></span>
                        </div>
                        <flux:icon.chevron-down class="size-3.5 text-zinc-400" />
                    </button>

                    <flux:menu>
                        <div class="px-2 py-1.5 text-xs">
                            <p class="font-bold text-zinc-900">{{ auth()->user()->name }}</p>
                            <p class="text-zinc-500">{{ auth()->user()->email }}</p>
                        </div>

                        <flux:menu.separator />

                        <flux:menu.item :href="route('profile.edit')" icon="cog-6-tooth" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>

                        <flux:menu.separator />

                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <flux:menu.item
                                as="button"
                                type="submit"
                                icon="arrow-right-start-on-rectangle"
                                class="w-full cursor-pointer"
                                data-test="logout-button"
                            >
                                {{ __('Log out') }}
                            </flux:menu.item>
                        </form>
                    </flux:menu>
                </flux:dropdown>
            </div>
        </flux:header>

        {{ $slot }}

        {{-- Admin Panel Pinned Bottom Footer --}}
        <footer class="no-print fixed right-0 bottom-0 left-0 z-30 flex h-7 items-center justify-center border-t border-zinc-200/80 bg-white/90 px-4 text-[11px] text-zinc-500 backdrop-blur-md lg:left-64">
            <span class="truncate text-center font-medium">&copy; {{ date('Y') }} <strong class="text-zinc-800">FindIt</strong> — Sri Lanka Lost &amp; Found System</span>
            <span class="hidden md:inline md:absolute md:right-4 font-medium text-zinc-500">Logged in as <strong class="text-[#047857]">{{ auth()->user()->name }}</strong> ({{ $userRoleName }})</span>
        </footer>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
