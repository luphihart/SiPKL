<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @php
        $toDataUri = function (?string $relPath): ?string {
            if (! $relPath) {
                return null;
            }
            $disk = \Illuminate\Support\Facades\Storage::disk('public');
            if (! $disk->exists($relPath)) {
                return null;
            }
            $binary = $disk->get($relPath);
            $mime = $disk->mimeType($relPath) ?: 'image/png';

            return 'data:'.$mime.';base64,'.base64_encode($binary);
        };

        $leftLogoUri = $toDataUri($branding['school_logo_path'] ?? null);
        $rightLogoUri = $toDataUri($branding['kop_right_logo_path'] ?? null);
    @endphp
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #0f172a; }
        .kop-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #0f172a; margin-bottom: 12px; }
        .kop-table td { border: none; vertical-align: middle; padding: 0 6px 8px 6px; }
        .kop-logo { width: 12%; text-align: center; }
        .kop-logo img { max-height: 52px; max-width: 64px; width: auto; height: auto; }
        .kop-center { text-align: center; }
        .school { font-size: 13pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.3px; }
        .addr { font-size: 8pt; color: #475569; margin-top: 2px; }
        .doc-title { text-align: center; font-size: 10.5pt; font-weight: bold; margin: 0 0 10px 0; text-transform: uppercase; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; font-size: 8pt; }
        table.data th { background-color: #f1f5f9; font-weight: bold; color: #0f172a; }
        .footer { margin-top: 18px; font-size: 8pt; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <table class="kop-table">
        <tr>
            <td class="kop-logo">
                @if($leftLogoUri)
                    <img src="{{ $leftLogoUri }}" alt="Logo Sekolah">
                @endif
            </td>
            <td class="kop-center">
                <div class="school">{{ $branding['school_name'] }}</div>
                <div class="addr">
                    {{ $branding['school_address'] }}
                    @if(!empty($branding['school_phone'])) &middot; Telp: {{ $branding['school_phone'] }} @endif
                    @if(!empty($branding['school_website'])) &middot; {{ $branding['school_website'] }} @endif
                </div>
            </td>
            <td class="kop-logo">
                @if($rightLogoUri)
                    <img src="{{ $rightLogoUri }}" alt="Logo Kanan">
                @endif
            </td>
        </tr>
    </table>

    <div class="doc-title">LAPORAN PRESENSI PKL &mdash; {{ strtoupper($periodTitle) }}</div>

    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th>Kelas</th>
                <th>Perusahaan</th>
                <th>Status</th>
                <th>Masuk</th>
                <th>Pulang</th>
                <th>Telat (m)</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendances as $att)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $att->attendance_date->format('d/m/Y') }}</td>
                    <td>{{ $att->student->studentProfile?->nis ?? '-' }}</td>
                    <td>{{ $att->student->name }}</td>
                    <td>{{ $att->student->studentProfile?->schoolClass?->name ?? '-' }}</td>
                    <td>{{ $att->placement?->company?->name ?? '-' }}</td>
                    <td>
                        {{ $att->status->label() }}
                        @if($att->shift_name_snapshot)
                            <br><span style="font-size: 7pt; color: #475569;">({{ $att->shift_name_snapshot }})</span>
                        @endif
                    </td>
                    <td>{{ $att->check_in_at?->format('H:i') ?? '-' }}</td>
                    <td>{{ $att->check_out_at?->format('H:i') ?? '-' }}</td>
                    <td>{{ $att->late_minutes }}</td>
                    <td>{{ $att->correction_reason ?? ($att->is_manual ? 'Manual' : '-') }}</td>
                </tr>
            @empty
                <tr><td colspan="11" style="text-align: center; padding: 14px;">Tidak ada data presensi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Dicetak melalui {{ $branding['app_name'] }} pada {{ now()->translatedFormat('d M Y, H:i') }} WIB</div>
</body>
</html>
