@if ($attendance->detail_presensi)
    @php
        $punchEvidence = $attendance->buktiPresensi();
    @endphp
    <div style="display:flex;flex-wrap:wrap;gap:10px;margin:14px 0;">
        @foreach (['masuk' => 'Presensi masuk', 'pulang' => 'Presensi pulang'] as $kind => $heading)
            @php
                $evidence = $punchEvidence[$kind] ?? null;
            @endphp
            @if ($evidence)
                @php
                    $mode = match ($evidence['status'] ?? null) {
                        'hadir' => 'Bekerja Normal',
                        'dinas_luar' => 'Bekerja Di Luar',
                        'lembur' => 'Lembur',
                        'shift_1' => 'Shift I',
                        'shift_2' => 'Shift II',
                        'shift_3' => 'Shift III',
                        'izin' => 'Izin',
                        'alpa' => 'Tidak Hadir',
                        default => 'Tidak tersedia',
                    };
                    $office = $evidence['lokasi_kantor'] ?? null;
                    $location = ($evidence['di_luar_kantor'] ?? false)
                        ? 'Di luar area kantor'
                        : (\App\Models\Pegawai::LOKASI_KANTOR[$office] ?? 'Lokasi belum tersedia');
                @endphp
                <div style="flex:1 1 160px;min-width:0;padding:12px;border:1px solid #dbeaf0;border-radius:12px;background:#f2f8fb;overflow-wrap:anywhere;">
                    <small style="color:#60788a;">{{ $heading }}</small>
                    <strong style="display:block;color:#087ca7;margin:3px 0;">{{ $mode }}</strong>
                    <div style="font-size:13px;color:#445a6b;">{{ $location }}</div>
                    @if (isset($evidence['latitude'], $evidence['longitude']))
                        <small style="display:block;color:#60788a;">{{ number_format((float) $evidence['latitude'], 7, '.', '') }}, {{ number_format((float) $evidence['longitude'], 7, '.', '') }}</small>
                    @endif
                    @if (isset($evidence['akurasi_gps']))
                        <small style="display:block;color:#60788a;">Akurasi ±{{ number_format((float) $evidence['akurasi_gps'], 1, ',', '.') }} m</small>
                    @endif
                    @if (filled($evidence['keterangan'] ?? null))
                        <small style="display:block;color:#60788a;">{{ $evidence['keterangan'] }}</small>
                    @endif
                    @if (isset($reviewerRoute) && filled($evidence['foto_path'] ?? null))
                        @if (\Illuminate\Support\Facades\Storage::disk('public')->exists($evidence['foto_path']))
                            <a href="{{ route($reviewerRoute . '.absensi.foto', ['absensi' => $attendance, 'jenis' => $kind]) }}"
                                target="_blank" rel="noopener noreferrer"
                                style="display:inline-flex;gap:6px;align-items:center;margin-top:8px;color:#087ca7;font-weight:600;font-size:13px;">
                                <i class="fa-regular fa-image" aria-hidden="true"></i> Lihat foto {{ $kind }}
                            </a>
                        @else
                            <small style="display:block;color:#60788a;">Foto {{ $kind }} tidak ditemukan.</small>
                        @endif
                    @endif
                </div>
            @endif
        @endforeach
    </div>
@endif
