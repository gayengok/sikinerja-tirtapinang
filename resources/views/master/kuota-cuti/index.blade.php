@extends('layouts.app')

@section('title', 'Kuota Cuti')

@section('content')
<div class="master-potongan-page">
    <header class="master-potongan-heading">
        <div>
            <h1>Master Kuota Cuti</h1>
            <p>Kelola kuota dan penyesuaian cuti pegawai.</p>
        </div>
    </header>

    @foreach(['success', 'error'] as $type)
        @if(session($type))
            <p role="alert">{{ session($type) }}</p>
        @endif
    @endforeach

    @if($errors->any())
        <div role="alert">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('master.kuota-cuti.store') }}" style="margin-bottom:20px">
        @csrf
        <button type="submit">Sinkronisasi Kuota</button>
        <p>Kuota tahunan diberikan otomatis kepada pegawai yang memenuhi syarat.</p>
    </form>

    <details style="margin-bottom:20px">
        <summary>Tambah Kuota Manual</summary>
        <form method="POST" action="{{ route('master.kuota-cuti.manual') }}" style="display:grid;gap:10px;margin:12px 0">
            @csrf
            <label>Pegawai</label>
            <select name="pegawai_id" required>
                @foreach($pegawais as $pegawai)
                    <option value="{{ $pegawai->id }}">{{ $pegawai->nama }}</option>
                @endforeach
            </select>
            <label>Jenis cuti tahunan</label>
            <select name="jenis_cuti_id" required>
                @foreach($jenisCutis->where('periode_kuota', 'tahunan')->where('is_active', true) as $jenis)
                    <option value="{{ $jenis->id }}">{{ $jenis->nama }}</option>
                @endforeach
            </select>
            <label>Tahun</label>
            <input name="tahun" type="number" value="{{ now()->year }}" readonly required>
            <button type="submit">Terbitkan Kuota</button>
        </form>
    </details>

    <form method="GET"
          style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">

        <input type="search"
               name="search"
               value="{{ request('search') }}"
               placeholder="Cari pegawai atau jenis cuti">

        <select name="jenis_cuti_id">
            <option value="">Semua jenis cuti</option>
            @foreach($jenisCutis as $jenis)
                <option value="{{ $jenis->id }}"
                    @selected(request('jenis_cuti_id') == $jenis->id)>
                    {{ $jenis->nama }}
                </option>
            @endforeach
        </select>

        <input type="number"
               name="tahun"
               value="{{ request('tahun') }}"
               placeholder="Tahun"
               min="1900"
               max="9999">

        <select name="status">
            <option value="">Semua status</option>
            <option value="aktif"
                @selected(request('status') === 'aktif')>
                Aktif
            </option>
            <option value="nonaktif"
                @selected(request('status') === 'nonaktif')>
                Nonaktif
            </option>
        </select>

        <button type="submit">Filter</button>

        <a href="{{ route('master.kuota-cuti.index') }}">
            Reset
        </a>
    </form>

    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;text-align:left">
            <thead>
                <tr>
                    <th>Pegawai</th>
                    <th>Jenis Cuti</th>
                    <th>Periode</th>
                    <th>Dasar</th>
                    <th>Akumulasi</th>
                    <th>Penyesuaian</th>
                    <th>Total</th>
                    <th>Terpakai</th>
                    <th>Reservasi</th>
                    <th>Hangus</th>
                    <th>Sisa</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($kuotaCutis as $kuota)
                    <tr>
                        <td style="padding:12px">
                            {{ $kuota->pegawai?->nama ?? '-' }}
                            <small>
                                {{ $kuota->pegawai?->nip }}
                            </small>
                        </td>

                        <td>
                            {{ $kuota->jenisCuti?->nama ?? '-' }}
                        </td>

                        <td>{{ $kuota->kode_periode }}</td>
                        <td>{{ $kuota->kuota_dasar }}</td>
                        <td>{{ $kuota->kuota_akumulasi }}</td>
                        <td>{{ $kuota->kuota_penyesuaian }}</td>
                        <td>{{ $kuota->total_kuota }}</td>
                        <td>{{ $kuota->kuota_terpakai }}</td>
                        <td>{{ $kuota->kuota_direservasi }}</td>
                        <td>{{ $kuota->kuota_hangus }}</td>
                        <td>
                            <strong>{{ $kuota->sisa_kuota }}</strong>
                        </td>

                        <td>
                            {{ $kuota->dihapus_manual_pada ? 'Dihapus' : ($kuota->is_active ? 'Aktif' : 'Nonaktif') }}
                        </td>

                        <td style="padding:12px">
                            @if($kuota->is_active)
                                <details>
                                    <summary style="cursor:pointer">
                                        Penyesuaian
                                    </summary>

                                    <form method="POST"
                                          action="{{ route('master.kuota-cuti.penyesuaian', $kuota) }}"
                                          style="display:grid;gap:8px;min-width:220px;margin-top:10px">
                                        @csrf

                                        <input type="hidden"
                                               name="referensi"
                                               value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                                        <select name="jenis_penyesuaian" required>
                                            <option value="tambah">
                                                Tambah Kuota
                                            </option>
                                            <option value="kurang">
                                                Kurangi Kuota
                                            </option>
                                        </select>

                                        <input type="number"
                                               name="jumlah_hari"
                                               min="1"
                                               max="2147483647"
                                               placeholder="Jumlah hari"
                                               required>

                                        <textarea name="alasan"
                                                  maxlength="1000"
                                                  placeholder="Alasan penyesuaian"
                                                  required></textarea>

                                        <button type="submit"
                                                onclick="return confirm('Proses penyesuaian kuota?')">
                                            Simpan
                                        </button>
                                    </form>
                                </details>

                                @if(!$kuota->tanpa_batas && !$kuota->kuota_terpakai && !$kuota->kuota_direservasi)
                                    <details>
                                        <summary>Hapus Kuota</summary>
                                        <form method="POST" action="{{ route('master.kuota-cuti.destroy', $kuota) }}" onsubmit="return confirm('Hapus kuota secara permanen dari hak aktif?')">
                                            @csrf
                                            @method('DELETE')
                                            <textarea name="alasan" maxlength="1000" required placeholder="Alasan penghapusan"></textarea>
                                            <button type="submit">Hapus</button>
                                        </form>
                                    </details>
                                @endif
                                @if($kuota->kuota_direservasi == 0 && $kuota->tanggal_akhir_periode?->lessThan(today()))
                                    <form method="POST"
                                          action="{{ route('master.kuota-cuti.tutup', $kuota) }}"
                                          style="margin-top:10px"
                                          onsubmit="return confirm('Tutup periode kuota ini?')">
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit">
                                            Tutup Periode
                                        </button>
                                    </form>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" style="padding:20px;text-align:center">
                            Belum ada data kuota cuti.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $kuotaCutis->links() }}
</div>
@endsection
