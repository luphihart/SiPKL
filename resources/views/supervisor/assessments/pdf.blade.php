<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Lembar Penilaian PKL - {{ $placement->student->name }}</title>
    @php
        $totalIndicators = 0;
        foreach ($structuredSheet as $b) {
            $totalIndicators += max(1, count($b['indicators']));
        }
        // Penyesuaian kepadatan otomatis agar selalu muat rapi dalam 1 halaman A4
        $isUltraDense = $totalIndicators > 26;
        $isDense = $totalIndicators > 20;

        $bodyFont = $isUltraDense ? '7pt' : ($isDense ? '7.5pt' : '8.2pt');
        $cellPad = $isUltraDense ? '1.3px 4px' : ($isDense ? '1.8px 4px' : '2.4px 4.5px');
        $lineHeight = $isUltraDense ? '1.12' : ($isDense ? '1.16' : '1.22');
        $sigSpace = $isUltraDense ? '28px' : ($isDense ? '34px' : '40px');
        $logoHeight = $isUltraDense ? '46px' : '54px';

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

        $major = $placement->student->studentProfile?->major;
        $majorLine = $major
            ? strtoupper($major->name).' ( '.strtoupper($major->code).' )'
            : strtoupper($branding['app_tagline'] ?? 'PRAKTIK KERJA LAPANGAN');

        $customDateRaw = request()->query('date') ?: ($appSettings['assessment_pdf_date'] ?? null);
        try {
            $signDate = $customDateRaw
                ? \Carbon\Carbon::parse($customDateRaw)
                : ($placement->end_date ?? ($assessment->finalized_at ?? now()));
        } catch (\Throwable) {
            $signDate = $placement->end_date ?? ($assessment->finalized_at ?? now());
        }
        $signDateText = $signDate->locale('id')->translatedFormat('d F Y');
        $signCity = trim((string) ($appSettings['assessment_pdf_city'] ?? ''));
        $signPlaceDate = $signCity !== '' ? "{$signCity}, {$signDateText}" : $signDateText;
    @endphp
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm 12mm 7mm 12mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: {{ $bodyFont }};
            color: #111111;
            line-height: {{ $lineHeight }};
            margin: 0;
            padding: 0;
        }

        /* Kop Lembar Penilaian */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1.6px solid #111111;
            margin-bottom: 7px;
        }
        .kop-table td {
            vertical-align: middle;
            padding: 0 4px 6px 4px;
        }
        .kop-logo-cell {
            width: 15%;
            text-align: center;
        }
        .kop-logo-cell img {
            max-height: {{ $logoHeight }};
            max-width: 62px;
            width: auto;
            height: auto;
        }
        .kop-center {
            width: 70%;
            text-align: center;
            line-height: 1.25;
        }
        .kop-title {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }
        .kop-major {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 1px;
        }
        .kop-school {
            font-size: 10.5pt;
            font-weight: normal;
            text-transform: uppercase;
            margin-top: 1px;
        }
        .kop-address {
            font-size: 7.8pt;
            color: #222222;
            margin-top: 1px;
        }

        /* Identitas Siswa */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .meta-table td {
            padding: 1px 2px;
            vertical-align: top;
            font-size: {{ $bodyFont }};
        }
        .meta-label {
            width: 28%;
        }
        .meta-colon {
            width: 2%;
            text-align: center;
        }
        .meta-value {
            width: 70%;
            font-weight: bold;
        }

        /* Tabel Penilaian Utama */
        .sheet-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1px solid #222222;
        }
        .sheet-table th,
        .sheet-table td {
            border: 1px solid #333333;
            padding: {{ $cellPad }};
            vertical-align: top;
            word-wrap: break-word;
        }
        .sheet-table thead th {
            background-color: #d9d9d9;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            padding: 3.5px 4px;
        }
        .tp-row td {
            background-color: #d9d9d9;
            font-weight: bold;
        }
        .tp-row td.remarks-cell {
            background-color: #ffffff;
            font-weight: normal;
            font-size: 7.4pt;
            line-height: 1.25;
        }
        .col-no {
            width: 5%;
            text-align: center;
        }
        .col-desc {
            width: 67%;
        }
        .col-score {
            width: 9.5%;
            text-align: center;
        }
        .col-remarks {
            width: 18.5%;
        }
        .ind-inner {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
            padding: 0;
        }
        .ind-inner td {
            border: none !important;
            padding: 0 !important;
            vertical-align: top;
        }
        .ind-code {
            width: 28px;
            white-space: nowrap;
        }
        .score-bold {
            font-weight: bold;
        }
        .notes-label {
            font-weight: bold;
            margin-bottom: 1px;
        }
        .notes-body {
            min-height: 12px;
            white-space: pre-line;
        }

        .summary-bar {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            border: 1px solid #333333;
            font-size: 7.6pt;
        }
        .summary-bar td {
            border: 1px solid #333333;
            padding: 2.5px 5px;
            text-align: center;
        }
        .summary-bar .lbl {
            background-color: #efefef;
            font-weight: bold;
        }

        /* Blok Tanda Tangan Kiri (Guru) & Kanan (Industri) */
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            font-size: 8.2pt;
            padding: 0 12px;
        }
        .sig-space {
            height: {{ $sigSpace }};
        }
        .sig-name {
            display: inline-block;
            min-width: 165px;
            border-bottom: 1px solid #111111;
            padding-bottom: 1px;
            font-weight: bold;
        }
        .sig-sub {
            font-size: 7.6pt;
            margin-top: 2px;
        }
        .sig-hint {
            font-style: italic;
            font-size: 7.6pt;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    {{-- Kop Surat (Logo Kiri Sekolah + Judul & Identitas dari Pengaturan Branding + Logo Kanan Opsional) --}}
    <table class="kop-table">
        <tr>
            <td class="kop-logo-cell">
                @if($leftLogoUri)
                    <img src="{{ $leftLogoUri }}" alt="Logo Sekolah">
                @endif
            </td>
            <td class="kop-center">
                <div class="kop-title">LEMBAR PENILAIAN PKL</div>
                <div class="kop-major">{{ $majorLine }}</div>
                <div class="kop-school">{{ strtoupper($branding['school_name'] ?? 'SMK') }}</div>
                <div class="kop-address">{{ $branding['school_address'] ?? '' }}</div>
            </td>
            <td class="kop-logo-cell">
                @if($rightLogoUri)
                    <img src="{{ $rightLogoUri }}" alt="Logo Kanan">
                @endif
            </td>
        </tr>
    </table>

    {{-- Identitas Siswa --}}
    <table class="meta-table">
        <tr>
            <td class="meta-label">Nama Siswa</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $placement->student->name }}</td>
        </tr>
        <tr>
            <td class="meta-label">NIS</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $placement->student->studentProfile?->nis ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Nama Pembimbing Industri</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $placement->industrySupervisor?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Nama Guru Pembimbing</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $placement->schoolSupervisor?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Nama Industri/Tempat PKL</td>
            <td class="meta-colon">:</td>
            <td class="meta-value">{{ $placement->company->name }}</td>
        </tr>
    </table>

    {{-- Tabel Penilaian Utama (TP 1-4 & Indikator) --}}
    <table class="sheet-table">
        <colgroup>
            <col style="width: 5%;">
            <col style="width: 67%;">
            <col style="width: 9.5%;">
            <col style="width: 18.5%;">
        </colgroup>
        <thead>
            <tr>
                <th class="col-no">No.</th>
                <th class="col-desc">Tujuan Pembelajaran/Indikator</th>
                <th class="col-score">Nilai</th>
                <th class="col-remarks">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($structuredSheet as $block)
                @php
                    $inds = $block['indicators'];
                    $rowCount = max(1, count($inds)) + 1;
                @endphp
                <tr class="tp-row">
                    <td class="col-no">{{ $block['code'] }}</td>
                    <td class="col-desc">{{ $block['name'] }}</td>
                    <td class="col-score">
                        {{ $block['average_score'] !== null ? number_format($block['average_score'], 2) : '' }}
                    </td>
                    <td rowspan="{{ $rowCount }}" class="col-remarks remarks-cell">
                        {!! nl2br(e($block['remarks'] ?? '')) !!}
                    </td>
                </tr>

                @forelse($inds as $ind)
                    <tr>
                        <td class="col-no"></td>
                        <td class="col-desc">
                            <table class="ind-inner">
                                <tr>
                                    <td class="ind-code">{{ $ind['code'] }}</td>
                                    <td>{{ $ind['name'] }}</td>
                                </tr>
                            </table>
                        </td>
                        <td class="col-score">
                            {{ $ind['score'] !== null ? number_format($ind['score'], 2) : '' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="col-no"></td>
                        <td class="col-desc">
                            <table class="ind-inner">
                                <tr>
                                    <td class="ind-code">{{ $block['code'] }}.1</td>
                                    <td>&nbsp;</td>
                                </tr>
                            </table>
                        </td>
                        <td class="col-score"></td>
                    </tr>
                @endforelse
            @endforeach

            {{-- Catatan Pembimbing Industri & Guru Pembimbing --}}
            <tr>
                <td class="col-no"></td>
                <td class="col-desc">
                    <div class="notes-label">Catatan Pembimbing Industri</div>
                    <div class="notes-body">{{ $assessment->industry_notes ?: '' }}</div>
                </td>
                <td class="col-score score-bold" style="vertical-align: middle;">
                    {{ $assessment->industry_score_total !== null ? number_format($assessment->industry_score_total, 2) : '' }}
                </td>
                <td class="col-remarks">&nbsp;</td>
            </tr>
            <tr>
                <td class="col-no"></td>
                <td class="col-desc">
                    <div class="notes-label">Catatan Guru Pembimbing</div>
                    <div class="notes-body">{{ $assessment->school_notes ?: '' }}</div>
                </td>
                <td class="col-score score-bold" style="vertical-align: middle;">
                    {{ $assessment->school_score_total !== null ? number_format($assessment->school_score_total, 2) : '' }}
                </td>
                <td class="col-remarks">&nbsp;</td>
            </tr>
        </tbody>
    </table>

    @if($assessment->final_score !== null)
        <table class="summary-bar">
            <tr>
                <td class="lbl" style="width: 26%;">Nilai Pembimbing Industri</td>
                <td style="width: 14%; font-weight: bold;">{{ number_format($assessment->industry_score_total, 2) }}</td>
                <td class="lbl" style="width: 24%;">Nilai Guru Pembimbing</td>
                <td style="width: 12%; font-weight: bold;">{{ number_format($assessment->school_score_total, 2) }}</td>
                <td class="lbl" style="width: 12%;">Nilai Akhir</td>
                <td style="width: 12%; font-weight: bold;">{{ number_format($assessment->final_score, 2) }} ({{ $assessment->grade_letter }})</td>
            </tr>
        </table>
    @endif

    {{-- Tanda Tangan: Kiri Guru Pembimbing, Kanan Pembimbing Industri --}}
    <table class="signature-table">
        <tr>
            <td>
                <div>&nbsp;</div>
                <div>Guru Pembimbing,</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $placement->schoolSupervisor?->name ?? '........................' }}</div>
                <div class="sig-sub">NIP. {{ $placement->schoolSupervisor?->supervisorProfile?->nip_or_id ?: '-' }}</div>
            </td>
            <td>
                <div>{{ $signPlaceDate }}</div>
                <div>Pembimbing Industri/PKL,</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $placement->industrySupervisor?->name ?? '........................' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
