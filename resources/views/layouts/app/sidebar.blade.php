@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-slate-50/70 text-zinc-900">
        <flux:sidebar sticky collapsible class="!p-2 border-e border-zinc-200 bg-white">
            <flux:sidebar.header class="flex items-center justify-center px-1">
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <div class="flex flex-col gap-0.5">
                    <div class="px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-zinc-400 leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden">{{ __('Platform') }}</div>
                    @can('Dashboard-Page')
                        <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                            {{ __('Dashboard') }}
                        </flux:sidebar.item>
                    @endcan

                    @can('Notifications-Page')
                        <flux:sidebar.item icon="bell" :href="route('notifications.index')" :current="request()->routeIs('notifications.*')" wire:navigate>
                            {{ __('Notifications') }}
                        </flux:sidebar.item>
                    @endcan
                </div>

                @if(auth()->user()->can('Items-Page') || auth()->user()->can('Report-Lost-Page') || auth()->user()->can('Report-Found-Page') || auth()->user()->can('Claims-Page') || auth()->user()->can('Categories-Page'))
                    <div class="flex flex-col gap-0.5">
                        <div class="px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-zinc-400 leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden">{{ __('Lost & Found') }}</div>
                        @can('Items-Page')
                            <flux:sidebar.item icon="archive-box" :href="route('items.index')" :current="request()->routeIs('items.index') || request()->routeIs('items.show') || request()->routeIs('items.edit')" wire:navigate>
                                {{ __('All Items') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('Report-Lost-Page')
                            <flux:sidebar.item icon="magnifying-glass" :href="route('items.report-lost')" :current="request()->routeIs('items.report-lost')" wire:navigate>
                                {{ __('Report Lost') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('Report-Found-Page')
                            <flux:sidebar.item icon="plus-circle" :href="route('items.report-found')" :current="request()->routeIs('items.report-found')" wire:navigate>
                                {{ __('Report Found') }}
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
                    </div>
                @endif

                @if(auth()->user()->can('Users-Page') || auth()->user()->can('Roles-Page'))
                    <div class="flex flex-col gap-0.5">
                        <div class="px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-zinc-400 leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden">{{ __('Access Control') }}</div>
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
                    </div>
                @endif

                @php
                    $firstSettingsRoute = auth()->user()->can('Settings-Profile')
                        ? route('profile.edit')
                        : (auth()->user()->can('Settings-Security')
                            ? route('security.edit')
                            : (auth()->user()->can('Settings-Company') ? route('settings.company') : null));
                @endphp
                @if ($firstSettingsRoute)
                    <div class="flex flex-col gap-0.5">
                        <div class="px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-zinc-400 leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden">{{ __('Account') }}</div>
                        <flux:sidebar.item icon="cog-6-tooth" :href="$firstSettingsRoute" :current="request()->routeIs('profile.*') || request()->routeIs('security.*') || request()->routeIs('settings.*') || request()->routeIs('user-password.*') || request()->routeIs('two-factor.*')" wire:navigate>
                            {{ __('Settings') }}
                        </flux:sidebar.item>
                    </div>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        {{-- Top Admin Navbar (Desktop & Mobile - Template Style) --}}
        @php
            $notifSummary = \App\Services\NotificationService::summaryFor(auth()->user());
            $pendingApprovalsCount = $notifSummary['pending_approvals'];
            $pendingClaimsCount = $notifSummary['pending_claims'];
            $unreadAlertsCount = $notifSummary['unread_count'];
            $notificationCount = $notifSummary['total_count'];
            $recentUserNotifications = \App\Models\UserNotification::query()
                ->where('user_id', auth()->id())
                ->whereNull('read_at')
                ->latest()
                ->limit(4)
                ->get();
            $showLoginNotificationsModal = session()->pull('show_login_notifications_modal', false) && $notificationCount > 0;
            $userRoleName = auth()->user()->roles->first()?->name ?? 'User';
            $systemName = \App\Models\SystemSetting::getValue('system_name', config('app.name', 'FindIt'));
            $footerText = \App\Models\SystemSetting::getValue('footer_text', 'Sri Lanka Lost & Found System');
        @endphp

        <flux:header class="no-print sticky top-0 z-30 border-b border-zinc-200/80 bg-white/90 !px-3 backdrop-blur-md">
            <flux:sidebar.toggle class="lg:hidden mr-2" icon="bars-2" inset="left" />

            <ui-sidebar-toggle data-flux-sidebar-collapse class="hidden lg:inline-flex mr-2.5 shrink-0">
                <button
                    type="button"
                    title="{{ __('Toggle sidebar') }}"
                    aria-label="{{ __('Toggle sidebar') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-zinc-200 bg-white p-1.5 text-zinc-700 shadow-2xs transition hover:border-emerald-200 hover:bg-emerald-50/80 hover:text-[#047857]"
                >
                    <svg class="size-4.5" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7.5 3.75V16.25M3.4375 16.25H16.5625C17.08 16.25 17.5 15.83 17.5 15.3125V4.6875C17.5 4.17 17.08 3.75 16.5625 3.75H3.4375C2.92 3.75 2.5 4.17 2.5 4.6875V15.3125C2.5 15.83 2.92 16.25 3.4375 16.25Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                </button>
            </ui-sidebar-toggle>

            <div class="flex min-w-0 items-center gap-2 text-xs font-extrabold uppercase tracking-wide text-zinc-800 sm:text-sm">
                <span class="truncate">{{ $title ?? 'Dashboard' }}</span>
            </div>

            <flux:spacer />

            <div class="flex items-center gap-2 sm:gap-3">
                {{-- System Name & Welcome --}}
                <div class="mr-1 hidden flex-col text-right md:flex">
                    <span class="text-xs font-extrabold uppercase text-zinc-800">{{ $systemName }}</span>
                    <span class="text-[11px] font-bold text-[#047857]">Welcome 👋</span>
                </div>

                {{-- Website Button --}}
                <a
                    href="{{ route('home') }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-zinc-700 shadow-2xs transition hover:border-emerald-200 hover:bg-emerald-50/80 hover:text-[#047857]"
                    title="Open Public Website"
                >
                    <flux:icon.globe-alt class="size-4" />
                    <span class="hidden sm:inline">Website</span>
                </a>

                {{-- Notifications Bell Dropdown --}}
                <flux:dropdown position="bottom" align="end">
                    <button
                        type="button"
                        class="relative inline-flex items-center justify-center rounded-lg border border-zinc-200 bg-white p-2 text-zinc-700 shadow-2xs transition hover:border-emerald-200 hover:bg-emerald-50/80 hover:text-[#047857]"
                        title="Notifications"
                    >
                        <flux:icon.bell class="size-4" />
                        @if ($notificationCount > 0)
                            <span class="absolute -top-1 -right-1 flex size-4.5 items-center justify-center rounded-full bg-rose-500 text-[10px] font-bold text-white shadow">
                                {{ $notificationCount }}
                            </span>
                        @endif
                    </button>

                    <flux:menu class="w-72">
                        <div class="flex items-center justify-between border-b border-zinc-100 px-3 py-2 text-xs font-semibold text-zinc-500">
                            <span>Notifications ({{ $notificationCount }})</span>
                            <a href="{{ route('notifications.index') }}" wire:navigate class="text-[11px] font-bold text-[#047857] hover:underline">
                                View All
                            </a>
                        </div>

                        @if (auth()->user()->isAdmin())
                            <flux:menu.item :href="route('notifications.index')" icon="clock" wire:navigate>
                                {{ $pendingApprovalsCount }} Pending Found Approvals
                            </flux:menu.item>
                            <flux:menu.item :href="route('notifications.index')" icon="document-check" wire:navigate>
                                {{ $pendingClaimsCount }} Pending Ownership Claims
                            </flux:menu.item>
                        @endif

                        @foreach ($recentUserNotifications as $userNotif)
                            <flux:menu.item :href="$userNotif->action_url ?: route('notifications.index')" icon="bell-alert" wire:navigate>
                                <span class="truncate">{{ $userNotif->title }}</span>
                            </flux:menu.item>
                        @endforeach

                        @if (! auth()->user()->isAdmin() && $recentUserNotifications->isEmpty())
                            <div class="px-3 py-2.5 text-center text-xs text-zinc-400">
                                No unread notifications
                            </div>
                        @endif

                        <flux:menu.separator />

                        <flux:menu.item :href="route('notifications.index')" icon="inbox" wire:navigate>
                            {{ __('Open Notifications Page') }}
                        </flux:menu.item>
                    </flux:menu>
                </flux:dropdown>

                {{-- Settings Icon --}}
                <a
                    href="{{ route('profile.edit') }}"
                    wire:navigate
                    class="inline-flex items-center justify-center rounded-lg border border-zinc-200 bg-white p-2 text-zinc-700 shadow-2xs transition hover:border-emerald-200 hover:bg-emerald-50/80 hover:text-[#047857]"
                    title="Settings"
                >
                    <flux:icon.cog-6-tooth class="size-4" />
                </a>

                {{-- User Avatar + Name + Role + Live Time --}}
                <flux:dropdown position="bottom" align="end">
                    <button
                        type="button"
                        class="flex items-center gap-2 rounded-lg border border-zinc-200/80 bg-white px-2 py-1 text-left shadow-2xs transition hover:border-emerald-200 hover:bg-emerald-50/80"
                    >
                        <flux:avatar
                            :src="auth()->user()->avatarUrl()"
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
                        <flux:menu.item :href="route('profile.edit')" icon="cog-6-tooth" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>

                        <flux:menu.separator />

                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <flux:menu.item
                                as="button"
                                type="submit"
                                variant="danger"
                                icon="arrow-right-start-on-rectangle"
                                class="menu-item-danger w-full cursor-pointer"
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
        <footer class="admin-footer no-print fixed right-0 bottom-0 left-0 z-30 flex h-7 items-center justify-center border-t border-zinc-200/80 bg-white/90 px-4 text-[11px] text-zinc-500 backdrop-blur-md lg:left-64">
            <span class="truncate text-center font-medium">&copy; {{ date('Y') }} <strong class="text-zinc-800">{{ $systemName }}</strong> — {{ $footerText }}</span>
            <span class="hidden md:inline md:absolute md:right-4 font-medium text-zinc-500">Logged in as <strong class="text-[#047857]">{{ auth()->user()->name }}</strong> ({{ $userRoleName }})</span>
        </footer>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts

        @if ($showLoginNotificationsModal)
            <script>
                (function () {
                    const showPendingNotifModal = () => {
                        if (typeof Swal === 'undefined') return;
                        const summaryLines = [];
                        @if ($pendingApprovalsCount > 0)
                            summaryLines.push('• <strong>{{ $pendingApprovalsCount }}</strong> Pending Found Item {{ Str::plural('Approval', $pendingApprovalsCount) }}');
                        @endif
                        @if ($pendingClaimsCount > 0)
                            summaryLines.push('• <strong>{{ $pendingClaimsCount }}</strong> Pending Ownership {{ Str::plural('Claim', $pendingClaimsCount) }}');
                        @endif
                        @if ($unreadAlertsCount > 0)
                            summaryLines.push('• <strong>{{ $unreadAlertsCount }}</strong> Unread Personal {{ Str::plural('Alert', $unreadAlertsCount) }}');
                        @endif

                        Swal.fire({
                            title: 'Pending Notifications ({{ $notificationCount }})',
                            html: '<div class="text-left text-sm text-zinc-700 space-y-1.5 mt-2">' + summaryLines.join('<br>') + '</div>',
                            icon: 'info',
                            showCancelButton: true,
                            confirmButtonText: 'View Notifications',
                            cancelButtonText: 'Dismiss',
                        }).then((result) => {
                            fetch('{{ route('notifications.dismiss-login-modal') }}', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json',
                                },
                            }).catch(() => {});

                            if (result.isConfirmed) {
                                window.Livewire ? Livewire.navigate('{{ route('notifications.index') }}') : (window.location.href = '{{ route('notifications.index') }}');
                            }
                        });
                    };

                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', showPendingNotifModal, { once: true });
                    } else {
                        showPendingNotifModal();
                    }
                })();
            </script>
        @endif
        <x-geo-map-modal />
    </body>
</html>
