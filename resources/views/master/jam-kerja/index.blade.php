@extends('layouts.app')

@section('title', $jenisJadwal === 'shift' ? 'Jam Shift' : 'Jam Normal')

@section('content')
    <div class="master-jam-kerja-page">


        <header class="master-jam-kerja-heading">
            <div>
                <h1>
                    <i class="fa-solid fa-clock"></i>
                    {{ $jenisJadwal === 'shift' ? 'Jam Shift' : 'Jam Normal' }}
                </h1>
                <p>{{ $jenisJadwal === 'shift' ? 'Kelola jadwal Shift 1–3 untuk Operator.' : 'Kelola jadwal jam kerja normal.' }}</p>
            </div>
            <a href="{{ route('master.jam-kerja.create', ['jenis_jadwal' => $jenisJadwal]) }}" class="master-jam-kerja-add-desktop">
                <i class="fa-solid fa-plus"></i> Tambah Jadwal
            </a>
        </header>

        <a href="{{ route('master.jam-kerja.create', ['jenis_jadwal' => $jenisJadwal]) }}" class="master-jam-kerja-add">
            <i class="fa-solid fa-plus"></i>
            <span>Tambah Jadwal</span>
        </a>
        <div class="master-jam-kerja-filters" aria-label="Filter hari">
            @foreach (['Semua Hari', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $hari)
                <span class="{{ $hari === 'Semua Hari' ? 'active' : '' }}">{{ $hari }}</span>
            @endforeach
        </div>

        <div class="master-jam-kerja-list-head">
            <span>DAFTAR JAM KERJA AKTIF</span>
            <span>{{ $jamKerjas->total() }} JADWAL</span>
        </div>

        <div class="master-jam-kerja-table-wrap">
            <table class="master-jam-kerja-table">
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Hari / Jadwal</th>
                        <th scope="col">Target Jabatan</th>
                        <th scope="col">Rentang Absen Masuk</th>
                        <th scope="col">Rentang Absen Pulang</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="master-jam-kerja-table-actions-heading">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jamKerjas as $jam)
                        <tr>
                            <td><span
                                    class="master-jam-kerja-table-number">{{ $loop->iteration + ($jamKerjas->currentPage() - 1) * $jamKerjas->perPage() }}</span>
                            </td>
                            <td>
                                <span class="master-jam-kerja-table-day">{{ $jam->hari }}</span>
                                <small
                                    class="master-jam-kerja-table-day-note">{{ $jenisJadwal === 'shift' ? 'Shift ' . $jam->nomor_shift . ' (Operator)' : ($jam->hari === 'Jumat' ? 'Jadwal Khusus Hari Jumat' : 'Hari Kerja Reguler') }}</small>
                            </td>
                            <td><span
                                    class="master-jam-kerja-table-role">{{ $jam->jabatan->nama_jabatan ?? 'Semua Jabatan' }}</span>
                            </td>
                            <td>@include('master.jam-kerja.partials.window-display', ['jamKerja' => $jam, 'jenisJadwal' => 'masuk'])</td>
                            <td>@include('master.jam-kerja.partials.window-display', ['jamKerja' => $jam, 'jenisJadwal' => 'pulang'])</td>
                            <td><span class="master-jam-kerja-table-status"><i class="fa-solid fa-circle"></i> Aktif</span>
                            </td>
                            <td>
                                <div class="master-jam-kerja-table-actions">
                                    <a href="{{ route('master.jam-kerja.edit', ['jamKerja' => $jam, 'jenis_jadwal' => $jenisJadwal]) }}"
                                        aria-label="Ubah jadwal {{ $jam->hari }}" title="Ubah"><i
                                            class="fa-regular fa-pen-to-square"></i></a>
                                    <form action="{{ route('master.jam-kerja.destroy', ['jamKerja' => $jam, 'jenis_jadwal' => $jenisJadwal]) }}" method="POST"
                                        class="form-delete" data-confirm-message="Yakin ingin menghapus jam kerja ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Hapus jadwal {{ $jam->hari }}"
                                            title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="master-jam-kerja-table-empty" colspan="7">Belum ada data jam kerja.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="master-jam-kerja-list">
            @forelse ($jamKerjas as $jam)
                <article class="master-jam-kerja-card">
                    <div class="master-jam-kerja-card-body">
                        <div class="master-jam-kerja-card-top">
                            <span
                                class="master-jam-kerja-number">{{ $loop->iteration + ($jamKerjas->currentPage() - 1) * $jamKerjas->perPage() }}</span>
                            <div class="master-jam-kerja-day">
                                <h2>{{ $jam->hari }}</h2>
                                <p>{{ $jenisJadwal === 'shift' ? 'Shift ' . $jam->nomor_shift . ' (Operator)' : ($jam->hari === 'Jumat' ? 'Jadwal Khusus Hari Jumat' : 'Hari Kerja Reguler') }}</p>
                            </div>
                            <span class="master-jam-kerja-role">
                                {{ $jam->jabatan->nama_jabatan ?? 'Semua Jabatan' }}
                            </span>
                        </div>

                        <div class="master-jam-kerja-windows">
                            @include('master.jam-kerja.partials.window-display', ['jamKerja' => $jam, 'jenisJadwal' => 'masuk'])
                            @include('master.jam-kerja.partials.window-display', ['jamKerja' => $jam, 'jenisJadwal' => 'pulang'])
                        </div>

                        <div class="master-jam-kerja-actions">
                            <a href="{{ route('master.jam-kerja.edit', ['jamKerja' => $jam, 'jenis_jadwal' => $jenisJadwal]) }}" class="edit">
                                <i class="fa-solid fa-pen-to-square"></i> Ubah
                            </a>
                            <form action="{{ route('master.jam-kerja.destroy', ['jamKerja' => $jam, 'jenis_jadwal' => $jenisJadwal]) }}" method="POST" class="form-delete"
                                data-confirm-message="Yakin ingin menghapus jam kerja ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit">
                                    <i class="fa-regular fa-trash-can"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @empty
                <div class="master-jam-kerja-empty">
                    <i class="fa-regular fa-calendar-xmark"></i>
                    <strong>Belum ada data jam kerja.</strong>
                    <span>Tambahkan jadwal kerja untuk mulai mengatur presensi.</span>
                </div>
            @endforelse
        </div>

        <aside class="master-jam-kerja-note">
            <span><i class="fa-solid fa-circle-info"></i></span>
            <div>
                <strong>Ketentuan Jam &amp; Presensi Kerja</strong>
                <p>Jam buka dan batas absen masuk serta jam buka dan tutup absen pulang diatur manual pada form
                    jadwal. Toleransi keterlambatan tetap digunakan terpisah. Presensi di luar rentang akan ditolak.</p>
            </div>
        </aside>

        <div class="master-jam-kerja-pagination">{{ $jamKerjas->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/jam-kerja/index.css') }}?v={{ file_exists(public_path('css/master/jam-kerja/index.css')) ? filemtime(public_path('css/master/jam-kerja/index.css')) : now()->timestamp }}">
@endpush
