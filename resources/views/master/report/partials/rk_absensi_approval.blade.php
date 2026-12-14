<section class="report-closing">
    <table class="attendance-summary">
        <tbody>
            @foreach ($summaryItems as [$label, $jumlah])
                <tr>
                    <th>{{ $label }}</th>
                    <td>{{ number_format($jumlah, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="approval-table">
        <tbody>
            <tr>
                <td>Diketahui Oleh;</td>
                <td>Diperiksa Oleh;</td>
                <td>Pangkal Pinang, {{ $tanggalCetak->copy()->locale('id')->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td><strong>Kabag.Umum &amp; Keuangan</strong></td>
                <td><strong>Plt. Kasi Umum, Hukum &amp; Personalia</strong></td>
                <td>Dibuat Oleh;</td>
            </tr>
            <tr>
                <td><div class="signature-space"></div></td>
                <td><div class="signature-space"></div></td>
                <td><strong>Pelaksana Adm Umum</strong></td>
            </tr>
            <tr>
                <td><strong>Amid Nurchaman, S.Kom</strong><span>NIK.690440068</span></td>
                <td><strong>Muzaki, S.E</strong><span>NIK.690440080</span></td>
                <td><div class="signature-space"></div></td>
            </tr>
            <tr>
                <td></td>
                <td></td>
                <td><strong>Rizky Arianto, S.H.</strong><span>NIK.690440100</span></td>
            </tr>
        </tbody>
    </table>

    <div class="director-approval">
        <strong>Mengetahui / Menyetujui,</strong>
        <strong>PERUMDA AIR MINUM TIRTA PINANG KOTA PANGKAL PINANG</strong>
        <span>Plt. Direktur</span>
        <div class="signature-space"></div>
        <strong>Ir. M. Agus Salim, S.T., M.T.</strong>
    </div>
</section>
