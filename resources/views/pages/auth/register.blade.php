<x-layouts::auth :title="__('Register')">
    <div class="flex flex-col gap-4">
        {{-- Subtitle --}}
        <div class="flex flex-col items-center gap-0.5 text-center">
            <span class="text-xs font-semibold tracking-wide text-slate-700 uppercase">
                Create Your FindIt Account
            </span>
            <p class="text-xs text-slate-500">
                Enter your details below to get started
            </p>
        </div>

        {{-- Session Status --}}
        @if (session('status'))
            <div class="flex items-center justify-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-medium text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="space-y-3">
            @csrf

            {{-- Full Name --}}
            <div class="space-y-1">
                <label for="name" class="block text-sm font-medium text-slate-700">
                    Full Name <span class="text-rose-500">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="Enter Full Name"
                    class="block w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs transition-all duration-150 hover:border-slate-400 focus:border-[#047857] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#047857]/20"
                />
                @error('name')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Email Address --}}
            <div class="space-y-1">
                <label for="email" class="block text-sm font-medium text-slate-700">
                    Email <span class="text-rose-500">*</span>
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="email"
                    placeholder="Enter Email Address"
                    class="block w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs transition-all duration-150 hover:border-slate-400 focus:border-[#047857] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#047857]/20"
                />
                @error('email')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Mobile Number --}}
            <div class="space-y-1">
                <label for="phone" class="block text-sm font-medium text-slate-700">
                    Mobile Number <span class="text-rose-500">*</span>
                </label>
                <input
                    id="phone"
                    name="phone"
                    type="text"
                    value="{{ old('phone') }}"
                    required
                    maxlength="10"
                    inputmode="numeric"
                    x-data
                    x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 10)"
                    placeholder="Enter Mobile Number"
                    class="block w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3.5 py-2 font-mono text-sm text-slate-900 placeholder:font-sans placeholder:text-slate-400 shadow-xs transition-all duration-150 hover:border-slate-400 focus:border-[#047857] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#047857]/20"
                />
                @error('phone')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Password --}}
            <div class="space-y-1" x-data="{ show: false }">
                <label for="password" class="block text-sm font-medium text-slate-700">
                    Password <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        :type="show ? 'text' : 'password'"
                        required
                        autocomplete="new-password"
                        placeholder="Enter Password"
                        class="block w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3.5 py-2 pr-10 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs transition-all duration-150 hover:border-slate-400 focus:border-[#047857] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#047857]/20"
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

            {{-- Confirm Password --}}
            <div class="space-y-1" x-data="{ show: false }">
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700">
                    Confirm Password <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        :type="show ? 'text' : 'password'"
                        required
                        autocomplete="new-password"
                        placeholder="Enter Confirm Password"
                        class="block w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3.5 py-2 pr-10 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs transition-all duration-150 hover:border-slate-400 focus:border-[#047857] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#047857]/20"
                    />
                    <button
                        type="button"
                        @click="show = !show"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 transition-colors hover:text-slate-600 focus:outline-none"
                        tabindex="-1"
                        aria-label="Toggle confirm password visibility"
                    >
                        <flux:icon.eye x-show="!show" class="size-4" />
                        <flux:icon.eye-slash x-show="show" x-cloak class="size-4" />
                    </button>
                </div>
                @error('password_confirmation')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Submit --}}
            <button
                type="submit"
                class="global-button mt-2 flex w-full !h-10 !py-2.5 items-center justify-center gap-2 !rounded-lg !text-sm !font-semibold transition-transform duration-150 active:scale-[0.99]"
                data-test="register-user-button"
            >
                {{ __('Create account') }}
            </button>
        </form>

        <div class="space-x-1 text-center text-xs text-slate-600">
            <span>{{ __('Already have an account?') }}</span>
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-[#047857] hover:text-[#0d9488] hover:underline">
                {{ __('Log in') }}
            </a>
        </div>
    </div>
</x-layouts::auth>
