@props(['title' => null])

@php
    $user = auth()->user();
    $notifSummary = \App\Services\NotificationService::summaryFor($user);
    $unreadCount = $notifSummary['unread_count'];
    $recentUserNotifications = \App\Models\UserNotification::query()
        ->where('user_id', $user->id)
        ->whereNull('read_at')
        ->latest()
        ->limit(4)
        ->get();
    $showLoginNotificationsModal = session()->pull('show_login_notifications_modal', false) && $unreadCount > 0;
    $systemName = \App\Models\SystemSetting::getValue('system_name', config('app.name', 'FindIt'));
    $wideLogo = \App\Models\SystemSetting::getValue('logo_wide_path', 'images/logo-wide.png');
    $footerText = \App\Models\SystemSetting::getValue('footer_text', 'Sri Lanka Lost & Found System');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen flex flex-col bg-slate-50/70 text-zinc-900">
        {{-- Top Member Portal Navbar --}}
        <header class="no-print sticky top-0 z-40 border-b border-zinc-200/80 bg-white/95 backdrop-blur-md shadow-2xs">
            <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-3 px-3 sm:px-6">
                {{-- Brand + Navigation Links --}}
                <div class="flex min-w-0 items-center gap-4">
                    <a href="{{ route('home') }}" wire:navigate class="shrink-0">
                        <img src="{{ asset($wideLogo) }}" alt="{{ $systemName }}" class="h-9 w-auto object-contain" />
                    </a>

                    <nav class="hidden lg:flex items-center gap-1">
                        <a
                            href="{{ route('home') }}"
                            wire:navigate
                            class="rounded-lg px-2.5 py-1.5 text-xs font-semibold transition {{ request()->routeIs('home') ? 'bg-emerald-50 text-[#047857]' : 'text-zinc-600 hover:bg-emerald-50/70 hover:text-[#047857]' }}"
                        >
                            Home
                        </a>

                        @can('Portal-Dashboard')
                            <a
                                href="{{ route('portal.dashboard') }}"
                                wire:navigate
                                class="rounded-lg px-2.5 py-1.5 text-xs font-semibold transition {{ request()->routeIs('portal.dashboard') ? 'bg-emerald-50 text-[#047857]' : 'text-zinc-600 hover:bg-emerald-50/70 hover:text-[#047857]' }}"
                            >
                                Dashboard
                            </a>
                        @endcan

                        @can('Portal-Reports')
                            <a
                                href="{{ route('portal.reports') }}"
                                wire:navigate
                                class="rounded-lg px-2.5 py-1.5 text-xs font-semibold transition {{ request()->routeIs('portal.reports') ? 'bg-emerald-50 text-[#047857]' : 'text-zinc-600 hover:bg-emerald-50/70 hover:text-[#047857]' }}"
                            >
                                My Reports
                            </a>
                        @endcan

                        @can('Portal-Report-Lost')
                            <a
                                href="{{ route('portal.report-lost') }}"
                                wire:navigate
                                class="rounded-lg px-2.5 py-1.5 text-xs font-semibold transition {{ request()->routeIs('portal.report-lost') ? 'bg-rose-50 text-rose-700' : 'text-zinc-600 hover:bg-rose-50/70 hover:text-rose-700' }}"
                            >
                                Report Lost
                            </a>
                        @endcan

                        @can('Portal-Report-Found')
                            <a
                                href="{{ route('portal.report-found') }}"
                                wire:navigate
                                class="rounded-lg px-2.5 py-1.5 text-xs font-semibold transition {{ request()->routeIs('portal.report-found') ? 'bg-emerald-50 text-[#047857]' : 'text-zinc-600 hover:bg-emerald-50/70 hover:text-[#047857]' }}"
                            >
                                Report Found
                            </a>
                        @endcan

                        @can('Portal-Claims')
                            <a
                                href="{{ route('portal.claims') }}"
                                wire:navigate
                                class="rounded-lg px-2.5 py-1.5 text-xs font-semibold transition {{ request()->routeIs('portal.claims') ? 'bg-emerald-50 text-[#047857]' : 'text-zinc-600 hover:bg-emerald-50/70 hover:text-[#047857]' }}"
                            >
                                My Claims
                            </a>
                        @endcan
                    </nav>
                </div>

                {{-- Right Top: Notifications + User Profile Dropdown --}}
                <div class="flex items-center gap-2 sm:gap-2.5">
                    @can('Portal-Notifications')
                        <flux:dropdown position="bottom" align="end">
                            <button
                                type="button"
                                class="relative inline-flex items-center justify-center rounded-lg border border-zinc-200 bg-white p-2 text-zinc-700 shadow-2xs transition hover:border-emerald-200 hover:bg-emerald-50/80 hover:text-[#047857]"
                                title="Notifications"
                            >
                                <flux:icon.bell class="size-4" />
                                @if ($unreadCount > 0)
                                    <span class="absolute -top-1 -right-1 flex size-4.5 items-center justify-center rounded-full bg-rose-500 text-[10px] font-bold text-white shadow">
                                        {{ $unreadCount }}
                                    </span>
                                @endif
                            </button>

                            <flux:menu class="w-72">
                                <div class="flex items-center justify-between border-b border-zinc-100 px-3 py-2 text-xs font-semibold text-zinc-500">
                                    <span>Notifications ({{ $unreadCount }})</span>
                                    <a href="{{ route('portal.notifications') }}" wire:navigate class="text-[11px] font-bold text-[#047857] hover:underline">
                                        View All
                                    </a>
                                </div>

                                @forelse ($recentUserNotifications as $userNotif)
                                    <flux:menu.item :href="$userNotif->action_url ?: route('portal.notifications')" icon="bell-alert" wire:navigate>
                                        <span class="truncate">{{ $userNotif->title }}</span>
                                    </flux:menu.item>
                                @empty
                                    <div class="px-3 py-2.5 text-center text-xs text-zinc-400">
                                        No unread notifications
                                    </div>
                                @endforelse

                                <flux:menu.separator />

                                <flux:menu.item :href="route('portal.notifications')" icon="inbox" wire:navigate>
                                    Open Notifications
                                </flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    @endcan

                    {{-- Top-Right Profile Dropdown --}}
                    <flux:dropdown position="bottom" align="end">
                        <button
                            type="button"
                            class="flex items-center gap-2 rounded-lg border border-zinc-200/80 bg-white px-2 py-1 text-left shadow-2xs transition hover:border-emerald-200 hover:bg-emerald-50/80"
                        >
                            <flux:avatar
                                :src="$user->avatarUrl()"
                                :name="$user->name"
                                :initials="$user->initials()"
                                size="sm"
                            />
                            <div class="hidden min-w-0 flex-col sm:flex">
                                <span class="max-w-[130px] truncate text-xs font-bold text-zinc-900">{{ $user->name }}</span>
                                <span class="text-[10px] font-medium text-[#047857]">Member Account</span>
                            </div>
                            <flux:icon.chevron-down class="size-3.5 text-zinc-400" />
                        </button>

                        <flux:menu>
                            @can('Portal-Profile')
                                <flux:menu.item :href="route('portal.profile')" icon="user" wire:navigate>
                                    Profile
                                </flux:menu.item>
                                <flux:menu.item :href="route('portal.security')" icon="shield-check" wire:navigate>
                                    Security
                                </flux:menu.item>
                            @endcan

                            @can('Portal-Notifications')
                                <flux:menu.item :href="route('portal.notifications')" icon="bell" wire:navigate>
                                    Notifications @if($unreadCount > 0) ({{ $unreadCount }}) @endif
                                </flux:menu.item>
                            @endcan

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
            </div>

            {{-- Mobile Nav Strip --}}
            <div class="flex gap-1 overflow-x-auto border-t border-zinc-100 px-3 py-1.5 lg:hidden">
                <a href="{{ route('home') }}" wire:navigate class="shrink-0 rounded-md px-2.5 py-1 text-xs font-semibold {{ request()->routeIs('home') ? 'bg-emerald-50 text-[#047857]' : 'text-zinc-600' }}">Home</a>
                @can('Portal-Dashboard')
                    <a href="{{ route('portal.dashboard') }}" wire:navigate class="shrink-0 rounded-md px-2.5 py-1 text-xs font-semibold {{ request()->routeIs('portal.dashboard') ? 'bg-emerald-50 text-[#047857]' : 'text-zinc-600' }}">Dashboard</a>
                @endcan
                @can('Portal-Reports')
                    <a href="{{ route('portal.reports') }}" wire:navigate class="shrink-0 rounded-md px-2.5 py-1 text-xs font-semibold {{ request()->routeIs('portal.reports') ? 'bg-emerald-50 text-[#047857]' : 'text-zinc-600' }}">My Reports</a>
                @endcan
                @can('Portal-Report-Lost')
                    <a href="{{ route('portal.report-lost') }}" wire:navigate class="shrink-0 rounded-md px-2.5 py-1 text-xs font-semibold {{ request()->routeIs('portal.report-lost') ? 'bg-rose-50 text-rose-700' : 'text-zinc-600' }}">Report Lost</a>
                @endcan
                @can('Portal-Report-Found')
                    <a href="{{ route('portal.report-found') }}" wire:navigate class="shrink-0 rounded-md px-2.5 py-1 text-xs font-semibold {{ request()->routeIs('portal.report-found') ? 'bg-emerald-50 text-[#047857]' : 'text-zinc-600' }}">Report Found</a>
                @endcan
                @can('Portal-Claims')
                    <a href="{{ route('portal.claims') }}" wire:navigate class="shrink-0 rounded-md px-2.5 py-1 text-xs font-semibold {{ request()->routeIs('portal.claims') ? 'bg-emerald-50 text-[#047857]' : 'text-zinc-600' }}">My Claims</a>
                @endcan
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-3 py-4 pb-16 sm:px-6">
            {{ $slot }}
        </main>

        {{-- Pinned Bottom Footer --}}
        <footer class="no-print fixed right-0 bottom-0 left-0 z-30 flex h-7 items-center justify-center border-t border-zinc-200/80 bg-white/90 px-4 text-[11px] text-zinc-500 backdrop-blur-md">
            <span class="truncate text-center font-medium">&copy; {{ date('Y') }} <strong class="text-zinc-800">{{ $systemName }}</strong> — {{ $footerText }}</span>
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
                    const showMemberNotifModal = () => {
                        if (typeof Swal === 'undefined') return;
                        Swal.fire({
                            title: 'Pending Notifications ({{ $unreadCount }})',
                            html: '<div class="text-left text-sm text-zinc-700 mt-2">• <strong>{{ $unreadCount }}</strong> Unread {{ Str::plural('Alert', $unreadCount) }} waiting for you.</div>',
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
                                window.Livewire ? Livewire.navigate('{{ route('portal.notifications') }}') : (window.location.href = '{{ route('portal.notifications') }}');
                            }
                        });
                    };

                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', showMemberNotifModal, { once: true });
                    } else {
                        showMemberNotifModal();
                    }
                })();
            </script>
        @endif
        <x-geo-map-modal />
    </body>
</html>
