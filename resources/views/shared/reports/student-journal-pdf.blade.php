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
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 8.5pt; }
        .meta td { padding: 3px 4px; border: none; }
        .data { width: 100%; border-collapse: collapse; }
        .data th, .data td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; vertical-align: top; font-size: 8pt; }
        .data th { background-color: #f1f5f9; }
        .signatures { width: 100%; border-collapse: collapse; margin-top: 28px; page-break-inside: avoid; }
        .signatures td { width: 25%; text-align: center; vertical-align: top; border: none; padding: 6px; font-size: 8pt; }
        .sig-space { height: 52px; }
        .sig-name { font-weight: bold; text-decoration: underline; }
    </style>
</head>
<body>
    <div class="header">
        <div class="school">{{ $branding['school_name'] }}</div>
        <div class="addr">{{ $branding['school_address'] }} &middot; {{ $branding['school_email'] }}</div>
        <div class="title">LAPORAN JURNAL KEGIATAN HARIAN PRAKTIK KERJA LAPANGAN</div>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 18%;"><strong>Nama Siswa</strong></td>
            <td style="width: 32%;">: {{ $placement->student->name }}</td>
            <td style="width: 20%;"><strong>Perusahaan</strong></td>
            <td style="width: 30%;">: {{ $placement->company->name }}</td>
        </tr>
        <tr>
            <td><strong>NIS / Kelas</strong></td>
            <td>: {{ $placement->student->studentProfile?->nis ?? '-' }} / {{ $placement->student->studentProfile?->schoolClass?->name ?? '-' }}</td>
            <td><strong>Periode PKL</strong></td>
            <td>: {{ $placement->start_date->format('d/m/Y') }} s/d {{ $placement->end_date->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td><strong>Jurusan</strong></td>
            <td>: {{ $placement->student->studentProfile?->major?->name ?? '-' }}</td>
            <td><strong>Pembimbing</strong></td>
            <td>: {{ $placement->schoolSupervisor?->name ?? '-' }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 13%;">Tanggal</th>
                <th style="width: 22%;">Judul / Kegiatan</th>
                <th style="width: 38%;">Uraian Kegiatan & Kompetensi</th>
                <th style="width: 12%;">Status</th>
                <th style="width: 10%;">Reviewer</th>
            </tr>
        </thead>
        <tbody>
            @forelse($journals as $j)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $j->journal_date->format('d/m/Y') }}</td>
                    <td><strong>{{ $j->title }}</strong></td>
                    <td>
                        {{ $j->activity_description }}
                        @if($j->competencies_learned)
                            <br><em>Kompetensi: {{ $j->competencies_learned }}</em>
                        @endif
                    </td>
                    <td>{{ $j->status->label() }}</td>
                    <td>{{ $j->reviewer?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align: center; padding: 14px;">Belum ada entri jurnal harian.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- Blok Tanda Tangan --}}
    <table class="signatures">
        <tr>
            <td>
                Peserta PKL,
                <div class="sig-space"></div>
                <div class="sig-name">{{ $placement->student->name }}</div>
                <div>NIS. {{ $placement->student->studentProfile?->nis ?? '-' }}</div>
            </td>
            <td>
                Pembimbing Industri,
                <div class="sig-space"></div>
                <div class="sig-name">{{ $placement->industrySupervisor?->name ?? '........................' }}</div>
                <div>{{ $placement->company->name }}</div>
            </td>
            <td>
                Guru Pembimbing,
                <div class="sig-space"></div>
                <div class="sig-name">{{ $placement->schoolSupervisor?->name ?? '........................' }}</div>
                <div>NIP. {{ $placement->schoolSupervisor?->supervisorProfile?->nip_or_id ?? '-' }}</div>
            </td>
            <td>
                Mengetahui,<br>Koordinator PKL
                <div class="sig-space"></div>
                <div class="sig-name">{{ $branding['coordinator_name'] }}</div>
                <div>NIP. {{ $branding['coordinator_nip'] }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
