<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi Surat Cuti - SIKINERJA</title>

    <style>
        :root {
            --primary: #0875a5;
            --text: #263548;
            --muted: #64748b;
            --border: #e2e8f0;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px 16px;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eef3f7;
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .verification-card {
            width: 100%;
            max-width: 440px;
            overflow: hidden;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow: 0 8px 35px rgba(15, 23, 42, .06);
        }

        .verification-header {
            position: relative;
            overflow: hidden;
            padding: 30px 20px 26px;
            background: linear-gradient(145deg, #0875a5, #08658e);
            text-align: center;
            color: #fff;
        }

        .verification-header::before,
        .verification-header::after {
            position: absolute;
            width: 180px;
            height: 180px;
            border: 1px solid rgba(255, 255, 255, .12);
            border-radius: 50%;
            content: '';
            pointer-events: none;
        }

        .verification-header::before {
            top: -100px;
            right: -65px;
        }

        .verification-header::after {
            bottom: -130px;
            left: -55px;
        }

        .brand-logo {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 64px;
            height: 64px;
            margin: 0 auto 14px;
            background: #fff;
            border-radius: 17px;
            color: var(--primary);
        }

        .brand-logo svg {
            width: 36px;
            height: 36px;
        }

        .brand-name {
            position: relative;
            margin: 0;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: 1.8px;
        }

        .brand-company {
            margin-top: 6px;
            color: #e0f2fe;
            font-size: 13px;
        }

        .brand-label {
            display: inline-block;
            margin-top: 17px;
            padding: 7px 12px;
            background: rgba(255, 255, 255, .12);
            border: 1px solid rgba(255, 255, 255, .15);
            border-radius: 30px;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .verification-content {
            padding: 28px 24px 24px;
        }

        .verification-status {
            --status-color: #15803d;
            --status-background: #eaf8ef;
            padding-bottom: 25px;
            border-bottom: 1px solid var(--border);
            text-align: center;
        }

        .verification-status.is-warning {
            --status-color: #a16207;
            --status-background: #fffbeb;
        }

        .verification-status.is-invalid {
            --status-color: #be123c;
            --status-background: #fff1f2;
        }

        .status-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 82px;
            height: 82px;
            margin: 0 auto 18px;
            background: var(--status-background);
            border-radius: 50%;
            color: var(--status-color);
        }

        .status-icon svg {
            width: 42px;
            height: 42px;
        }

        .status-title {
            margin: 0 0 10px;
            color: var(--status-color);
            font-size: 21px;
            font-weight: 750;
            line-height: 1.4;
        }

        .status-description {
            max-width: 310px;
            margin: 0 auto;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
        }

        .document-section {
            padding-top: 24px;
        }

        .section-label {
            margin-bottom: 8px;
            color: var(--primary);
            font-size: 10px;
            font-weight: 750;
            letter-spacing: 1px;
        }

        .document-title {
            margin: 0 0 12px;
            color: var(--text);
            font-size: 18px;
            font-weight: 750;
            line-height: 1.5;
        }

        .document-item {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 15px 0;
            border-bottom: 1px solid #edf1f5;
        }

        .document-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 43px;
            height: 43px;
            flex-shrink: 0;
            background: #edf5f9;
            border-radius: 11px;
            color: var(--primary);
        }

        .document-icon svg {
            width: 21px;
            height: 21px;
        }

        .document-information {
            flex: 1;
            min-width: 0;
        }

        .document-label {
            display: block;
            margin-bottom: 6px;
            color: var(--muted);
            font-size: 11px;
        }

        .document-value {
            display: block;
            color: #334155;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .verification-notice {
            padding: 15px;
            margin-top: 23px;
            background: #f5f8fa;
            border: 1px solid #e7edf2;
            border-radius: 12px;
        }

        .notice-heading {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 9px;
            color: #334155;
            font-size: 12px;
            font-weight: 700;
        }

        .notice-heading svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
            color: var(--primary);
        }

        .notice-description {
            margin: 0;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.9;
        }

        .verification-footer {
            padding: 20px 16px;
            background: #f8fafc;
            border-top: 1px solid #edf1f5;
            text-align: center;
        }

        .footer-security {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            color: var(--muted);
            font-size: 10px;
            line-height: 1.7;
        }

        .footer-security svg {
            width: 13px;
            height: 13px;
            flex-shrink: 0;
        }

        .footer-copyright {
            margin-top: 9px;
            color: #94a3b8;
            font-size: 10px;
        }

        @media (max-width: 480px) {
            body {
                padding: 16px 12px;
                align-items: flex-start;
            }

            .verification-card {
                margin: auto 0;
                border-radius: 17px;
            }

            .verification-header {
                padding: 26px 16px 23px;
            }

            .brand-logo {
                width: 58px;
                height: 58px;
                border-radius: 15px;
            }

            .brand-name {
                font-size: 23px;
            }

            .verification-content {
                padding: 24px 20px 20px;
            }

            .status-icon {
                width: 74px;
                height: 74px;
                margin-bottom: 15px;
            }

            .status-icon svg {
                width: 37px;
                height: 37px;
            }

            .status-title {
                font-size: 19px;
            }

            .status-description {
                font-size: 12px;
            }

            .document-title {
                font-size: 17px;
            }

            .document-item {
                padding: 13px 0;
            }

            .verification-footer {
                padding: 17px 12px;
            }
        }

        @media (max-width: 350px) {
            .verification-content {
                padding: 20px 15px;
            }

            .status-title {
                font-size: 17px;
            }

            .document-value {
                font-size: 12px;
            }

            .brand-label {
                font-size: 8px;
            }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/components/page-entrance.css') }}?v={{ filemtime(public_path('css/components/page-entrance.css')) }}">
</head>

<body>
    <main class="verification-card sikinerja-page-entrance">
        <header class="verification-header">
            <div class="brand-logo">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M7 16.3c2.2 0 4-1.8 4-4 0-1.1-.5-2.1-1.5-2.9S7.8 7.3 7 5.5c-.8 1.8-1.5 3.1-2.5 3.9S3 11.2 3 12.3c0 2.2 1.8 4 4 4z"/>
                    <path d="M12.6 6.8A22 22 0 0 0 16 2c1.2 2.7 2.5 4.5 4 5.8 1.3 1.2 2 2.8 2 4.5a6 6 0 0 1-10.5 4"/>
                </svg>
            </div>

            <div class="brand-name">SIKINERJA</div>

            <div class="brand-company">
                PDAM Tirta Pinang
            </div>

            <div class="brand-label">
                SISTEM VERIFIKASI DOKUMEN
            </div>
        </header>

        <div class="verification-content">
            @if (!$integritas)
                <section class="verification-status is-invalid">
                    <div class="status-icon">
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
                            <path d="m9 9 6 6"/>
                            <path d="m15 9-6 6"/>
                        </svg>
                    </div>

                    <h1 class="status-title">
                        Integritas Dokumen Tidak Valid
                    </h1>

                    <p class="status-description">
                        Integritas dokumen yang tersimpan dalam sistem
                        tidak berhasil diverifikasi.
                    </p>
                </section>
            @elseif ($aktif)
                <section class="verification-status">
                    <div class="status-icon">
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                    </div>

                    <h1 class="status-title">
                        Dokumen Terverifikasi
                    </h1>

                    <p class="status-description">
                        Dokumen tercatat dalam sistem dan
                        merupakan versi yang aktif.
                    </p>
                </section>
            @else
                <section class="verification-status is-warning">
                    <div class="status-icon">
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
                            <path d="M12 8v4"/>
                            <path d="M12 16h.01"/>
                        </svg>
                    </div>

                    <h1 class="status-title">
                        Dokumen Tidak Lagi Aktif
                    </h1>

                    <p class="status-description">
                        Dokumen tercatat dalam sistem,
                        tetapi versi ini sudah tidak aktif.
                    </p>
                </section>
            @endif

            <section class="document-section">
                <div class="section-label">
                    INFORMASI DOKUMEN
                </div>

                <h2 class="document-title">
                    Surat Permohonan Cuti
                </h2>

                <div class="document-item">
                    <div class="document-icon">
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <path d="M14 2v6h6"/>
                            <path d="M8 13h8"/>
                            <path d="M8 17h8"/>
                        </svg>
                    </div>

                    <div class="document-information">
                        <span class="document-label">
                            Nomor Surat
                        </span>

                        <strong class="document-value">
                            {{ $nomorSurat }}
                        </strong>
                    </div>
                </div>

                <div class="document-item">
                    <div class="document-icon">
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                            <path d="M16 3v4"/>
                            <path d="M8 3v4"/>
                            <path d="M3 10h18"/>
                            <path d="M8 14h2"/>
                            <path d="M14 14h2"/>
                            <path d="M8 17h2"/>
                        </svg>
                    </div>

                    <div class="document-information">
                        <span class="document-label">
                            Tanggal Terbit
                        </span>

                        <strong class="document-value">
                            {{ $tanggalTerbit }}
                        </strong>
                    </div>
                </div>

                <div class="document-item">
                    <div class="document-icon">
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="m12 2 10 5-10 5L2 7z"/>
                            <path d="m2 12 10 5 10-5"/>
                            <path d="m2 17 10 5 10-5"/>
                        </svg>
                    </div>

                    <div class="document-information">
                        <span class="document-label">
                            Versi Dokumen
                        </span>

                        <strong class="document-value">
                            {{ $versi }}
                        </strong>
                    </div>
                </div>
            </section>

            <aside class="verification-notice">
                <div class="notice-heading">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 11v5"/>
                        <path d="M12 8h.01"/>
                    </svg>

                    Tentang Verifikasi
                </div>

                <p class="notice-description">
                    Verifikasi ini memeriksa integritas dan status
                    versi dokumen yang tersimpan dalam sistem,
                    bukan status persetujuan cuti atau keaslian
                    salinan fisik yang Anda pegang.
                </p>
            </aside>
        </div>

        <footer class="verification-footer">
            <div class="footer-security">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <rect x="5" y="10" width="14" height="11" rx="2"/>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                    <path d="M12 14v3"/>
                </svg>

                Verifikasi melalui sistem SIKINERJA
            </div>

            <div class="footer-copyright">
                &copy; {{ now()->year }} PDAM Tirta Pinang
            </div>
        </footer>
    </main>
</body>
</html>
