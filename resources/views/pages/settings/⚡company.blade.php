<?php

use App\Models\SystemSetting;
use Illuminate\Support\Facades\File;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] #[Title('Company & System Settings')] class extends Component
{
    use WithFileUploads;

    public string $system_name = '';

    public string $footer_text = '';

    public $logoWideUpload = null;

    public $logoSquareUpload = null;

    public $faviconUpload = null;

    public string $currentLogoWide = '';

    public string $currentLogoSquare = '';

    public string $currentFavicon = '';

    public function mount(): void
    {
        $this->authorize('Settings-Company');

        $this->system_name = SystemSetting::getValue('system_name', config('app.name', 'FindIt')) ?? 'FindIt';
        $this->footer_text = SystemSetting::getValue('footer_text', 'Sri Lanka Lost & Found System') ?? 'Sri Lanka Lost & Found System';
        $this->currentLogoWide = SystemSetting::getValue('logo_wide_path', 'images/logo-wide.png') ?? 'images/logo-wide.png';
        $this->currentLogoSquare = SystemSetting::getValue('logo_square_path', 'images/logo-square.png') ?? 'images/logo-square.png';
        $this->currentFavicon = SystemSetting::getValue('favicon_path', 'favicon.png') ?? 'favicon.png';
    }

    public function save(): void
    {
        $this->authorize('Settings-Company');

        $validated = $this->validate([
            'system_name' => ['required', 'string', 'max:100'],
            'footer_text' => ['required', 'string', 'max:255'],
            'logoWideUpload' => ['nullable', 'image', 'max:4096'],
            'logoSquareUpload' => ['nullable', 'image', 'max:4096'],
            'faviconUpload' => ['nullable', 'mimes:png,ico,svg,jpg,jpeg,webp', 'max:2048'],
        ]);

        SystemSetting::setValue('system_name', $validated['system_name']);
        SystemSetting::setValue('footer_text', $validated['footer_text']);

        $brandingDir = public_path('images/branding');
        File::ensureDirectoryExists($brandingDir);

        if ($this->logoWideUpload) {
            $ext = $this->logoWideUpload->getClientOriginalExtension() ?: 'png';
            $filename = 'logo-wide-'.time().'.'.$ext;
            File::copy($this->logoWideUpload->getRealPath(), $brandingDir.DIRECTORY_SEPARATOR.$filename);
            $this->currentLogoWide = 'images/branding/'.$filename;
            SystemSetting::setValue('logo_wide_path', $this->currentLogoWide);
            $this->logoWideUpload = null;
        }

        if ($this->logoSquareUpload) {
            $ext = $this->logoSquareUpload->getClientOriginalExtension() ?: 'png';
            $filename = 'logo-square-'.time().'.'.$ext;
            File::copy($this->logoSquareUpload->getRealPath(), $brandingDir.DIRECTORY_SEPARATOR.$filename);
            $this->currentLogoSquare = 'images/branding/'.$filename;
            SystemSetting::setValue('logo_square_path', $this->currentLogoSquare);
            $this->logoSquareUpload = null;
        }

        if ($this->faviconUpload) {
            $ext = $this->faviconUpload->getClientOriginalExtension() ?: 'png';
            $filename = 'favicon-'.time().'.'.$ext;
            File::copy($this->faviconUpload->getRealPath(), $brandingDir.DIRECTORY_SEPARATOR.$filename);
            $this->currentFavicon = 'images/branding/'.$filename;
            SystemSetting::setValue('favicon_path', $this->currentFavicon);
            $this->faviconUpload = null;
        }

        session()->flash('swal_success', [
            'title' => 'Saved!',
            'text' => 'Company and system branding settings updated successfully.',
            'timer' => 2500,
        ]);

        $this->redirectRoute('settings.company');
    }
};
?>

<section class="w-full">
    <x-pages::settings.layout :heading="__('Company & System Settings')" :subheading="__('Configure system name, wide & square logos, favicon, and footer text')">
        <form wire:submit="save" class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>System Name <span class="text-rose-500">*</span></flux:label>
                    <flux:input wire:model="system_name" placeholder="Enter System Name" required />
                    <flux:error name="system_name" />
                </flux:field>

                <flux:field>
                    <flux:label>Footer Information Text <span class="text-rose-500">*</span></flux:label>
                    <flux:input wire:model="footer_text" placeholder="Enter Footer Information Text" required />
                    <flux:error name="footer_text" />
                </flux:field>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                {{-- Wide Logo --}}
                <div class="rounded-xl border border-zinc-200 bg-zinc-50/50 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wide text-zinc-700">Wide Logo</span>
                        <span class="text-[10px] font-medium text-zinc-400">Sidebar / Header</span>
                    </div>
                    <div class="flex h-20 items-center justify-center rounded-lg border border-zinc-200 bg-white p-2">
                        <img
                            src="{{ $logoWideUpload ? $logoWideUpload->temporaryUrl() : asset($currentLogoWide) }}"
                            alt="Wide Logo"
                            class="max-h-14 max-w-full object-contain"
                        />
                    </div>
                    <label class="global-button flex h-8 w-full cursor-pointer items-center justify-center gap-1.5 text-xs font-bold">
                        <flux:icon.photo class="size-3.5" />
                        <span>Upload Wide Logo</span>
                        <input type="file" wire:model="logoWideUpload" accept="image/*" class="hidden" />
                    </label>
                    <flux:error name="logoWideUpload" />
                </div>

                {{-- Square Logo --}}
                <div class="rounded-xl border border-zinc-200 bg-zinc-50/50 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wide text-zinc-700">Square Logo</span>
                        <span class="text-[10px] font-medium text-zinc-400">Collapsed Sidebar</span>
                    </div>
                    <div class="flex h-20 items-center justify-center rounded-lg border border-zinc-200 bg-white p-2">
                        <img
                            src="{{ $logoSquareUpload ? $logoSquareUpload->temporaryUrl() : asset($currentLogoSquare) }}"
                            alt="Square Logo"
                            class="h-14 w-14 object-contain"
                        />
                    </div>
                    <label class="global-button flex h-8 w-full cursor-pointer items-center justify-center gap-1.5 text-xs font-bold">
                        <flux:icon.photo class="size-3.5" />
                        <span>Upload Square Logo</span>
                        <input type="file" wire:model="logoSquareUpload" accept="image/*" class="hidden" />
                    </label>
                    <flux:error name="logoSquareUpload" />
                </div>

                {{-- Favicon --}}
                <div class="rounded-xl border border-zinc-200 bg-zinc-50/50 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wide text-zinc-700">Favicon</span>
                        <span class="text-[10px] font-medium text-zinc-400">Browser Tab</span>
                    </div>
                    <div class="flex h-20 items-center justify-center rounded-lg border border-zinc-200 bg-white p-2">
                        <img
                            src="{{ $faviconUpload ? $faviconUpload->temporaryUrl() : asset($currentFavicon) }}"
                            alt="Favicon"
                            class="h-10 w-10 object-contain"
                        />
                    </div>
                    <label class="global-button flex h-8 w-full cursor-pointer items-center justify-center gap-1.5 text-xs font-bold">
                        <flux:icon.photo class="size-3.5" />
                        <span>Upload Favicon</span>
                        <input type="file" wire:model="faviconUpload" accept=".png,.ico,.svg,.jpg,.jpeg,.webp" class="hidden" />
                    </label>
                    <flux:error name="faviconUpload" />
                </div>
            </div>

            {{-- Fixed Bottom Action Bar --}}
            <div
                class="no-print fixed right-0 bottom-[28px] left-0 z-40 border-t border-zinc-200 bg-white/95 px-6 py-1.5 shadow-md backdrop-blur-md lg:left-64"
                x-data="{
                    get missing() {
                        const m = [];
                        if (!($wire.system_name || '').trim()) m.push('System Name');
                        if (!($wire.footer_text || '').trim()) m.push('Footer Text');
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
                    >
                        <flux:icon.check class="size-4" />
                        <span>Save Changes</span>
                    </button>
                </div>
            </div>
        </form>
    </x-pages::settings.layout>
</section>
