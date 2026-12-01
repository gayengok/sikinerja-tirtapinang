@extends(auth()->user()->role === 'pegawai' ? 'layouts.apps' : 'layouts.app')
@section('title', 'Detail Pengajuan Cuti')
@push('styles')
<link href="{{ asset('css/pegawai/cuti.css') }}" rel="stylesheet">
@endpush
@section('content')
<div class="cuti-page">
    <div class="cuti-page-header">
        <div class="cuti-page-heading">
            <a class="cuti-back-button" href="{{ route($prefix . 'index') }}" aria-label="Kembali"><i class="fa-solid fa-arrow-left"></i></a>
            <div><h1>Detail Pengajuan Cuti</h1><p>{{ $item->nomor_pengajuan ?? 'Draft' }}</p></div>
        </div>
    </div>
    <section class="cuti-panel mb-3">
        <div class="cuti-panel-header"><div class="cuti-panel-heading"><span class="cuti-panel-icon"><i class="fa-solid fa-calendar-days"></i></span><div><h2>{{ $item->jenisCuti?->nama }}</h2><p>{{ $item->status_label }}</p></div></div></div>
        <div class="cuti-panel-body">
            <div class="cuti-quota-row"><span>Periode</span><strong>{{ $item->tanggal_mulai->format('d/m/Y') }} - {{ $item->tanggal_selesai->format('d/m/Y') }}</strong></div>
            <div class="cuti-quota-row"><span>Jumlah diajukan</span><strong>{{ $item->jumlah_hari_diajukan }} hari</strong></div>
            <div class="cuti-quota-row"><span>Jumlah disetujui akhir</span><strong>{{ $item->jumlah_hari_disetujui }} hari</strong></div>
            <p class="mt-3"><strong>Alasan:</strong> {{ $item->alasan }}</p>
            <div class="d-flex flex-wrap gap-2">
                @if($item->suratPermohonanFinal)
                    <a class="btn btn-outline-primary" href="{{ route($prefix . 'surat', $item->id) }}"><i class="fa-solid fa-file-pdf"></i> Unduh Surat Permohonan</a>
                @endif
                @if($item->skCutiTerbit)
                    <a class="btn btn-primary" href="{{ route($prefix . 'sk', $item->id) }}"><i class="fa-solid fa-download"></i> Unduh SK {{ $item->skCutiTerbit->nomor_sk }}</a>
                @endif
            </div>
        </div>
    </section>
    <section class="cuti-panel mb-3">
        <div class="cuti-panel-header"><div class="cuti-panel-heading"><span class="cuti-panel-icon"><i class="fa-solid fa-users"></i></span><div><h2>Riwayat Persetujuan</h2><p>Keputusan setiap tahapan</p></div></div></div>
        <div class="cuti-panel-body">
            @forelse($item->persetujuans as $p)
                <div class="border rounded p-3 mb-2">
                    <strong>{{ $p->role_label }} - {{ $p->approver?->nama }}</strong>
                    <p class="mb-1">{{ $p->status_label }}</p>
                    <p class="mb-1">Disetujui: {{ $p->jumlah_hari_disetujui }} hari | Ditolak: {{ $p->jumlah_hari_ditolak }} hari</p>
                    @if($p->catatan)<p class="mb-0">Catatan: {{ $p->catatan }}</p>@endif
                </div>
            @empty
                <p>Belum ada tahapan persetujuan.</p>
            @endforelse
        </div>
    </section>
    <section class="cuti-panel">
        <div class="cuti-panel-header"><div class="cuti-panel-heading"><span class="cuti-panel-icon"><i class="fa-solid fa-list-check"></i></span><div><h2>Rincian Tanggal</h2><p>Status setiap tanggal cuti</p></div></div></div>
        <div class="cuti-panel-body">
            @php
                $labels = ['pending' => 'Menunggu Persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'excluded' => 'Tidak Dihitung', 'cancelled' => 'Dibatalkan'];
                $colors = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'excluded' => 'secondary', 'cancelled' => 'secondary'];
            @endphp
            @forelse($item->details->sortBy('tanggal') as $detail)
                <div class="cuti-quota-row"><span>{{ $detail->tanggal->format('d/m/Y') }}</span><span class="badge bg-{{ $colors[$detail->status] ?? 'secondary' }}">{{ $labels[$detail->status] ?? 'Tidak diketahui' }}</span></div>
            @empty
                <p>Belum ada rincian tanggal.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
