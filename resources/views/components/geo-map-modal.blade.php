<div
    x-data="{
        open: false,
        title: 'GPS Geo-Location',
        locationText: '',
        embedUrl: '',
        externalUrl: '',
        coordsLabel: '',
        openModal(detail) {
            const raw = (detail?.location || '').trim();
            if (!raw) return;

            this.title = detail?.title || 'GPS Geo-Location';
            this.locationText = raw;

            const match = raw.match(/(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)/);
            if (match) {
                const lat = parseFloat(match[1]);
                const lng = parseFloat(match[2]);
                const pad = 0.008;
                const bbox = `${(lng - pad).toFixed(5)},${(lat - pad).toFixed(5)},${(lng + pad).toFixed(5)},${(lat + pad).toFixed(5)}`;
                this.embedUrl = `https://www.openstreetmap.org/export/embed.html?bbox=${bbox}&layer=mapnik&marker=${lat},${lng}`;
                this.externalUrl = `https://www.google.com/maps?q=${lat},${lng}`;
                this.coordsLabel = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
            } else {
                const q = encodeURIComponent(raw);
                this.embedUrl = `https://maps.google.com/maps?q=${q}&z=15&output=embed`;
                this.externalUrl = `https://www.google.com/maps/search/?api=1&query=${q}`;
                this.coordsLabel = raw;
            }

            this.open = true;
        },
        closeModal() {
            this.open = false;
            this.embedUrl = '';
        }
    }"
    @open-geo-map.window="openModal($event.detail)"
    @keydown.escape.window="if (open) closeModal()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/60 p-4 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
>
    <div
        @click.outside="closeModal()"
        class="w-full max-w-2xl overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-2xl"
    >
        <div class="flex items-start justify-between gap-3 border-b border-zinc-200 bg-zinc-50/80 px-5 py-3.5">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#047857]">
                    <flux:icon.map-pin class="size-4" />
                </div>
                <div class="min-w-0">
                    <h3 class="truncate text-sm font-bold text-zinc-900" x-text="title"></h3>
                    <p class="truncate text-xs font-medium text-teal-700" x-text="locationText"></p>
                </div>
            </div>

            <button
                type="button"
                @click="closeModal()"
                class="rounded-lg p-1 text-zinc-400 transition hover:bg-zinc-200/70 hover:text-zinc-700"
                aria-label="Close map"
            >
                <flux:icon.x-mark class="size-5" />
            </button>
        </div>

        <div class="bg-zinc-100">
            <template x-if="embedUrl">
                <iframe
                    :src="embedUrl"
                    class="h-[280px] w-full border-0 sm:h-[380px]"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                ></iframe>
            </template>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-200 bg-white px-5 py-3">
            <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-mono text-[11px] font-semibold text-[#047857]" x-text="coordsLabel"></span>

            <div class="flex items-center gap-2">
                <a
                    :href="externalUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="global-button inline-flex h-8 items-center gap-1.5 px-3 text-xs font-bold"
                >
                    <flux:icon.arrow-top-right-on-square class="size-3.5" />
                    <span>Open in Google Maps</span>
                </a>
            </div>
        </div>
    </div>
</div>
