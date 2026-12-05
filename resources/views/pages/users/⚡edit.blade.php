<?php

use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Role;

new #[Layout('layouts.app')] #[Title('Edit User')] class extends Component
{
    public User $user;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $role = 'User';

    public bool $is_active = true;

    public function mount(User $user): void
    {
        $this->authorize('Users-Edit');

        $this->user = $user;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';
        $this->is_active = (bool) $user->is_active;
        $this->role = $user->roles()->value('name') ?? 'User';
    }

    public function save(): void
    {
        $this->authorize('Users-Edit');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($this->user->id)],
            'phone' => ['nullable', 'regex:/^0\d{9}$/'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', Rule::exists(Role::class, 'name')],
            'is_active' => ['boolean'],
        ], [
            'phone.regex' => 'Mobile number must be exactly 10 digits starting with 0 (e.g. 0771234567).',
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
            'is_active' => $validated['is_active'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        $this->user->update($data);
        $this->user->syncRoles([$validated['role']]);

        $this->dispatch('swal:success', [
            'title' => 'Updated!',
            'text' => 'User details updated successfully.',
            'timer' => 2000,
        ]);

        $this->redirectRoute('users.index', navigate: true);
    }

    public function with(): array
    {
        return [
            'roles' => Role::query()->orderBy('name')->get(),
        ];
    }
};
?>

<div class="users-edit-page flex flex-1 flex-col gap-3 pb-20">
    {{-- Sticky Page Header (Template Style) --}}
    <div class="items-page-sticky-header sticky top-0 z-20 flex flex-col gap-2 border-b border-zinc-200 px-3 py-2 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="truncate text-sm font-semibold leading-tight text-zinc-900 sm:text-[15px]">Edit User</h1>
                <span class="badge-gradient-animated inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold">
                    {{ $user->name }}
                </span>
            </div>
            <p class="mt-0.5 text-[11px] font-medium leading-none text-teal-700">Update user credentials, role, and account status</p>
        </div>

        <a
            href="{{ route('users.index') }}"
            wire:navigate
            class="btn-gradient-black wiggle-on-hover h-8 gap-1.5 px-3.5 text-[13px] font-bold shadow-xs"
        >
            <flux:icon.arrow-left class="size-4" />
            <span>Back</span>
        </a>
    </div>

    {{-- Form Card (Template Style) --}}
    <form wire:submit="save" class="px-3 space-y-5">
        <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
            <div class="flex items-center gap-2 rounded-t-xl border-b border-zinc-200 bg-zinc-50/80 px-6 py-3 text-xs text-zinc-500">
                <flux:icon.user-circle class="size-4 text-[#020F22]" />
                <span class="text-sm font-semibold text-zinc-900">User Credentials &amp; Information</span>
            </div>

            <div class="p-6 space-y-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <flux:field>
                        <flux:label>Full Name <span class="text-rose-500">*</span></flux:label>
                        <flux:input wire:model="name" placeholder="Enter Full Name" required />
                        <flux:error name="name" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Email Address <span class="text-rose-500">*</span></flux:label>
                        <flux:input type="email" wire:model="email" placeholder="Enter Email Address" required />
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
                        <flux:label>Role <span class="text-rose-500">*</span></flux:label>
                        <flux:select wire:model="role">
                            @foreach ($roles as $roleOption)
                                <option value="{{ $roleOption->name }}">{{ $roleOption->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:error name="role" />
                    </flux:field>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 border-t border-zinc-100 pt-5">
                    <flux:field>
                        <flux:label>New Password (Leave blank to keep)</flux:label>
                        <flux:input type="password" wire:model="password" viewable />
                        <flux:error name="password" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Confirm New Password</flux:label>
                        <flux:input type="password" wire:model="password_confirmation" viewable />
                        <flux:error name="password_confirmation" />
                    </flux:field>

                    <div class="flex items-end pb-1.5">
                        <flux:switch wire:model="is_active" label="Account Active" />
                    </div>
                </div>
            </div>
        </div>

        {{-- Sticky Bottom Action Bar (Template Style) --}}
        <div
            class="no-print fixed right-0 bottom-[28px] left-0 z-40 border-t border-zinc-200 bg-white/95 px-6 py-1.5 shadow-md backdrop-blur-md lg:left-64"
            x-data="{
                get missing() {
                    const m = [];
                    if (!($wire.name || '').trim()) m.push('Full Name');
                    if (!($wire.email || '').trim()) m.push('Email');
                    if (!($wire.role || '').trim()) m.push('Role');
                    if (($wire.phone || '').trim() !== '' && !/^0\d{9}$/.test(($wire.phone || '').trim())) m.push('Valid 10-digit Mobile (0771234567)');
                    if (($wire.password || '') !== '' && $wire.password !== ($wire.password_confirmation || '')) m.push('Passwords must match');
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

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        :disabled="!isReady"
                        :class="isReady ? 'global-button h-8 gap-1.5 px-4 text-[13px] font-bold' : 'inline-flex h-8 cursor-not-allowed items-center gap-1.5 rounded-md bg-zinc-200 px-4 text-[13px] font-bold text-zinc-500 opacity-70'"
                    >
                        <flux:icon.check class="size-4" />
                        <span>Save Changes</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
