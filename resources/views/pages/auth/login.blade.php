<x-layouts::auth :title="__('Log in')">
    <div class="flex flex-col gap-4">
        {{-- Subtitle --}}
        <div class="flex flex-col items-center gap-0.5 text-center">
            <span class="text-xs font-semibold tracking-wide text-slate-700 uppercase">
                Sri Lanka Lost &amp; Found System
            </span>
            <p class="text-xs text-slate-500">
                Enter your credentials to access your account
            </p>
        </div>

        {{-- Session Status --}}
        @if (session('status'))
            <div class="flex items-center justify-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-medium text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        {{-- Passkey Authentication --}}
        <x-passkey-verify />

        <form method="POST" action="{{ route('login.store') }}" class="space-y-3.5">
            @csrf

            {{-- Email Address --}}
            <div class="space-y-1.5">
                <label for="email" class="block text-sm font-medium text-slate-700">
                    Email
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="Enter Email Address"
                    class="block w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs transition-all duration-150 hover:border-slate-400 focus:border-[#047857] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#047857]/20"
                />
                @error('email')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Password --}}
            <div class="space-y-1.5" x-data="{ show: false }">
                <div class="flex items-center justify-between">
                    <label for="password" class="block text-sm font-medium text-slate-700">
                        Password
                    </label>
                    @if (Route::has('password.request'))
                        <a
                            href="{{ route('password.request') }}"
                            wire:navigate
                            class="text-xs font-medium text-[#047857] transition-colors hover:text-[#0d9488] hover:underline underline-offset-2"
                        >
                            Forgot password?
                        </a>
                    @endif
                </div>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        :type="show ? 'text' : 'password'"
                        required
                        autocomplete="current-password"
                        placeholder="Enter Password"
                        class="block w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3.5 py-2.5 pr-10 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs transition-all duration-150 hover:border-slate-400 focus:border-[#047857] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#047857]/20"
                    />
                    <button
                        type="button"
                        @click="show = !show"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 transition-colors hover:text-slate-600 focus:outline-none"
                        tabindex="-1"
                        aria-label="Toggle password visibility"
                    >
                        <flux:icon.eye x-show="!show" class="size-4" />
                        <flux:icon.eye-slash x-show="show" x-cloak class="size-4" />
                    </button>
                </div>
                @error('password')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Remember Me --}}
            <div class="flex items-center space-x-2.5 pt-0.5">
                <input
                    id="remember"
                    name="remember"
                    type="checkbox"
                    @checked(old('remember'))
                    class="template-checkbox"
                />
                <label for="remember" class="cursor-pointer select-none text-sm font-medium text-slate-600 transition-colors hover:text-slate-900">
                    Remember me
                </label>
            </div>

            {{-- Submit --}}
            <button
                type="submit"
                class="global-button mt-2 flex w-full !h-10 !py-2.5 items-center justify-center gap-2 !rounded-lg !text-sm !font-semibold transition-transform duration-150 active:scale-[0.99]"
                data-test="login-button"
            >
                {{ __('Log in') }}
            </button>
        </form>

        <div class="space-x-1 text-center text-xs text-slate-600">
            <span>{{ __('Don\'t have an account?') }}</span>
            <a href="{{ route('register') }}" wire:navigate class="font-semibold text-[#047857] hover:text-[#0d9488] hover:underline">
                {{ __('Sign up') }}
            </a>
        </div>
    </div>
</x-layouts::auth>
