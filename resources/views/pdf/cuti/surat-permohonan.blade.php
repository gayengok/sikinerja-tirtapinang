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

        .tanggal-surat {
            text-align: right;
            margin-bottom: 8pt;
        }

        .tujuan-surat {
            margin-bottom: 10pt;
        }

        .perihal-surat {
            margin-bottom: 8pt;
        }

        .narasi {
            text-align: justify;
            overflow-wrap: break-word;
            white-space: pre-wrap;
        }

        .pembuka {
            margin-bottom: 8pt;
        }

        .identitas-table {
            margin-bottom: 10pt;
            table-layout: fixed;
        }

        .identitas-table td {
            vertical-align: top;
            padding: 1.5pt 0;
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
            margin-top: 8pt;
            margin-bottom: 10pt;
        }

        .pengesahan {
            margin-top: 4pt;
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
    <div class="tanggal-surat">{{ $surat['tempat_tanggal_terbit'] }}</div>

    <div class="tujuan-surat">
        Kepada Yth.<br>
        Direktur {{ $perusahaan['nama'] }}<br>
        di Tempat
    </div>

    <div class="perihal-surat"><strong>Perihal: Permohonan Cuti</strong></div>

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

    @php
        $roles = match ($pemohon['role'] ?? $pengajuan['role_pemohon'] ?? 'pegawai') {
            'kepala_bagian' => [],
            'atasan' => ['kepala_bagian'],
            default => ['atasan', 'kepala_bagian'],
        };
        $ttdList = collect($persetujuan_ttd ?? [])->keyBy('role');
        $penandaTangan = [];
        foreach ($roles as $role) {
            $ttd = $ttdList->get($role);
            $penandaTangan[] = [
                'label' => 'Mengetahui,',
                'jabatan' => $ttd['jabatan'] ?? ($role === 'atasan' ? 'Atasan Langsung' : 'Kepala Bagian'),
                'data' => $ttd,
            ];
        }
        $penandaTangan[] = ['label' => 'Hormat Saya,', 'jabatan' => '', 'data' => $tanda_tangan];
        $baris = count($roles) === 2
            ? [[$penandaTangan[0], $penandaTangan[2]], [$penandaTangan[1]]]
            : [$penandaTangan];
    @endphp

    @foreach ($baris as $index => $items)
        <table class="pengesahan">
            <tr>
                @if (count($items) === 1 && count($roles) === 0)
                    <td style="width:50%;"></td>
                @elseif (count($items) === 1)
                    <td style="width:25%;"></td>
                @endif
                @foreach ($items as $item)
                    @php
                        $ttd = $item['data'];
                        $nama = $ttd['nama'] ?? '';
                        $ukuranNama = max(6, min(9, 9 * 34 / max(34, mb_strlen($nama))));
                        $ukuranJabatan = max(6, min(9, 9 * 36 / max(36, mb_strlen($item['jabatan']))));
                    @endphp
                    <td style="width:50%; text-align:center; padding:0 3pt;">
                        <div>{{ $item['label'] }}</div>
                        @if (count($items) === 2 || $item['jabatan'] !== '')
                            <div style="font-size:{{ $ukuranJabatan }}pt; height:12pt; white-space:nowrap;">{{ $item['jabatan'] ?: ' ' }}</div>
                        @endif
                        <div style="height:14mm; text-align:center;">
                            @if (!empty($ttd['data_uri']))
                                <img src="{{ $ttd['data_uri'] }}" style="max-width:45mm; max-height:13mm; width:auto; height:auto;">
                            @endif
                        </div>
                        @if ($ttd)
                            <div class="nama-pemohon" style="font-size:{{ $ukuranNama }}pt; white-space:nowrap;">{{ $nama }}</div>
                            @if ($pengaturan['tampilkan_nip'] && !empty($ttd['nip']))
                                <div class="nip-pemohon">NIP. {{ $ttd['nip'] }}</div>
                            @endif
                        @endif
                    </td>
                @endforeach
                @if (count($items) === 1 && count($roles) === 2)
                    <td style="width:25%;"></td>
                @endif
            </tr>
        </table>
    @endforeach
    @if ($pengaturan['tampilkan_qr_code'] && $verifikasi['qr_code_data_uri'])
        <div style="margin-top:8pt; text-align:left;">
            <img src="{{ $verifikasi['qr_code_data_uri'] }}" style="width:13mm; height:13mm;">
            <div class="label-verifikasi">Pindai untuk verifikasi dokumen.</div>
        </div>
    @endif

    @if ($surat['footer_surat'] !== null)
        <div class="footer-surat">{{ $surat['footer_surat'] }}</div>
    @endif
</body>
</html>
