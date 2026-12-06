<?php

use App\Concerns\PasswordValidationRules;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.member')] #[Title('Account Security')] class extends Component
{
    use PasswordValidationRules;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    #[Locked]
    public bool $canManageTwoFactor = false;

    #[Locked]
    public bool $twoFactorEnabled = false;

    #[Locked]
    public bool $requiresConfirmation = false;

    #[Locked]
    public bool $canManagePasskeys = false;

    public Collection $passkeys;

    public bool $showDeleteModal = false;

    public ?int $passkeyToDelete = null;

    public function mount(): void
    {
        $this->authorize('Portal-Profile');

        $this->canManageTwoFactor = Features::canManageTwoFactorAuthentication();

        if ($this->canManageTwoFactor) {
            $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
            $this->twoFactorEnabled = Auth::user()->hasEnabledTwoFactorAuthentication();
        }

        $this->canManagePasskeys = Features::canManagePasskeys();
        $this->loadPasskeys();
    }

    public function updatePassword(): void
    {
        $this->authorize('Portal-Profile');

        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => $validated['password'],
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('swal:success', [
            'title' => 'Password Updated!',
            'text' => 'Your password has been changed successfully.',
            'timer' => 2500,
        ]);
    }

    #[On('two-factor-enabled')]
    public function onTwoFactorEnabled(): void
    {
        $this->authorize('Portal-Profile');
        $this->twoFactorEnabled = true;
    }

    public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $this->authorize('Portal-Profile');

        $disableTwoFactorAuthentication(Auth::user());
        $this->twoFactorEnabled = false;

        $this->dispatch('swal:success', [
            'title' => '2FA Disabled',
            'text' => 'Two-factor authentication has been disabled for your account.',
            'timer' => 2500,
        ]);
    }

    #[On('passkey-registered')]
    public function loadPasskeys(): void
    {
        $this->passkeys = $this->canManagePasskeys
            ? Auth::user()->passkeys()->latest()->get()
            : collect();
    }

    public function confirmDelete(int $passkeyId): void
    {
        $this->authorize('Portal-Profile');

        $this->passkeyToDelete = $passkeyId;
        $this->showDeleteModal = true;
    }

    public function deletePasskey(DeletePasskey $deletePasskey): void
    {
        $this->authorize('Portal-Profile');

        if ($this->passkeyToDelete) {
            $passkey = Auth::user()->passkeys()->find($this->passkeyToDelete);

            if ($passkey) {
                $deletePasskey($passkey);
                $this->loadPasskeys();
            }
        }

        $this->closeDeleteModal();
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->passkeyToDelete = null;
    }
};
?>

<div class="portal-security flex flex-col gap-4 pb-16">
    <div class="flex items-center justify-between rounded-xl border border-zinc-200 bg-white px-4 py-3 shadow-xs">
        <div>
            <h1 class="text-sm font-semibold text-zinc-900 sm:text-[15px]">Account Security</h1>
            <p class="text-[11px] font-medium text-teal-700">Manage your password, two-factor authentication, and passkeys</p>
        </div>
        <a
            href="{{ route('portal.profile') }}"
            wire:navigate
            class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-50"
        >
            <flux:icon.user class="size-3.5 text-teal-700" />
            Profile Settings
        </a>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        {{-- Password Update Card --}}
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs">
            <div class="mb-4 flex items-center gap-2.5">
                <div class="flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-[#047857]">
                    <flux:icon.key class="size-4" />
                </div>
                <div>
                    <h2 class="text-sm font-bold text-zinc-900">Update Password</h2>
                    <p class="text-xs text-zinc-500">Use a strong, unique password to keep your account safe.</p>
                </div>
            </div>

            <form wire:submit="updatePassword" class="space-y-4">
                <div>
                    <flux:input
                        wire:model="current_password"
                        label="Current Password"
                        type="password"
                        required
                        autocomplete="current-password"
                        viewable
                    />
                </div>

                <div>
                    <flux:input
                        wire:model="password"
                        label="New Password"
                        type="password"
                        required
                        autocomplete="new-password"
                        viewable
                    />
                </div>

                <div>
                    <flux:input
                        wire:model="password_confirmation"
                        label="Confirm New Password"
                        type="password"
                        required
                        autocomplete="new-password"
                        viewable
                    />
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="submit"
                        class="global-button inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold"
                    >
                        <flux:icon.check class="size-4" />
                        Update Password
                    </button>
                </div>
            </form>
        </div>

        {{-- Two-Factor Authentication Card --}}
        @if ($canManageTwoFactor)
            <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="flex size-9 items-center justify-center rounded-lg bg-teal-50 text-teal-700">
                            <flux:icon.shield-check class="size-4" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-zinc-900">Two-Factor Authentication</h2>
                            <p class="text-xs text-zinc-500">Add an extra layer of security with an authenticator app.</p>
                        </div>
                    </div>

                    @if ($twoFactorEnabled)
                        <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                            <span class="size-1.5 rounded-full bg-emerald-500"></span>
                            Enabled
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-[11px] font-semibold text-zinc-600">
                            Disabled
                        </span>
                    @endif
                </div>

                @if ($twoFactorEnabled)
                    <div class="space-y-4">
                        <p class="text-xs leading-relaxed text-zinc-600">
                            With two-factor authentication enabled, you will be prompted for a secure, random 6-digit PIN from your TOTP-supported authenticator app during login.
                        </p>

                        <livewire:pages::settings.two-factor.recovery-codes :$requiresConfirmation />

                        <div class="flex justify-end pt-1">
                            <flux:button
                                variant="danger"
                                icon="shield-exclamation"
                                icon:variant="outline"
                                wire:click="disable"
                            >
                                Disable 2FA
                            </flux:button>
                        </div>
                    </div>
                @else
                    <div class="space-y-4">
                        <p class="text-xs leading-relaxed text-zinc-600">
                            When you enable two-factor authentication, you will be prompted for a secure PIN during login. This PIN can be retrieved from a TOTP-supported application on your phone.
                        </p>

                        <div class="flex justify-start pt-1">
                            <flux:button
                                variant="primary"
                                icon="shield-check"
                                icon:variant="outline"
                                wire:click="$dispatch('start-two-factor-setup')"
                            >
                                Enable 2FA
                            </flux:button>
                        </div>
                    </div>
                @endif

                <livewire:pages::settings.two-factor-setup-modal :requires-confirmation="$requiresConfirmation" />
            </div>
        @endif
    </div>

    {{-- Passkeys Card --}}
    @if ($canManagePasskeys)
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-[#047857]">
                        <flux:icon.finger-print class="size-4" />
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-zinc-900">Passkeys</h2>
                        <p class="text-xs text-zinc-500">Sign in quickly and securely using your device's biometrics or security key.</p>
                    </div>
                </div>

                <x-passkey-registration />
            </div>

            @if ($passkeys->isEmpty())
                <div class="rounded-xl border border-dashed border-zinc-200 bg-zinc-50/70 px-4 py-6 text-center">
                    <flux:icon.key class="mx-auto size-7 text-zinc-400" />
                    <p class="mt-2 text-xs font-semibold text-zinc-700">No passkeys registered yet</p>
                    <p class="mt-0.5 text-[11px] text-zinc-500">Add a passkey to sign in with Touch ID, Face ID, Windows Hello, or a hardware key.</p>
                </div>
            @else
                <div class="space-y-2">
                    @foreach ($passkeys as $passkey)
                        <div wire:key="portal-passkey-{{ $passkey->id }}" class="flex items-center justify-between rounded-xl border border-zinc-200 bg-zinc-50/40 px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-[#047857]">
                                    <flux:icon.key class="size-4" />
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-zinc-900">{{ $passkey->name }}</p>
                                    <p class="text-[11px] text-zinc-500">
                                        @if ($passkey->last_used_at)
                                            Last used {{ $passkey->last_used_at->diffForHumans() }}
                                        @else
                                            Never used
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <flux:button
                                variant="danger"
                                size="sm"
                                wire:click="confirmDelete({{ $passkey->id }})"
                            >
                                Delete
                            </flux:button>
                        </div>
                    @endforeach
                </div>
            @endif

            <flux:modal name="delete-passkey-modal" :show="$errors->isNotEmpty() || $showDeleteModal" focusable class="max-w-lg" wire:model="showDeleteModal">
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">Delete passkey?</flux:heading>
                        <flux:subheading>
                            Once deleted, you will no longer be able to use this passkey to sign in to your account.
                        </flux:subheading>
                    </div>

                    <div class="flex justify-end gap-2">
                        <flux:button variant="filled" wire:click="closeDeleteModal">Cancel</flux:button>
                        <flux:button variant="danger" wire:click="deletePasskey">Delete passkey</flux:button>
                    </div>
                </div>
            </flux:modal>
        </div>
    @endif
</div>
