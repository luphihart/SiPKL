<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #0f172a; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .school { font-size: 13pt; font-weight: bold; text-transform: uppercase; }
        .addr { font-size: 8pt; color: #475569; margin-top: 2px; }
        .title { font-size: 11pt; font-weight: bold; margin-top: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; font-size: 8pt; }
        th { background-color: #f1f5f9; font-weight: bold; }
        .footer { margin-top: 18px; font-size: 8pt; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="school">{{ $branding['school_name'] }}</div>
        <div class="addr">{{ $branding['school_address'] }} &middot; Telp: {{ $branding['school_phone'] }}</div>
        <div class="title">LAPORAN PRESENSI PKL &mdash; {{ strtoupper($periodTitle) }}</div>
    </div>

    <table>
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
