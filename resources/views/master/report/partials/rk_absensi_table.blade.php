<div class="master-attendance-report__table-wrap">
    <table class="master-attendance-report__table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Pegawai</th>
                <th>Jabatan</th>
                <th>Divisi / Bagian</th>
                <th>Hadir</th>
                <th>Terlambat</th>
                <th>Izin</th>
                <th>Tidak Hadir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pegawais as $pegawai)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        <strong>{{ $pegawai->nama }}</strong>
                        @if ($pegawai->nip)
                            <small>{{ $pegawai->nip }}</small>
                        @endif
                    </td>
                    <td>{{ $pegawai->jabatan?->nama_jabatan ?? '-' }}</td>
                    <td>{{ $pegawai->jabatan?->divisi?->nama_divisi ?? '-' }}</td>
                    <td>{{ $pegawai->jumlah_hadir }}</td>
                    <td>{{ $pegawai->jumlah_terlambat }}</td>
                    <td>{{ $pegawai->jumlah_izin }}</td>
                    <td>{{ $pegawai->jumlah_tidak_hadir }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="master-attendance-report__empty">
                        Belum ada data pegawai atau absensi untuk periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($pegawais->isNotEmpty())
            <tfoot>
                <tr>
                    <th colspan="4">TOTAL</th>
                    <th>{{ $totalHadir }}</th>
                    <th>{{ $totalTerlambat }}</th>
                    <th>{{ $totalIzin }}</th>
                    <th>{{ $totalTidakHadir }}</th>
                </tr>
            </tfoot>
        @endif
    </table>
</div>
