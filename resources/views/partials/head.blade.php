@php
    $appSystemName = \App\Models\SystemSetting::getValue('system_name', config('app.name', 'FindIt'));
    $appFaviconPath = \App\Models\SystemSetting::getValue('favicon_path', 'favicon.png');
@endphp
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.$appSystemName : $appSystemName }}
</title>

<link rel="icon" href="{{ asset($appFaviconPath) }}" sizes="any">
<link rel="shortcut icon" href="{{ asset($appFaviconPath) }}">
<link rel="apple-touch-icon" href="{{ asset($appFaviconPath) }}">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
<script>
    try {
        localStorage.setItem('flux.appearance', 'light');
        document.documentElement.classList.remove('dark');
    } catch (e) {}
</script>
@fluxAppearance
<script>
    document.documentElement.classList.remove('dark');
    document.addEventListener('livewire:navigated', () => {
        document.documentElement.classList.remove('dark');
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.addEventListener('livewire:init', () => {
        Livewire.on('swal:success', (data) => {
            const payload = Array.isArray(data) ? data[0] : data;
            Swal.fire({
                title: payload?.title ?? 'Success!',
                text: payload?.text ?? '',
                icon: 'success',
                confirmButtonText: 'OK',
                timer: Math.max(payload?.timer ?? 3200, 3200),
                timerProgressBar: true,
                showConfirmButton: payload?.timer ? false : true,
            });
        });

        Livewire.on('swal:error', (data) => {
            const payload = Array.isArray(data) ? data[0] : data;
            Swal.fire({
                title: payload?.title ?? 'Error!',
                text: payload?.text ?? 'Something went wrong.',
                icon: 'error',
                confirmButtonText: 'OK',
            });
        });

        @if (session('swal_success'))
            const flashPayload = @json(session('swal_success'));
            Swal.fire({
                title: flashPayload?.title ?? 'Success!',
                text: flashPayload?.text ?? '',
                icon: 'success',
                confirmButtonText: 'OK',
                timer: Math.max(flashPayload?.timer ?? 3200, 3200),
                timerProgressBar: true,
                showConfirmButton: flashPayload?.timer ? false : true,
            });
        @endif
    });

    window.confirmDeleteAction = function (componentId, method, id, title = 'Are you sure?', text = "You won't be able to revert this!") {
        Swal.fire({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Delete it!',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Deleting...',
                    html: '<div class="flex flex-col items-center justify-center pt-3 pb-1"><div class="system-loader-sm"></div><p class="text-xs font-semibold uppercase tracking-wider mt-3">Please wait...</p></div>',
                    showConfirmButton: false,
                    allowOutsideClick: false,
                });

                const lw = Livewire.find(componentId);
                if (lw) {
                    lw.call(method, id).then(() => {
                        if (Swal.isVisible() && Swal.getTitle()?.textContent === 'Deleting...') {
                            Swal.close();
                        }
                    });
                }
            }
        });
    };

    window.confirmBulkDeleteAction = function (componentId, method, countOrIds, label = 'items') {
        const ids = Array.isArray(countOrIds) ? countOrIds : null;
        const count = ids ? ids.length : countOrIds;
        if (count <= 0) return;

        Swal.fire({
            title: 'Delete Selected?',
            text: `Are you sure you want to delete ${count} selected ${label}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Delete Selected!',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Deleting...',
                    html: '<div class="flex flex-col items-center justify-center pt-3 pb-1"><div class="system-loader-sm"></div><p class="text-xs font-semibold uppercase tracking-wider mt-3">Please wait...</p></div>',
                    showConfirmButton: false,
                    allowOutsideClick: false,
                });

                const lw = Livewire.find(componentId);
                if (lw) {
                    const callPromise = ids ? lw.call(method, ids) : lw.call(method);
                    callPromise.then(() => {
                        if (Swal.isVisible() && Swal.getTitle()?.textContent === 'Deleting...') {
                            Swal.close();
                        }
                    });
                }
            }
        });
    };
</script>
