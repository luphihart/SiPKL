<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Perjalanan Dinas — {{ $visit->destination_name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
            font-size: 10.5pt;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .page-box {
            border: 1.4px solid #222222;
            padding: 22px 26px;
            min-height: 256mm;
            position: relative;
        }
        .page-break {
            page-break-before: always;
        }
        .doc-title {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 0 0 22px 0;
        }
        .doc-title-sm {
            text-align: center;
            font-size: 11.5pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin: 0 0 16px 0;
        }
        table.info-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.info-table td {
            padding: 4.5px 0;
            vertical-align: top;
            font-size: 10.5pt;
        }
        table.info-table td.label {
            width: 34%;
            font-weight: bold;
        }
        table.info-table td.colon {
            width: 3%;
            text-align: center;
        }
        table.info-table td.val {
            width: 63%;
        }
        .report-text {
            margin-top: 10px;
            font-size: 10.5pt;
            line-height: 1.65;
            text-align: justify;
            white-space: pre-line;
        }
        .ruled-lines {
            margin-top: 8px;
        }
        .ruled-line {
            border-bottom: 1px solid #9ca3af;
            height: 23px;
        }
        .signature-wrap {
            width: 100%;
            margin-top: 26px;
        }
        .signature-block {
            width: 45%;
            margin-left: 55%;
            font-size: 10.5pt;
            line-height: 1.4;
        }
        .signature-block-right {
            width: 48%;
            margin-left: 52%;
            text-align: right;
            font-size: 10.5pt;
            line-height: 1.4;
        }
        .sig-space {
            height: 62px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 10pt;
        }
        table.meta-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 10px;
            vertical-align: top;
        }
        table.meta-table td.meta-label {
            width: 26%;
            font-weight: bold;
            background-color: #f8fafc;
        }
        .photo-frame {
            margin-top: 16px;
            border: 1.2px dashed #94a3b8;
            padding: 16px;
            text-align: center;
        }
        .photo-frame img {
            max-width: 100%;
            max-height: 410px;
        }
        .photo-caption {
            margin-top: 10px;
            font-size: 9.5pt;
            font-style: italic;
            color: #475569;
        }
    </style>
</head>
<body>
    @php
        $estimatedLines = max(1, (int) ceil(mb_strlen($visit->activity_report) / 85)) + substr_count($visit->activity_report, "\n");
        $blankLines = max(2, min(11, 12 - $estimatedLines));
        $nipDisplay = $visit->resolvedNip();
    @endphp

    {{-- HALAMAN 1: LAPORAN PERJALANAN DINAS --}}
    <div class="page-box">
        <div class="doc-title">LAPORAN PERJALANAN DINAS</div>

        <table class="info-table">
            <tr>
                <td class="label">NAMA</td>
                <td class="colon">:</td>
                <td class="val">{{ $visit->supervisor->name }}</td>
            </tr>
            <tr>
                <td class="label">NIP</td>
                <td class="colon">:</td>
                <td class="val">{{ $nipDisplay }}</td>
            </tr>
            <tr>
                <td class="label">PANGKAT / GOLONGAN</td>
                <td class="colon">:</td>
                <td class="val">{{ $visit->rank_grade ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">TEMPAT / TUJUAN</td>
                <td class="colon">:</td>
                <td class="val">{{ $visit->destinationFull() }}</td>
            </tr>
            <tr>
                <td class="label">LAMA PERJALANAN</td>
                <td class="colon">:</td>
                <td class="val">{{ $visit->durationLabel() }}</td>
            </tr>
            <tr>
                <td class="label">LAPORAN PELAKSANAAN<br>KEGIATAN</td>
                <td class="colon">:</td>
                <td class="val"></td>
            </tr>
        </table>

        <div class="report-text">{{ $visit->activity_report }}</div>

        <div class="ruled-lines">
            @for($i = 0; $i < $blankLines; $i++)
                <div class="ruled-line"></div>
            @endfor
        </div>

        <div class="signature-wrap">
            <div class="signature-block">
                <div>{{ strtoupper($visit->issue_city) }}, {{ strtoupper($visit->visit_date->translatedFormat('d F Y')) }}</div>
                <div style="font-weight: bold;">YANG MELAKSANAKAN TUGAS</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ strtoupper($visit->supervisor->name) }}</div>
                <div>NIP. {{ $nipDisplay }}</div>
            </div>
        </div>
    </div>

    {{-- HALAMAN 2: LAMPIRAN DOKUMENTASI FOTO KEGIATAN KUNJUNGAN / MONITORING --}}
    <div class="page-box page-break">
        <div class="doc-title-sm">LAMPIRAN DOKUMENTASI FOTO KEGIATAN KUNJUNGAN / MONITORING</div>

        <table class="meta-table">
            <tr>
                <td class="meta-label">Mitra DUDI</td>
                <td>{{ $visit->destinationFull() }}</td>
            </tr>
            <tr>
                <td class="meta-label">Tanggal Kunjungan</td>
                <td>{{ $visit->visit_date->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td class="meta-label">Jenis Kunjungan</td>
                <td>{{ $visit->activity_type->label() }}</td>
            </tr>
            <tr>
                <td class="meta-label">Guru Pembimbing</td>
                <td>{{ $visit->supervisor->name }} (NIP. {{ $nipDisplay }})</td>
            </tr>
        </table>

        <div class="photo-frame">
            @if($photoDataUri)
                <img src="{{ $photoDataUri }}" alt="Dokumentasi Kunjungan">
            @else
                <div style="padding: 80px 0; color: #94a3b8; font-size: 10pt;">Foto dokumentasi tidak tersedia.</div>
            @endif
            <div class="photo-caption">
                Foto Bukti Dokumentasi Kegiatan Kunjungan di {{ $visit->destination_name }}
            </div>
        </div>

        <div class="signature-wrap">
            <div class="signature-block-right">
                <div>{{ strtoupper($visit->issue_city) }}, {{ $visit->visit_date->translatedFormat('d F Y') }}</div>
                <div style="font-weight: bold;">Guru Pembimbing / Pelaksana,</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $visit->supervisor->name }}</div>
                <div>NIP. {{ $nipDisplay }}</div>
            </div>
        </div>
    </div>
</body>
</html>
