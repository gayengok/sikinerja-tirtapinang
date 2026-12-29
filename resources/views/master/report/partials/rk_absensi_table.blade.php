<div class="master-attendance-report__table-wrap" @if($webReport ?? false) tabindex="0" role="region" aria-label="Tabel rekap absensi pegawai" @endif>
    <table class="master-attendance-report__table">
        <thead>
            <tr>
                <th rowspan="2">No.</th>
                <th rowspan="2">Nama Pegawai</th>
                <th colspan="3">Keterlambatan Absen Pagi</th>
                <th colspan="2">Yang Tidak Absen Pulang</th>
                <th colspan="6">Yang Tidak Masuk (Izin/Cuti)</th>
            </tr>
            <tr>
                <th>Terlambat</th>
                <th>Tidak Absen Pagi</th>
                <th>Jumlah</th>
                <th>Tanpa Absen Pulang</th>
                <th>Jumlah</th>
                <th>Izin</th>
                <th>Sakit</th>
                <th>Cuti</th>
                <th>Dinas Luar</th>
                <th>Tanpa Ket.</th>
                <th>Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pegawais as $pegawai)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $pegawai->nama }}</td>
                    <td>{{ $pegawai->jumlah_terlambat }}</td>
                    <td>{{ $pegawai->jumlah_tidak_absen_pagi }}</td>
                    <td>{{ $pegawai->jumlah_keterlambatan }}</td>
                    <td>{{ $pegawai->jumlah_tidak_absen_pulang }}</td>
                    <td>{{ $pegawai->jumlah_tidak_absen_pulang }}</td>
                    <td>{{ $pegawai->jumlah_izin }}</td>
                    <td>{{ $pegawai->jumlah_sakit }}</td>
                    <td>{{ $pegawai->jumlah_cuti }}</td>
                    <td>{{ $pegawai->jumlah_dinas_luar }}</td>
                    <td>{{ $pegawai->jumlah_tanpa_keterangan }}</td>
                    <td>{{ $pegawai->jumlah_tidak_masuk }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="master-attendance-report__empty">
                        Belum ada data pegawai atau absensi untuk periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($pegawais->isNotEmpty())
            <tfoot>
                <tr>
                    <th colspan="2">TOTAL</th>
                    <th>{{ $totalTerlambat }}</th>
                    <th>{{ $totalTidakAbsenPagi }}</th>
                    <th>{{ $totalKeterlambatan }}</th>
                    <th>{{ $totalTidakAbsenPulang }}</th>
                    <th>{{ $totalTidakAbsenPulang }}</th>
                    <th>{{ $totalIzin }}</th>
                    <th>{{ $totalSakit }}</th>
                    <th>{{ $totalCuti }}</th>
                    <th>{{ $totalDinasLuar }}</th>
                    <th>{{ $totalTanpaKeterangan }}</th>
                    <th>{{ $totalTidakMasuk }}</th>
                </tr>
            </tfoot>
        @endif
    </table>
</div>
