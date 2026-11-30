<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi Surat Cuti - SIKINERJA</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card {
            width: 100%;
            max-width: 520px;
            background: #fff;
            padding: 32px;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, .06);
        }

        .header {
            text-align: center;
            margin-bottom: 24px;
        }

        h1 {
            font-size: 22px;
            margin: 12px 0;
        }

        .company {
            color: #64748b;
            font-size: 14px;
        }

        .status {
            padding: 16px;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            margin-bottom: 24px;
        }

        .valid {
            background: #dcfce7;
            color: #166534;
        }

        .warning {
            background: #fef3c7;
            color: #92400e;
        }

        .invalid {
            background: #fee2e2;
            color: #991b1b;
        }

        .detail {
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .label {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .value {
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .footer {
            margin-top: 24px;
            font-size: 13px;
            line-height: 1.6;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="header">
            <div class="company">PDAM Tirta Pinang</div>
            <h1>Verifikasi Surat Permohonan Cuti</h1>
            <div class="company">SIKINERJA</div>
        </div>

        @if (!$integritas)
            <div class="status invalid">
                Integritas Dokumen Tidak Valid
            </div>
        @elseif ($aktif)
            <div class="status valid">
                Dokumen Terverifikasi
            </div>
        @else
            <div class="status warning">
                Dokumen Tidak Lagi Aktif
            </div>
        @endif

        <div class="detail">
            <div class="label">Nomor surat</div>
            <div class="value">{{ $nomorSurat }}</div>
        </div>

        <div class="detail">
            <div class="label">Tanggal terbit</div>
            <div class="value">{{ $tanggalTerbit }}</div>
        </div>

        <div class="detail">
            <div class="label">Versi dokumen</div>
            <div class="value">{{ $versi }}</div>
        </div>

        <div class="footer">
            Verifikasi ini memeriksa dokumen yang tersimpan
            dalam sistem, bukan status persetujuan cuti
            atau keaslian salinan fisik yang Anda pegang.
        </div>
    </main>
</body>
</html>
