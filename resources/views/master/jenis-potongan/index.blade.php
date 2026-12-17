@extends('layouts.app')

@section('title', 'Jenis Potongan')

@section('content')
    <div class="master-potongan-page">


        <header class="master-potongan-heading">
            <div>
                <h1>
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    Jenis Potongan
                </h1>
                <p>Kelola daftar jenis potongan presensi &amp; pelanggaran kedisiplinan.</p>
            </div>
            <a href="{{ route('master.jenis-potongan.create') }}" class="master-potongan-add-desktop">
                <i class="fa-solid fa-plus"></i> Tambah Potongan
            </a>
        </header>

        <a href="{{ route('master.jenis-potongan.create') }}" class="master-potongan-add">
            <i class="fa-solid fa-plus"></i>
            <span>Tambah Potongan</span>
        </a>

        <section class="master-potongan-summary">
            <span class="master-potongan-summary-label">TOTAL KONFIGURASI</span>
            <div class="master-potongan-summary-main">
                <strong>{{ $jenisPotongans->total() }}</strong>
                <span>Aturan Potongan Aktif</span>
                <b><i class="fa-solid fa-circle"></i> Aktif</b>
            </div>
            <div class="master-potongan-summary-footer">
                <span>Peraturan Disiplin Kepegawaian</span>
                <strong>Tahun {{ now()->year }}</strong>
            </div>
        </section>

        <div class="master-potongan-search">
            <div><i class="fa-solid fa-magnifying-glass"></i><input type="search"
                    placeholder="Cari potongan atau jenis..."></div>
            <button type="button" aria-label="Filter"><i class="fa-solid fa-filter"></i></button>
        </div>

        <div class="master-potongan-table-wrap">
            <table class="master-potongan-table">
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Nama / Jenis Potongan</th>
                        <th scope="col">Kategori &amp; Deskripsi</th>
                        <th scope="col">Rentang Waktu</th>
                        <th scope="col">Potongan Tukin</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="master-potongan-actions-heading">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jenisPotongans as $jenis)
                        @php
                            $tipe = str_replace('_', ' ', ucfirst($jenis->tipe_pelanggaran));
                            $isAlpa = $jenis->tipe_pelanggaran === 'alpa';
                            $isTidakAbsen = $jenis->tipe_pelanggaran === 'tidak_absen';
                            $rentang =
                                $jenis->menit_min !== null || $jenis->menit_max !== null
                                    ? ($jenis->menit_min ?? 0) . ' – ' . ($jenis->menit_max ?? '∞') . ' menit'
                                    : '- (Tanpa Keterangan)';
                        @endphp
                        <tr>
                            <td><span
                                    class="master-potongan-table-number {{ $isAlpa ? 'is-alpa' : ($isTidakAbsen ? 'is-absen' : '') }}">{{ $loop->iteration + ($jenisPotongans->currentPage() - 1) * $jenisPotongans->perPage() }}</span>
                            </td>
                            <td>
                                <strong class="master-potongan-table-name">{{ $jenis->nama_potongan }}</strong>
                                <span
                                    class="master-potongan-table-category {{ $isAlpa ? 'is-alpa' : ($isTidakAbsen ? 'is-absen' : '') }}">{{ $tipe }}</span>
                            </td>
                            <td><span class="master-potongan-table-description">{{ $jenis->keterangan ?: '-' }}</span></td>
                            <td><span class="master-potongan-table-range">{{ $rentang }}</span></td>
                            <td>
                                <strong
                                    class="master-potongan-table-rate {{ $isAlpa ? 'is-alpa' : ($isTidakAbsen ? 'is-absen' : '') }}">{{ number_format((float) $jenis->persen_potongan, 2) }}%</strong>
                                <small class="master-potongan-table-rate-label">Potongan Tukin</small>
                            </td>
                            <td><span class="master-potongan-table-status"><i class="fa-solid fa-circle"></i> Aktif</span>
                            </td>
                            <td>
                                <div class="master-potongan-table-actions">
                                    <a href="{{ route('master.jenis-potongan.edit', $jenis) }}"
                                        aria-label="Edit {{ $jenis->nama_potongan }}" title="Edit"><i
                                            class="fa-regular fa-pen-to-square"></i></a>
                                    <form action="{{ route('master.jenis-potongan.destroy', $jenis) }}" method="POST"
                                        class="form-delete"
                                        data-confirm-message="Yakin ingin menghapus jenis potongan ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Hapus {{ $jenis->nama_potongan }}"
                                            title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="master-potongan-table-empty" colspan="7">Belum ada data jenis potongan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="master-potongan-list">
            @forelse ($jenisPotongans as $jenis)
                @php
                    $tipe = str_replace('_', ' ', ucfirst($jenis->tipe_pelanggaran));
                    $isAlpa = $jenis->tipe_pelanggaran === 'alpa';
                    $isTidakAbsen = $jenis->tipe_pelanggaran === 'tidak_absen';
                    $rentang =
                        $jenis->menit_min !== null || $jenis->menit_max !== null
                            ? ($jenis->menit_min ?? 0) . ' – ' . ($jenis->menit_max ?? '∞') . ' menit'
                            : '- (Tanpa Keterangan)';
                @endphp
                <article class="master-potongan-card {{ $isAlpa ? 'is-alpa' : ($isTidakAbsen ? 'is-absen' : '') }}">
                    <div class="master-potongan-card-head">
                        <span
                            class="master-potongan-number">{{ $loop->iteration + ($jenisPotongans->currentPage() - 1) * $jenisPotongans->perPage() }}</span>
                        <div class="master-potongan-name">
                            <h2>{{ $jenis->nama_potongan }}</h2>
                            <span>{{ $tipe }}</span>
                        </div>
                        <div class="master-potongan-rate">
                            <strong>{{ number_format((float) $jenis->persen_potongan, 2) }}%</strong>
                            <small>Potongan Tukin</small>
                        </div>
                    </div>
                    <div class="master-potongan-range">
                        <span>{{ $jenis->menit_min !== null || $jenis->menit_max !== null ? 'Rentang Menit:' : 'Rentang Waktu:' }}</span>
                        <strong>{{ $rentang }}</strong>
                    </div>
                    @if ($jenis->keterangan)
                        <p class="master-potongan-description">{{ $jenis->keterangan }}</p>
                    @endif
                    <div class="master-potongan-actions">
                        <a href="{{ route('master.jenis-potongan.edit', $jenis) }}"><i
                                class="fa-regular fa-pen-to-square"></i> Edit</a>
                        <form action="{{ route('master.jenis-potongan.destroy', $jenis) }}" method="POST"
                            class="form-delete" data-confirm-message="Yakin ingin menghapus jenis potongan ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit"><i class="fa-regular fa-trash-can"></i> Hapus</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="master-potongan-empty">
                    <i class="fa-regular fa-folder-open"></i>
                    <strong>Belum ada data jenis potongan.</strong>
                    <span>Tambahkan aturan potongan untuk mulai mengatur disiplin presensi.</span>
                </div>
            @endforelse
        </div>

        <aside class="master-potongan-note">
            <i class="fa-solid fa-circle-info"></i>
            <p><strong>Catatan:</strong> Potongan presensi akan otomatis mengurangi kalkulasi Tunjangan Kinerja (Tukin)
                bruto pegawai pada periode berjalan.</p>
        </aside>

        <div class="master-potongan-pagination">{{ $jenisPotongans->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/jenis-potongan/index.css') }}?v={{ file_exists(public_path('css/master/jenis-potongan/index.css')) ? filemtime(public_path('css/master/jenis-potongan/index.css')) : now()->timestamp }}">
@endpush
