<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased selection:bg-[#047857] selection:text-white">
        <div
            class="relative flex min-h-screen items-center justify-center overflow-hidden bg-slate-50 p-4 sm:p-6 lg:p-8"
            x-data="{
                init() {
                    const isTouch = window.matchMedia('(hover: none) and (pointer: coarse)').matches || window.innerWidth < 768;
                    if (isTouch) return;

                    const wrapper = this.$refs.card;
                    const glow = this.$refs.glow;
                    const orbs = this.$refs.orbs;
                    const spotlight = this.$refs.spotlight;

                    let currentAngle = 0;
                    let targetAngle = 0;
                    let mouseX = window.innerWidth / 2;
                    let mouseY = window.innerHeight / 2;
                    let curX = mouseX;
                    let curY = mouseY;

                    const onMouseMove = (e) => {
                        mouseX = e.clientX;
                        mouseY = e.clientY;
                        if (wrapper) {
                            const rect = wrapper.getBoundingClientRect();
                            const cx = rect.left + rect.width / 2;
                            const cy = rect.top + rect.height / 2;
                            targetAngle = (180 * Math.atan2(e.clientY - cy, e.clientX - cx)) / Math.PI + 90;
                        }
                    };

                    window.addEventListener('mousemove', onMouseMove, { passive: true });
                    wrapper?.addEventListener('mouseenter', () => glow?.classList.add('active'));
                    wrapper?.addEventListener('mouseleave', () => glow?.classList.remove('active'));

                    const loop = () => {
                        curX += (mouseX - curX) * 0.08;
                        curY += (mouseY - curY) * 0.08;

                        const normX = (curX / window.innerWidth - 0.5) * 2;
                        const normY = (curY / window.innerHeight - 0.5) * 2;

                        if (orbs) orbs.style.transform = `translate3d(${normX * 28}px, ${normY * 28}px, 0)`;
                        if (spotlight) spotlight.style.transform = `translate3d(${curX - 250}px, ${curY - 250}px, 0)`;
                        if (glow) {
                            const diff = ((targetAngle - currentAngle + 180) % 360) - 180;
                            currentAngle += diff * 0.2;
                            glow.style.setProperty('--glow-start', String(currentAngle));
                        }

                        requestAnimationFrame(loop);
                    };
                    requestAnimationFrame(loop);
                }
            }"
        >
            {{-- Ambient cursor spotlight --}}
            <div
                x-ref="spotlight"
                class="auth-spotlight pointer-events-none fixed top-0 left-0 z-0 h-[500px] w-[500px] rounded-full bg-[#0d9488]/10 blur-[100px]"
            ></div>

            {{-- Animated background orbs with FindIt emerald/teal theme colors --}}
            <div x-ref="orbs" class="pointer-events-none fixed inset-0 z-0 overflow-hidden">
                <div class="absolute inset-0 bg-gradient-to-br from-slate-50 via-emerald-50/40 to-teal-50/30"></div>
                <div class="auth-orb-1 absolute -top-48 -left-48 h-[520px] w-[520px] rounded-full bg-[#0d9488]/15 blur-[100px]"></div>
                <div class="auth-orb-2 absolute -bottom-48 -right-48 h-[480px] w-[480px] rounded-full bg-[#047857]/15 blur-[90px]"></div>
                <div class="auth-orb-3 absolute top-1/2 left-1/2 h-[420px] w-[420px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-[#059669]/12 blur-[85px]"></div>
            </div>

            {{-- Page background dots --}}
            <div
                class="pointer-events-none fixed inset-0 z-0"
                style="background-image: radial-gradient(circle, rgba(4, 120, 87, 0.22) 1.25px, transparent 1.25px); background-size: 28px 28px;"
            ></div>

            {{-- Centered Nightwatch-style Layout --}}
            <div class="relative z-10 flex w-full max-w-[480px] flex-col items-center">
                <div x-ref="card" class="animate-wall-frame relative w-full rounded-2xl transition-all duration-300">
                    {{-- Mouse-following animated border glow --}}
                    <div x-ref="glow" class="auth-glow"></div>

                    <div class="relative z-10 w-full overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 px-7 pt-5 pb-6 shadow-2xl shadow-emerald-950/10 backdrop-blur-xl sm:px-9">
                        {{-- Centered Logo --}}
                        @php
                            $authSystemName = \App\Models\SystemSetting::getValue('system_name', config('app.name', 'FindIt'));
                            $authWideLogo = \App\Models\SystemSetting::getValue('logo_wide_path', 'images/logo-wide.png');
                            $authFooterText = \App\Models\SystemSetting::getValue('footer_text', 'Sri Lanka Lost & Found System');
                        @endphp
                        <div class="mt-2 mb-2 flex justify-center">
                            <a href="{{ route('home') }}" wire:navigate>
                                <img
                                    src="{{ asset($authWideLogo) }}"
                                    alt="{{ $authSystemName }}"
                                    class="h-14 w-auto max-w-[210px] object-contain"
                                />
                            </a>
                        </div>

                        {{ $slot }}
                    </div>
                </div>

                {{-- Footer below card --}}
                <div class="mt-6 text-center text-xs text-slate-500">
                    <span>&copy; {{ date('Y') }} {{ $authSystemName }} — {{ $authFooterText }}. All Rights Reserved.</span>
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
