@if ($izinLembur[$pegawai->id] ?? false)
    <form method="POST" class="attendance-overtime-form"
        action="{{ route('atasan.absensi.lembur', $pegawai) }}"
        data-employee="{{ $pegawai->nama }}">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggalDipilih->toDateString() }}">
        <button type="submit" class="attendance-overtime-action" title="Aktifkan lembur untuk {{ $pegawai->nama }}">
            <i class="fa-solid fa-business-time" aria-hidden="true"></i> Aktifkan Lembur
        </button>
    </form>
@endif
