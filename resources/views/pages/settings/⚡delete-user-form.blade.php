<?php

use Livewire\Component;

new class extends Component {}; ?>

<section class="mt-10 space-y-6">
    <div class="relative mb-5">
        <flux:heading>{{ __('Delete account') }}</flux:heading>
        <flux:subheading>{{ __('Delete your account and all of its resources') }}</flux:subheading>
    </div>

    <flux:modal.trigger name="confirm-user-deletion">
        <button type="button" class="btn-gradient-danger inline-flex h-8 items-center gap-1.5 px-4 text-xs font-bold shadow-xs" data-test="delete-user-button">
            <flux:icon.trash class="size-3.5" />
            <span>{{ __('Delete account') }}</span>
        </button>
    </flux:modal.trigger>

    <livewire:pages::settings.delete-user-modal />
</section>
