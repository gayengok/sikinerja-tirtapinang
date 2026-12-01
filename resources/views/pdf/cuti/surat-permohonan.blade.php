<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $surat['judul_surat'] }}</title>

    <style>
        @page {
            margin:
                {{ $pengaturan['margin_atas'] }}mm
                {{ $pengaturan['margin_kanan'] }}mm
                {{ $pengaturan['margin_bawah'] }}mm
                {{ $pengaturan['margin_kiri'] }}mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: "{{ $pengaturan['font_family'] }}", sans-serif;
            font-size: {{ $pengaturan['font_size'] }}pt;
            line-height: 1.25;
            color: #111111;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        .kop-surat {
            margin-bottom: 10pt;
            page-break-inside: avoid;
        }

        .kop-table td {
            vertical-align: middle;
        }

        .kop-logo {
            width: {{ $pengaturan['lebar_logo'] + 4 }}mm;
            padding-right: 4mm;
            text-align: center;
        }

        .logo {
            display: inline-block;
            max-width: {{ $pengaturan['lebar_logo'] }}mm;
            max-height: {{ $pengaturan['tinggi_logo'] }}mm;
            width: auto;
            height: auto;
        }

        .kop-identitas {
            text-align: center;
            overflow-wrap: break-word;
        }

        .nama-perusahaan {
            font-size: 14pt;
            font-weight: bold;
            line-height: 1.25;
            margin-bottom: 4pt;
        }

        .alamat-perusahaan {
            font-size: 9pt;
            line-height: 1.15;
        }

        .kontak-perusahaan {
            font-size: 8pt;
            line-height: 1.15;
        }

        .garis-kop {
            margin-top: 8pt;
            border-top: 2pt solid #111111;
            border-bottom: 0.7pt solid #111111;
            height: 3pt;
        }

        .judul-surat {
            text-align: center;
            margin-bottom: 10pt;
            page-break-inside: avoid;
        }

        .judul-surat h1 {
            font-size: 1.2em;
            font-weight: bold;
            text-decoration: underline;
            line-height: 1.3;
            margin: 0 0 3pt;
        }

        .nomor-surat {
            font-size: 0.95em;
            overflow-wrap: break-word;
        }

        .narasi {
            text-align: justify;
            overflow-wrap: break-word;
            white-space: pre-wrap;
        }

        .pembuka {
            margin-bottom: 12pt;
        }

        .identitas-table {
            margin-bottom: 10pt;
            table-layout: fixed;
        }

        .identitas-table td {
            vertical-align: top;
            padding: 2pt 0;
            overflow-wrap: break-word;
        }

        .kolom-label {
            width: 30%;
            padding-right: 5pt;
        }

        .kolom-pemisah {
            width: 4%;
            text-align: center;
        }

        .kolom-nilai {
            width: 66%;
        }

        .identitas-table tr {
            page-break-inside: avoid;
        }

        .alasan {
            white-space: pre-wrap;
            overflow-wrap: break-word;
        }

        .penutup {
            margin-top: 14pt;
            margin-bottom: 10pt;
        }

        .pengesahan {
            margin-top: 8pt;
            page-break-inside: avoid;
            table-layout: fixed;
        }

        .pengesahan td {
            vertical-align: top;
        }

        .kolom-verifikasi {
            width: 48%;
            padding-right: 8pt;
            text-align: left;
        }

        .kolom-pemohon {
            width: 52%;
            text-align: center;
        }

        .tempat-tanggal {
            margin-bottom: 3pt;
            overflow-wrap: break-word;
        }

        .label-pemohon {
            margin-bottom: 5pt;
        }

        .gambar-tanda-tangan {
            text-align: center;
            margin: 3pt 0;
        }

        .tanda-tangan {
            display: inline-block;
            max-width: 100%;
            max-height: 25mm;
            width: auto;
            height: auto;
        }

        .nama-pemohon {
            font-weight: bold;
            text-decoration: underline;
            overflow-wrap: break-word;
        }

        .nip-pemohon {
            font-size: 0.9em;
            overflow-wrap: break-word;
        }

        .qr-code {
            width: 22mm;
            height: 22mm;
        }

        .label-verifikasi {
            font-size: 0.75em;
            margin-top: 3pt;
        }

        .url-verifikasi {
            font-size: 0.65em;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        .footer-surat {
            margin-top: 8pt;
            padding-top: 6pt;
            border-top: 0.5pt solid #777777;
            text-align: center;
            font-size: 0.75em;
            line-height: 1.15;
            white-space: pre-wrap;
            overflow-wrap: break-word;
        }
    </style>
</head>
<body>
    <div class="kop-surat">
        <table class="kop-table">
            <tr>
                @if ($perusahaan['logo_data_uri'] !== null)
                    <td class="kop-logo">
                        <img
                            class="logo"
                            src="{{ $perusahaan['logo_data_uri'] }}"
                            alt="Logo perusahaan"
                        >
                    </td>
                @endif

                <td class="kop-identitas">
                    <div class="nama-perusahaan">
                        {{ $perusahaan['nama'] }}
                    </div>

                    @if ($perusahaan['alamat'] !== null)
                        <div class="alamat-perusahaan">
                            {{ $perusahaan['alamat'] }}
                        </div>
                    @endif

                    <div class="kontak-perusahaan">
                        {{ implode(' | ', array_filter([$perusahaan['telepon'] ? 'Telp. '.$perusahaan['telepon'] : null, $perusahaan['email']])) }}
                    </div>
                    @if ($perusahaan['website'])
                        <div class="kontak-perusahaan">{{ $perusahaan['website'] }}</div>
                    @endif
                </td>
            </tr>
        </table>

        <div class="garis-kop"></div>
    </div>

    <div class="judul-surat">
        <h1>{{ $surat['judul_surat'] }}</h1>

        <div class="nomor-surat">
            Nomor: {{ $surat['nomor_surat'] }}
        </div>
    </div>

    <div class="narasi pembuka">{{ $surat['isi_pembuka'] }}</div>

    <table class="identitas-table">
        <tbody>
            <tr>
                <td class="kolom-label">Nama</td>
                <td class="kolom-pemisah">:</td>
                <td class="kolom-nilai">{{ $pemohon['nama'] }}</td>
            </tr>

            @if ($pengaturan['tampilkan_nip'])
                <tr>
                    <td class="kolom-label">NIP</td>
                    <td class="kolom-pemisah">:</td>
                    <td class="kolom-nilai">{{ $pemohon['nip'] ?? '-' }}</td>
                </tr>
            @endif

            @if ($pengaturan['tampilkan_jabatan'])
                <tr>
                    <td class="kolom-label">Jabatan</td>
                    <td class="kolom-pemisah">:</td>
                    <td class="kolom-nilai">{{ $pemohon['jabatan'] ?? '-' }}</td>
                </tr>
            @endif

            @if ($pengaturan['tampilkan_divisi'])
                <tr>
                    <td class="kolom-label">Divisi</td>
                    <td class="kolom-pemisah">:</td>
                    <td class="kolom-nilai">{{ $pemohon['divisi'] ?? '-' }}</td>
                </tr>
            @endif

            <tr>
                <td class="kolom-label">Jenis cuti</td>
                <td class="kolom-pemisah">:</td>
                <td class="kolom-nilai">{{ $pengajuan['jenis_cuti'] }}</td>
            </tr>

            <tr>
                <td class="kolom-label">Tanggal mulai</td>
                <td class="kolom-pemisah">:</td>
                <td class="kolom-nilai">{{ $pengajuan['tanggal_mulai_label'] }}</td>
            </tr>

            <tr>
                <td class="kolom-label">Tanggal selesai</td>
                <td class="kolom-pemisah">:</td>
                <td class="kolom-nilai">{{ $pengajuan['tanggal_selesai_label'] }}</td>
            </tr>

            <tr>
                <td class="kolom-label">Lama cuti</td>
                <td class="kolom-pemisah">:</td>
                <td class="kolom-nilai">{{ $pengajuan['jumlah_hari_label'] }}</td>
            </tr>

            <tr>
                <td class="kolom-label">Alasan</td>
                <td class="kolom-pemisah">:</td>
                <td class="kolom-nilai alasan">{{ $pengajuan['alasan'] }}</td>
            </tr>
        </tbody>
    </table>

    <div class="narasi penutup">{{ $surat['isi_penutup'] }}</div>

    <div style="text-align:right; margin-bottom:5pt;">{{ $surat['tempat_tanggal_terbit'] }}</div>
    @php
        $roles = match($pemohon['role'] ?? $pengajuan['role_pemohon'] ?? 'pegawai') {
            'kepala_bagian' => [],
            'atasan' => ['kepala_bagian'],
            default => ['atasan', 'kepala_bagian'],
        };
        $ttdList = collect($persetujuan_ttd ?? [])->keyBy('role');
    @endphp
    <table class="pengesahan">
        <tr>
            <td style="text-align:center; width:{{ 100 / (count($roles)+1) }}%;">
                <div>Pemohon</div>
                <div style="height:23mm; padding-top:2mm;"><img src="{{ $tanda_tangan['data_uri'] }}" style="max-width:38mm; max-height:20mm; width:auto; height:auto;"></div>
                <div class="nama-pemohon">{{ $tanda_tangan['nama'] }}</div>
                @if ($pengaturan['tampilkan_nip'] && $tanda_tangan['nip'])
                    <div class="nip-pemohon">NIP. {{ $tanda_tangan['nip'] }}</div>
                @endif
            </td>
            @foreach ($roles as $role)
                @php($ttd = $ttdList->get($role))
                <td style="text-align:center; width:{{ 100 / (count($roles)+1) }}%;">
                    <div>{{ $role === 'atasan' ? 'Atasan Langsung' : 'Kepala Bagian' }}</div>
                    <div style="height:23mm; padding-top:2mm;">
                        @if ($ttd)
                            <img src="{{ $ttd['data_uri'] }}" style="max-width:38mm; max-height:20mm; width:auto; height:auto;">
                        @endif
                    </div>
                    @if ($ttd)
                        <div class="nama-pemohon">{{ $ttd['nama'] }}</div>
                        @if ($pengaturan['tampilkan_nip'] && $ttd['nip'])
                            <div class="nip-pemohon">NIP. {{ $ttd['nip'] }}</div>
                        @endif
                        <div style="font-size:8pt;">{{ $ttd['status'] === 'partially_approved' ? 'Disetujui sebagian' : 'Disetujui' }} ({{ count($ttd['tanggal_disetujui']) }} hari)</div>
                        @if ($ttd['status'] === 'partially_approved')
                            <div style="font-size:7pt;">{{ implode(', ', $ttd['tanggal_disetujui']) }}</div>
                        @endif
                    @else
                        <div style="font-size:8pt;">Belum disetujui</div>
                    @endif
                </td>
            @endforeach
        </tr>
    </table>
    @if ($pengaturan['tampilkan_qr_code'] && $verifikasi['qr_code_data_uri'])
        <div style="margin-top:8pt; text-align:left;">
            <img src="{{ $verifikasi['qr_code_data_uri'] }}" style="width:18mm; height:18mm;">
            <div class="label-verifikasi">Pindai untuk verifikasi dokumen.</div>
        </div>
    @endif

    @if ($surat['footer_surat'] !== null)
        <div class="footer-surat">{{ $surat['footer_surat'] }}</div>
    @endif
</body>
</html>
