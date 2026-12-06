<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] #[Title('Profile Settings')] class extends Component
{
    use ProfileValidationRules, WithFileUploads;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public string $geo_location = '';

    public $avatarUpload = null;

    public bool $removeExistingAvatar = false;

    public function mount(): void
    {
        $this->authorize('Settings-Profile');
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';
        $this->address = $user->address ?? '';
        $this->geo_location = $user->geo_location ?? '';
    }

    public function removeAvatar(): void
    {
        $this->avatarUpload = null;
        $this->removeExistingAvatar = true;
        $this->resetValidation('avatarUpload');
    }

    public function updateProfileInformation(): void
    {
        $this->authorize('Settings-Profile');
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate([
            ...$this->profileRules($user->id),
            'phone' => ['nullable', 'string', 'regex:/^0\d{9}$/', Rule::unique('users', 'phone')->ignore($user->id)],
            'address' => ['nullable', 'string', 'max:500'],
            'geo_location' => ['nullable', 'string', 'max:255'],
            'avatarUpload' => ['nullable', 'image', 'max:2048'],
        ], [
            'phone.regex' => 'The mobile number must start with 0 and contain exactly 10 digits (e.g. 0771234567).',
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
            'address' => $validated['address'] ?: null,
            'geo_location' => $validated['geo_location'] ?: null,
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($this->avatarUpload) {
            $dir = public_path('images/avatars');
            File::ensureDirectoryExists($dir);

            $ext = $this->avatarUpload->getClientOriginalExtension() ?: 'png';
            $filename = 'user-'.$user->id.'-'.time().'.'.$ext;
            File::copy($this->avatarUpload->getRealPath(), $dir.DIRECTORY_SEPARATOR.$filename);

            if ($user->avatar && str_starts_with($user->avatar, 'images/avatars/') && File::exists(public_path($user->avatar))) {
                File::delete(public_path($user->avatar));
            }

            $user->avatar = 'images/avatars/'.$filename;
            $this->avatarUpload = null;
            $this->removeExistingAvatar = false;
        } elseif ($this->removeExistingAvatar) {
            if ($user->avatar && str_starts_with($user->avatar, 'images/avatars/') && File::exists(public_path($user->avatar))) {
                File::delete(public_path($user->avatar));
            }

            $user->avatar = null;
            $this->removeExistingAvatar = false;
        }

        $user->save();

        session()->flash('swal_success', [
            'title' => 'Saved!',
            'text' => 'Profile updated successfully.',
            'timer' => 2500,
        ]);

        $this->redirectRoute('profile.edit');
    }
};
?>

<section class="w-full">
    <x-pages::settings.layout :heading="__('Profile Information')" :subheading="__('Update your profile picture, personal details, and account email address')">
        <form wire:submit="updateProfileInformation" class="space-y-6">
            {{-- Profile Picture Upload (TEmplate2 Style) --}}
            <div class="space-y-2">
                <label class="block text-sm font-medium text-zinc-700">Profile Picture</label>

                <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
                    <div class="relative shrink-0">
                        @if ($avatarUpload)
                            <img
                                src="{{ $avatarUpload->temporaryUrl() }}"
                                alt="Profile preview"
                                class="size-16 rounded-full border border-emerald-200 bg-white object-cover shadow-xs"
                            />
                        @elseif (! $removeExistingAvatar && auth()->user()->avatarUrl())
                            <img
                                src="{{ auth()->user()->avatarUrl() }}"
                                alt="{{ auth()->user()->name }}"
                                class="size-16 rounded-full border border-zinc-200 bg-white object-cover shadow-xs"
                            />
                        @else
                            <div class="flex size-16 items-center justify-center rounded-full border border-emerald-200 bg-emerald-50 text-xl font-bold text-[#047857]">
                                {{ auth()->user()->initials() }}
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <label class="global-button inline-flex h-8 cursor-pointer items-center gap-1.5 px-3 text-xs font-bold">
                            <flux:icon.photo class="size-3.5" />
                            <span>{{ auth()->user()->avatarUrl() || $avatarUpload ? 'Change Photo' : 'Upload Photo' }}</span>
                            <input
                                type="file"
                                wire:key="avatar-upload-{{ $avatarUpload ? '1' : '0' }}"
                                wire:model="avatarUpload"
                                accept="image/*"
                                class="hidden"
                            />
                        </label>

                        @if ($avatarUpload || (! $removeExistingAvatar && auth()->user()->avatarUrl()))
                            <button
                                type="button"
                                wire:click="removeAvatar"
                                class="btn-gradient-danger inline-flex h-8 items-center gap-1 px-3 text-xs font-semibold"
                            >
                                <flux:icon.x-mark class="size-3.5" />
                                <span>Remove</span>
                            </button>
                        @endif
                    </div>
                </div>
                <flux:error name="avatarUpload" />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Full Name <span class="text-rose-500">*</span></flux:label>
                    <flux:input wire:model="name" placeholder="Enter Full Name" required autocomplete="name" />
                    <flux:error name="name" />
                </flux:field>

                <flux:field>
                    <flux:label>Email Address <span class="text-rose-500">*</span></flux:label>
                    <flux:input type="email" wire:model="email" placeholder="Enter Email Address" required autocomplete="email" />
                    <flux:error name="email" />
                </flux:field>

                <flux:field>
                    <flux:label>Mobile Number</flux:label>
                    <flux:input
                        wire:model="phone"
                        placeholder="Enter Mobile Number"
                        maxlength="10"
                        inputmode="numeric"
                        x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 10)"
                    />
                    <flux:error name="phone" />
                </flux:field>

                <flux:field>
                    <flux:label>Address <span class="text-zinc-400">(Optional)</span></flux:label>
                    <flux:input wire:model="address" placeholder="Enter Street / City Address" />
                    <flux:error name="address" />
                </flux:field>

                <div
                    class="sm:col-span-2"
                    x-data="{
                        locating: false,
                        geoError: '',
                        async fetchLocation() {
                            this.geoError = '';
                            if (!navigator.geolocation) { this.geoError = 'Geolocation not supported.'; return; }
                            this.locating = true;
                            navigator.geolocation.getCurrentPosition(
                                async (pos) => {
                                    const lat = pos.coords.latitude.toFixed(5);
                                    const lon = pos.coords.longitude.toFixed(5);
                                    let resolved = `${lat}, ${lon}`;
                                    try {
                                        const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lon}`);
                                        if (res.ok) {
                                            const d = await res.json();
                                            const a = d.address || {};
                                            const parts = [a.suburb || a.neighbourhood || a.village || a.town, a.city || a.county].filter(Boolean);
                                            if (parts.length > 0) resolved = `${[...new Set(parts)].join(', ')} (${lat}, ${lon})`;
                                        }
                                    } catch (e) {}
                                    $wire.set('geo_location', resolved);
                                    this.locating = false;
                                },
                                () => { this.locating = false; this.geoError = 'Unable to fetch GPS location.'; },
                                { enableHighAccuracy: true, timeout: 10000 }
                            );
                        }
                    }"
                >
                    <flux:field>
                        <div class="flex items-center justify-between gap-2">
                            <flux:label>GPS Geo-Location <span class="text-zinc-400">(Optional)</span></flux:label>
                            <button type="button" @click="fetchLocation()" :disabled="locating" class="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-[#047857] hover:bg-emerald-100">
                                <flux:icon.map-pin class="size-3.5" />
                                <span x-text="locating ? 'Fetching GPS...' : 'Fetch Current Location'"></span>
                            </button>
                        </div>
                        <flux:input wire:model="geo_location" placeholder="Enter GPS Geo-Location or click Fetch Current Location" />
                        <flux:error name="geo_location" />
                        <p x-show="geoError" x-cloak x-text="geoError" class="mt-1 text-[11px] text-rose-600"></p>
                    </flux:field>
                </div>
            </div>

            {{-- Fixed Bottom Action Bar --}}
            <div
                class="no-print fixed right-0 bottom-[28px] left-0 z-40 border-t border-zinc-200 bg-white/95 px-6 py-1.5 shadow-md backdrop-blur-md lg:left-64"
                x-data="{
                    get missing() {
                        const m = [];
                        if (!($wire.name || '').trim()) m.push('Full Name');
                        if (!($wire.email || '').trim()) m.push('Email');
                        if (($wire.phone || '').trim() !== '' && !/^0\d{9}$/.test(($wire.phone || '').trim())) m.push('Valid 10-digit Mobile');
                        return m;
                    },
                    get isReady() {
                        return this.missing.length === 0;
                    }
                }"
            >
                <div class="flex items-center justify-between gap-3">
                    <span
                        class="rounded-full px-2.5 py-0.5 text-xs font-semibold transition-colors"
                        :class="isReady ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700'"
                        x-text="isReady ? 'All Ready!' : 'Missing: ' + missing.join(', ')"
                    ></span>

                    <button
                        type="submit"
                        :disabled="!isReady"
                        :class="isReady ? 'global-button h-8 gap-1.5 px-4 text-[13px] font-bold' : 'inline-flex h-8 cursor-not-allowed items-center gap-1.5 rounded-md bg-zinc-200 px-4 text-[13px] font-bold text-zinc-500 opacity-70'"
                        data-test="update-profile-button"
                    >
                        <flux:icon.check class="size-4" />
                        <span>Save Changes</span>
                    </button>
                </div>
            </div>
        </form>

        <div class="mt-8 border-t border-zinc-200 pt-6">
            <livewire:pages::settings.delete-user-form />
        </div>
    </x-pages::settings.layout>
</section>
