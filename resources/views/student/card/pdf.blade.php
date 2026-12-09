<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; size: 240pt 360pt portrait; }
        * { box-sizing: border-box; font-family: DejaVu Sans, sans-serif; }
        html, body { margin: 0; padding: 0; width: 240pt; background: #ffffff; color: #0f172a; }

        .page {
            position: relative;
            width: 240pt;
            height: 359pt;
            overflow: hidden;
            background: #ffffff;
        }
        .page-front {
            page-break-after: always;
        }

        /* Header Banner */
        .header-front {
            background-color: {{ $branding['card_header_color'] }};
            color: #ffffff;
            text-align: center;
            padding: 12pt 14pt 28pt;
        }
        .header-back {
            background-color: {{ $branding['card_header_color'] }};
            color: #ffffff;
            text-align: center;
            padding: 16pt 14pt 14pt;
        }
        .accent-strip {
            height: 4pt;
            background-color: {{ $branding['card_accent_color'] }};
        }
        .logo-badge {
            width: 30pt;
            height: 30pt;
            margin: 0 auto 6pt;
            background: #ffffff;
            border-radius: 7pt;
            padding: 3pt;
            text-align: center;
        }
        .logo-badge img {
            max-width: 24pt;
            max-height: 24pt;
        }
        .card-title {
            font-size: 8.2pt;
            font-weight: bold;
            letter-spacing: 0.8pt;
            text-transform: uppercase;
            color: #ffffff;
        }
        .card-title-lg {
            font-size: 10pt;
            font-weight: bold;
            letter-spacing: 0.8pt;
            text-transform: uppercase;
            color: #ffffff;
        }
        .school-title {
            margin-top: 3pt;
            font-size: 9.8pt;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.25;
            color: #ffffff;
        }
        .school-sub {
            margin-top: 2.5pt;
            font-size: 6.5pt;
            text-transform: uppercase;
            letter-spacing: 0.4pt;
            color: #e2e8f0;
        }

        /* Photo Frame overlapping header */
        .photo-wrap {
            text-align: center;
            margin-top: -24pt;
        }
        .photo-frame {
            width: 78pt;
            height: 96pt;
            margin: 0 auto;
            background: #ffffff;
            border: 3pt solid #ffffff;
            border-radius: 10pt;
            padding: 1.5pt;
        }
        .photo-inner {
            width: 69pt;
            height: 87pt;
            margin: 0 auto;
            border: 1.5pt solid {{ $branding['card_accent_color'] }};
            border-radius: 8pt;
            background: #f1f5f9;
            overflow: hidden;
            text-align: center;
            line-height: 84pt;
            font-size: 22pt;
            font-weight: bold;
            color: #64748b;
        }
        .photo-inner img {
            width: 69pt;
            height: 87pt;
            display: block;
        }

        /* Front Identity Block */
        .front-body {
            padding: 8pt 16pt 0;
            text-align: center;
        }
        .student-name {
            font-size: 10.8pt;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.2;
            color: #0f172a;
        }
        .nis-pill {
            display: inline-block;
            margin-top: 5pt;
            background-color: {{ $branding['card_header_color'] }};
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: bold;
            padding: 3pt 11pt;
            border-radius: 12pt;
            letter-spacing: 0.3pt;
        }
        .divider {
            width: 96pt;
            height: 1.5pt;
            background-color: #e2e8f0;
            margin: 9pt auto 8pt;
        }
        .divider-accent {
            width: 32pt;
            height: 2pt;
            background-color: {{ $branding['card_accent_color'] }};
            margin: -9.8pt auto 8pt;
        }
        .student-class {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            letter-spacing: 0.3pt;
        }
        .student-major {
            margin-top: 2.5pt;
            font-size: 7.6pt;
            color: #475569;
            line-height: 1.28;
        }

        /* Back Body */
        .back-body {
            padding: 14pt 16pt 0;
            text-align: center;
        }
        .statement-box {
            background-color: #f8fafc;
            border: 1pt solid #e2e8f0;
            border-radius: 8pt;
            padding: 11pt 10pt;
            font-size: 6.9pt;
            font-weight: bold;
            line-height: 1.55;
            color: #1e293b;
            text-transform: uppercase;
        }
        .validity-box {
            margin-top: 11pt;
            background-color: #f0f9ff;
            border: 1pt solid {{ $branding['card_accent_color'] }};
            border-radius: 8pt;
            padding: 9pt 10pt;
        }
        .validity-label {
            font-size: 6.6pt;
            font-weight: bold;
            letter-spacing: 0.6pt;
            text-transform: uppercase;
            color: {{ $branding['card_header_color'] }};
        }
        .validity-period {
            margin-top: 4pt;
            font-size: 8pt;
            font-weight: bold;
            color: #0f172a;
            line-height: 1.3;
        }
        .contact-section {
            margin-top: 12pt;
            padding-top: 10pt;
            border-top: 1pt solid #e2e8f0;
            text-align: center;
        }
        .contact-heading {
            font-size: 7.4pt;
            font-weight: bold;
            letter-spacing: 1pt;
            text-transform: uppercase;
            color: {{ $branding['card_header_color'] }};
            margin-bottom: 5pt;
        }
        .contact-school {
            font-size: 8.4pt;
            font-weight: bold;
            color: #0f172a;
            line-height: 1.3;
        }
        .contact-address {
            margin-top: 3pt;
            font-size: 6.8pt;
            color: #475569;
            line-height: 1.4;
        }
        .contact-phone {
            margin-top: 4pt;
            font-size: 7.2pt;
            font-weight: bold;
            color: #334155;
        }
        .contact-web {
            margin-top: 2.5pt;
            font-size: 7.2pt;
            font-weight: bold;
            color: {{ $branding['card_header_color'] }};
        }

        /* Bottom Bar */
        .bottom-bar {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
        }
        .bottom-accent {
            height: 3pt;
            background-color: {{ $branding['card_accent_color'] }};
        }
        .bottom-primary {
            height: 11pt;
            background-color: {{ $branding['card_header_color'] }};
        }
        .bottom-footer-text {
            background-color: {{ $branding['card_header_color'] }};
            color: #ffffff;
            padding: 6.5pt 11pt;
            text-align: center;
            font-size: 6pt;
            line-height: 1.35;
        }
    </style>
</head>
<body>
@php
    $logoFilePath = ! empty($branding['school_logo_path']) ? storage_path('app/public/'.$branding['school_logo_path']) : null;
    $hasLogo = $logoFilePath && is_file($logoFilePath);
@endphp

{{-- HALAMAN 1: DEPAN --}}
<div class="page page-front">
    <div class="header-front">
        @if($hasLogo)
            <div class="logo-badge">
                <img src="{{ $logoFilePath }}" alt="Logo">
            </div>
        @endif
        <div class="card-title">KARTU PESERTA PKL</div>
        <div class="school-title">{{ $branding['school_name'] }}</div>
    </div>
    <div class="accent-strip"></div>

    <div class="photo-wrap">
        <div class="photo-frame">
            <div class="photo-inner">
                @if(! empty($photoDataUri))
                    <img src="{{ $photoDataUri }}" alt="{{ $student->name }}">
                @else
                    {{ $student->initials() }}
                @endif
            </div>
        </div>
    </div>

    <div class="front-body">
        <div class="student-name">{{ $student->name }}</div>
        <div class="nis-pill">NIS. {{ $nis }}</div>

        <div class="divider"></div>
        <div class="divider-accent"></div>

        <div class="student-class">{{ $className }}</div>
        <div class="student-major">{{ $majorName }}</div>
    </div>

    <div class="bottom-bar">
        <div class="bottom-accent"></div>
        <div class="bottom-footer-text">{{ $branding['card_footer_text'] }}</div>
    </div>
</div>

{{-- HALAMAN 2: BELAKANG --}}
<div class="page page-back">
    <div class="header-back">
        <div class="card-title-lg">KARTU PESERTA PKL</div>
        <div class="school-sub">{{ $branding['school_name'] }}</div>
    </div>
    <div class="accent-strip"></div>

    <div class="back-body">
        <div class="statement-box">
            NAMA YANG BERSANGKUTAN PADA KARTU INI ADALAH SISWA PRAKTIK KERJA LAPANGAN (PKL) DARI {{ mb_strtoupper($branding['school_name']) }} JURUSAN {{ mb_strtoupper($majorName) }}
        </div>

        <div class="validity-box">
            <div class="validity-label">KARTU INI BERLAKU MULAI</div>
            <div class="validity-period">{{ $periodText }}</div>
        </div>

        <div class="contact-section">
            <div class="contact-heading">CONTACT</div>
            <div class="contact-school">{{ $branding['school_name'] }}</div>
            <div class="contact-address">{{ $branding['school_address'] }}</div>
            @if(! empty($branding['school_phone']))
                <div class="contact-phone">Telp. {{ $branding['school_phone'] }}</div>
            @endif
            @if(! empty($branding['school_website']))
                <div class="contact-web">{{ $branding['school_website'] }}</div>
            @endif
        </div>
    </div>

    <div class="bottom-bar">
        <div class="bottom-accent"></div>
        <div class="bottom-primary"></div>
    </div>
</div>
</body>
</html>
