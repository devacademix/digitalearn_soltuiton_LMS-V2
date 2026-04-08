<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $certificateId }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            width: 842pt;
            height: 595pt;
            overflow: hidden;
            font-family: DejaVu Sans, sans-serif;
            color: #0f2a52;
        }

        * {
            box-sizing: border-box;
        }

        .page {
            position: relative;
            width: 842pt;
            height: 595pt;
            overflow: hidden;
            background: #eef3fb;
        }

        .certificate-card {
            position: absolute;
            top: 14pt;
            right: 14pt;
            bottom: 14pt;
            left: 14pt;
            background: #ffffff;
            border: 1.8pt solid #13489a;
            overflow: hidden;
        }

        .background-layer {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.16;
            z-index: 1;
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 270pt;
            max-height: 200pt;
            opacity: 0.07;
            z-index: 2;
        }

        .layout-table {
            position: relative;
            z-index: 3;
            width: 100%;
            height: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            page-break-inside: avoid;
        }

        .left-column {
            width: 76%;
            background: rgba(255, 255, 255, 0.96);
            border-right: 1pt solid #d5def0;
            padding: 22pt 28pt 18pt;
        }

        .right-column {
            width: 24%;
            padding: 18pt 14pt;
            color: #ffffff;
            background: #0f418a;
        }

        .left-inner {
            width: 100%;
            height: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            page-break-inside: avoid;
        }

        .logo-row {
            height: 64pt;
        }

        .logo-wrap {
            width: 240pt;
        }

        .company-logo {
            max-width: 190pt;
            max-height: 44pt;
            vertical-align: middle;
        }

        .company-name {
            font-size: 12pt;
            font-weight: 700;
            color: #15479a;
            letter-spacing: 0.6pt;
            text-transform: uppercase;
            margin-top: 4pt;
        }

        .left-main {
            vertical-align: top;
            padding-top: 6pt;
        }

        .title {
            margin: 0;
            font-size: 33pt;
            line-height: 1.06;
            letter-spacing: 1.2pt;
            color: #0d2f6d;
            text-transform: uppercase;
            font-weight: 800;
        }

        .subtitle {
            margin-top: 11pt;
            font-size: 12pt;
            color: #1f3b63;
            letter-spacing: 1.6pt;
            text-transform: uppercase;
            font-weight: 600;
        }

        .presented-text {
            margin-top: 17pt;
            font-size: 13pt;
            color: #334b72;
        }

        .student-name {
            margin-top: 8pt;
            font-size: 43pt;
            line-height: 1.08;
            color: #103f92;
            font-weight: 800;
            word-break: break-word;
        }

        .course-line {
            margin-top: 14pt;
            font-size: 16pt;
            color: #0f2a52;
            line-height: 1.35;
        }

        .body-text {
            margin-top: 11pt;
            max-height: 95pt;
            overflow: hidden;
            font-size: 10.5pt;
            color: #3a4e71;
            line-height: 1.5;
        }

        .left-footer {
            height: 130pt;
            vertical-align: bottom;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .meta-block {
            font-size: 11pt;
            line-height: 1.65;
            color: #233f67;
        }

        .meta-block strong {
            color: #0e2e63;
        }

        .signature-block {
            text-align: center;
            color: #1f3d69;
            font-size: 9pt;
        }

        .signature-image {
            width: 180pt;
            max-height: 70pt;
            object-fit: contain;
        }

        .signature-line {
            width: 180pt;
            margin: 7pt auto 0;
            padding-top: 5pt;
            border-top: 1pt solid #0f2a52;
            font-size: 11pt;
            font-weight: 700;
            color: #0f2a52;
        }

        .instructor-role {
            font-size: 9pt;
            color: #445c82;
            margin-top: 2pt;
        }

        .verify-title {
            font-size: 12pt;
            letter-spacing: 1.6pt;
            text-transform: uppercase;
            text-align: center;
            font-weight: 700;
            margin-top: 8pt;
        }

        .badge-wrap {
            margin-top: 14pt;
            text-align: center;
        }

        .verified-badge {
            width: 104pt;
            height: 104pt;
        }

        .badge-fallback {
            display: inline-block;
            width: 104pt;
            height: 104pt;
            border-radius: 52pt;
            border: 2pt solid #ffffff;
            font-size: 12pt;
            font-weight: 700;
            line-height: 104pt;
            text-align: center;
            color: #ffffff;
        }

        .verify-note {
            margin-top: 10pt;
            text-align: center;
            font-size: 8.7pt;
            line-height: 1.45;
            color: rgba(255, 255, 255, 0.92);
        }

        .qr-card {
            margin-top: 14pt;
            background: rgba(255, 255, 255, 0.98);
            border-radius: 3pt;
            border: 1pt solid rgba(255, 255, 255, 0.95);
            padding: 10pt 8pt;
            text-align: center;
            color: #153a78;
        }

        .qr-image {
            width: 96pt;
            height: 96pt;
            border: 1pt solid #cdd9f0;
            background: #ffffff;
            padding: 3pt;
        }

        .verify-auth {
            margin-top: 7pt;
            font-size: 8pt;
            letter-spacing: 1.3pt;
            text-transform: uppercase;
            font-weight: 700;
            color: #1d4c98;
        }

        .certificate-id {
            margin-top: 6pt;
            font-size: 8pt;
            line-height: 1.35;
            color: #123565;
            word-break: break-word;
        }

        .verify-url {
            margin-top: 4pt;
            font-size: 7pt;
            color: #355b95;
            line-height: 1.35;
            word-break: break-all;
        }
    </style>
</head>
<body>
@php
    $plainMode = (bool) ($plainMode ?? false);
    $displayLmsName = trim((string) ($lmsName ?? '')) !== '' ? $lmsName : 'Digitalearn Solution';
    $verificationHost = parse_url($verificationUrl, PHP_URL_HOST);
    $verificationPath = parse_url($verificationUrl, PHP_URL_PATH);
    $verificationDisplay = trim(($verificationHost ? $verificationHost : '') . ($verificationPath ?: ''));
    if ($verificationDisplay === '') {
        $verificationDisplay = $verificationUrl;
    }
@endphp

<div class="page">
    <div class="certificate-card">
        @if (!empty($backgroundImage))
            <img class="background-layer" src="{{ $backgroundImage }}" alt="">
        @endif

        @if (!empty($watermarkImage))
            <img class="watermark" src="{{ $watermarkImage }}" alt="">
        @endif

        <table class="layout-table">
            <tr>
                <td class="left-column">
                    <table class="left-inner">
                        <tr class="logo-row">
                            <td>
                                <div class="logo-wrap">
                                    @if (!empty($logoImage))
                                        <img class="company-logo" src="{{ $logoImage }}" alt="">
                                    @endif
                                    <div class="company-name">{{ $displayLmsName }}</div>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td class="left-main">
                                <h1 class="title">{{ $title }}</h1>
                                <div class="subtitle">{{ $subTitle }}</div>

                                <div class="presented-text">{{ __('Presented to') }}</div>
                                <div class="student-name">{{ $studentName }}</div>

                                <div class="course-line">
                                    {{ __('For successfully completing') }} <strong>{{ $courseName }}</strong>
                                </div>

                                <div class="body-text">{!! nl2br(e($body)) !!}</div>
                            </td>
                        </tr>

                        <tr>
                            <td class="left-footer">
                                <table class="footer-table">
                                    <tr>
                                        <td>
                                            <div class="meta-block">
                                                <div><strong>{{ __('Course') }}:</strong> {{ $courseName }}</div>
                                                <div><strong>{{ __('Completion Date') }}:</strong> {{ $completionDate }}</div>
                                                <div><strong>{{ __('Certificate ID') }}:</strong> {{ $certificateId }}</div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="signature-block">
                                                @if (!empty($signatureImage))
                                                    <img class="signature-image" src="{{ $signatureImage }}" alt="">
                                                @endif
                                                <div class="signature-line">{{ $instructorName }}</div>
                                                <div class="instructor-role">{{ $instructorTitle ?? __('Instructor') }}</div>
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </td>

                <td class="right-column" style="{{ $plainMode ? 'background:#0f418a;' : 'background:linear-gradient(180deg,#1f66c2 0%,#0f418a 100%);' }}">
                    <div class="verify-title">{{ __('Verified Certificate') }}</div>

                    <div class="badge-wrap">
                        @if (!empty($verifiedBadgeImage))
                            <img class="verified-badge" src="{{ $verifiedBadgeImage }}" alt="">
                        @else
                            <span class="badge-fallback">{{ __('VERIFIED') }}</span>
                        @endif
                    </div>

                    <div class="verify-note">{{ __('Scan to check certificate authenticity') }}</div>

                    <div class="qr-card">
                        @if (!empty($qrCodeImage))
                            <img class="qr-image" src="{{ $qrCodeImage }}" alt="">
                        @endif
                        <div class="verify-auth">{{ __('Verify Authenticity') }}</div>
                        <div class="certificate-id"><strong>ID:</strong> {{ $certificateId }}</div>
                        <div class="verify-url">{{ $verificationDisplay }}</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
