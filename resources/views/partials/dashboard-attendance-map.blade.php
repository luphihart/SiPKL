@php
    $points = $mapData['points'];
    $companies = $mapData['companies'];
@endphp

<div class="surface-card rounded-2xl p-5 sm:p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="font-display text-base font-bold text-slate-900">Peta Lokasi Presensi</h3>
            <span class="rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-semibold text-brand">
                {{ $mapData['scope_label'] }}
            </span>
            @if($mapData['is_fallback_latest'] && $points->isNotEmpty())
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                    Terbaru
                </span>
            @endif
        </div>

        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
            <input type="date" name="map_date" value="{{ $mapData['selected_date'] ?? '' }}"
                   onchange="this.form.submit()"
                   class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-900">
            @if($mapData['selected_date'])
                <a href="{{ route('dashboard') }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        {{-- Interactive Map --}}
        <div class="lg:col-span-8">
            <div id="dashboard-attendance-map"
                 class="h-80 sm:h-96 w-full rounded-2xl border border-slate-200/90 overflow-hidden bg-slate-100 z-0"></div>
        </div>

        {{-- Clickable Student List --}}
        <div class="lg:col-span-4 flex flex-col">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">
                Daftar Siswa ({{ $points->count() }})
            </div>
            <div class="space-y-2 overflow-y-auto max-h-80 sm:max-h-[360px] pr-1">
                @forelse($points as $idx => $pt)
                    <div onclick="window.focusAttendanceMarker && window.focusAttendanceMarker({{ $idx }})"
                         class="cursor-pointer rounded-xl border border-slate-200/80 bg-slate-50/60 px-3.5 py-2.5 hover:border-brand/40 hover:bg-white transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="truncate text-sm font-bold text-slate-900">{{ $pt['student_name'] }}</span>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold {{ $pt['status_badge'] }}">
                                {{ $pt['status_label'] }}
                            </span>
                        </div>
                        <div class="mt-0.5 truncate text-xs text-slate-500">
                            {{ $pt['company_name'] }}
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 p-6 text-center text-xs text-slate-500">
                        Belum ada data lokasi presensi GPS{{ $mapData['selected_date'] ? ' pada tanggal ini' : '' }}.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<style>
    .sipkl-pin {
        width: 16px;
        height: 16px;
        border-radius: 9999px;
        border: 3px solid #ffffff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.35);
    }
    .leaflet-popup-content-wrapper {
        border-radius: 14px;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    }
</style>
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    (function () {
        const container = document.getElementById('dashboard-attendance-map');
        if (!container || typeof L === 'undefined') return;

        const points = @json($points);
        const companies = @json($companies);

        const defaultCenter = points.length > 0
            ? [points[0].lat, points[0].lng]
            : (companies.length > 0 ? [companies[0].lat, companies[0].lng] : [-6.2088, 106.8218]);

        const map = L.map(container, { scrollWheelZoom: false }).setView(defaultCenter, points.length > 0 ? 15 : 12);

        const osmLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: 'Tiles &copy; Esri'
        });

        L.control.layers({
            'Peta Jalan': osmLayer,
            'Satelit': satelliteLayer
        }, null, { position: 'topright' }).addTo(map);

        const escapeHtml = (str) => String(str ?? '').replace(/[&<>"']/g, (m) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[m]));

        const bounds = [];

        // Gambar area geofence perusahaan
        companies.forEach((c) => {
            L.circle([c.lat, c.lng], {
                radius: c.radius || 100,
                color: '#2563eb',
                weight: 1.5,
                dashArray: '5 5',
                fillColor: '#3b82f6',
                fillOpacity: 0.08
            }).addTo(map).bindTooltip(escapeHtml(c.name) + ' (Radius ' + escapeHtml(c.radius) + 'm)', { sticky: true });
            bounds.push([c.lat, c.lng]);
        });

        const markers = [];

        points.forEach((pt) => {
            const color = pt.status_value === 'late' ? '#f59e0b' : '#10b981';
            const icon = L.divIcon({
                className: '',
                html: `<div class="sipkl-pin" style="background:${color};"></div>`,
                iconSize: [16, 16],
                iconAnchor: [8, 8],
                popupAnchor: [0, -10]
            });

            let linksHtml = `<a href="https://www.google.com/maps?q=${pt.lat},${pt.lng}" target="_blank" rel="noopener" style="color:#2563eb;font-weight:600;text-decoration:none;">Buka Google Maps</a>`;
            if (pt.photo_in_url) {
                linksHtml += ` &middot; <a href="${escapeHtml(pt.photo_in_url)}" target="_blank" style="color:#2563eb;font-weight:600;text-decoration:none;">Selfie Masuk</a>`;
            }

            const popupHtml = `
                <div style="min-width:210px;font-size:12px;line-height:1.45;color:#334155;">
                    <div style="font-weight:700;font-size:13px;color:#0f172a;">${escapeHtml(pt.student_name)}</div>
                    <div style="color:#64748b;margin-bottom:6px;">${escapeHtml(pt.student_class)} &middot; ${escapeHtml(pt.company_name)}</div>
                    <div><strong>Tanggal:</strong> ${escapeHtml(pt.date_label)} (${escapeHtml(pt.status_label)})</div>
                    <div><strong>Jam:</strong> ${escapeHtml(pt.check_in_time)} – ${escapeHtml(pt.check_out_time)} WIB</div>
                    <div><strong>Koordinat:</strong> <span style="font-family:monospace;">${pt.lat.toFixed(6)}, ${pt.lng.toFixed(6)}</span></div>
                    ${pt.distance_m !== null ? `<div><strong>Jarak / GPS:</strong> ${pt.distance_m} m / ${pt.accuracy ?? '-'} m</div>` : ''}
                    <div style="margin-top:6px;padding-top:6px;border-top:1px solid #e2e8f0;">${linksHtml}</div>
                </div>
            `;

            const marker = L.marker([pt.lat, pt.lng], { icon }).addTo(map).bindPopup(popupHtml);
            markers.push(marker);
            bounds.push([pt.lat, pt.lng]);
        });

        if (bounds.length > 1) {
            map.fitBounds(bounds, { padding: [36, 36], maxZoom: 16 });
        } else if (bounds.length === 1) {
            map.setView(bounds[0], 16);
        }

        window.focusAttendanceMarker = function (index) {
            const m = markers[index];
            if (!m) return;
            map.flyTo(m.getLatLng(), 17, { duration: 0.6 });
            m.openPopup();
        };
    })();
</script>
@endpush
