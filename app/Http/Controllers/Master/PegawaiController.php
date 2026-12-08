<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PegawaiController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $role = (string) $request->query('role', 'semua');
        $sort = (string) $request->query('sort', 'nama_asc');

        if (! in_array($role, ['semua', 'atasan', 'kepala_bagian', 'direktur', 'pegawai'], true)) {
            $role = 'semua';
        }

        if (! in_array($sort, ['nama_asc', 'nama_desc', 'terbaru', 'terlama'], true)) {
            $sort = 'nama_asc';
        }

        $query = Pegawai::with(['user', 'jabatan.divisi', 'atasan']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhereHas('user', fn($u) => $u->where('email', 'like', "%{$search}%"))
                    ->orWhereHas('jabatan', function ($j) use ($search) {
                        $j->where('nama_jabatan', 'like', "%{$search}%")
                            ->orWhereHas('divisi', fn($d) => $d->where('nama_divisi', 'like', "%{$search}%"));
                    });
            });
        }

        if ($role !== 'semua') {
            $query->whereHas('user', fn($u) => $u->where('role', $role));
        }

        match ($sort) {
            'nama_desc' => $query->orderByDesc('nama'),
            'terbaru' => $query->orderByDesc('id'),
            'terlama' => $query->orderBy('id'),
            default => $query->orderBy('nama'),
        };

        $pegawais = $query->orderBy('id')->paginate(10)->withQueryString();

        $roleCounts = [
            'atasan' => Pegawai::whereHas('user', fn($q) => $q->where('role', 'atasan'))->count(),
            'kepalaBagian' => Pegawai::whereHas('user', fn($q) => $q->where('role', 'kepala_bagian'))->count(),
            'direktur' => Pegawai::whereHas('user', fn($q) => $q->where('role', 'direktur'))->count(),
            'pegawai' => Pegawai::whereHas('user', fn($q) => $q->where('role', 'pegawai'))->count(),
        ];

        $totalPegawai = array_sum($roleCounts);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('master.pegawai.partials.results', compact('pegawais'))->render(),
                'total' => $pegawais->total(),
            ]);
        }

        return view('master.pegawai.index', compact('pegawais', 'roleCounts', 'totalPegawai', 'search', 'role', 'sort'));
    }

    public function create()
    {
        $divisis = Divisi::orderBy('nama_divisi')->get();
        $jabatans = Jabatan::with('divisi')->orderBy('nama_jabatan')->get();
        $atasans = $this->daftarAtasan();

        return view('master.pegawai.create', compact('divisis', 'jabatans', 'atasans'));
    }

    public function store(Request $request)
    {
        $validated = $this->validasi($request);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['nama'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
            ]);

            Pegawai::create([
                'user_id' => $user->id,
                'nama' => $validated['nama'],
                'nip' => $validated['nip'] ?? null,
                'jenis_pegawai' => $validated['jenis_pegawai'],
                'shift_operator' => $this->shiftOperator($validated),
                'lokasi_ipa_diizinkan' => $this->lokasiIpaDiizinkan($validated),
                'jabatan_id' => $validated['jabatan_id'],
                'lokasi_kantor' => $validated['lokasi_kantor'],
                'lokasi_absensi_kantor' => $validated['lokasi_absensi_kantor'] ?? [$validated['lokasi_kantor']],
                'atasan_id' => $validated['atasan_id'] ?? null,
                'tanggal_masuk' => $validated['tanggal_masuk'] ?? null,
                'status_kepegawaian' => $validated['status_kepegawaian'],
                'status' => $validated['status'],
            ]);
        });

        return redirect()
            ->route('master.pegawai.index')
            ->with('success', 'Pegawai berhasil ditambahkan.');
    }

    public function show(Pegawai $pegawai)
    {
        $pegawai->load(['user', 'jabatan.divisi', 'atasan', 'bawahans']);

        return view('master.pegawai.show', compact('pegawai'));
    }

    public function edit(Pegawai $pegawai)
    {
        $pegawai->load('user');
        $divisis = Divisi::orderBy('nama_divisi')->get();
        $jabatans = Jabatan::with('divisi')->orderBy('nama_jabatan')->get();
        $atasans = $this->daftarAtasan($pegawai->id);

        return view('master.pegawai.edit', compact('pegawai', 'divisis', 'jabatans', 'atasans'));
    }

    public function update(Request $request, Pegawai $pegawai)
    {
        $validated = $this->validasi($request, $pegawai);

        DB::transaction(function () use ($validated, $pegawai) {
            $userData = [
                'name' => $validated['nama'],
                'email' => $validated['email'],
                'role' => $validated['role'],
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $pegawai->user()->update($userData);

            $pegawai->update([
                'nama' => $validated['nama'],
                'nip' => $validated['nip'] ?? null,
                'jenis_pegawai' => $validated['jenis_pegawai'],
                'shift_operator' => $this->shiftOperator($validated),
                'lokasi_ipa_diizinkan' => $this->lokasiIpaDiizinkan($validated),
                'jabatan_id' => $validated['jabatan_id'],
                'lokasi_kantor' => $validated['lokasi_kantor'],
                'lokasi_absensi_kantor' => $validated['lokasi_absensi_kantor'] ?? [$validated['lokasi_kantor']],
                'atasan_id' => $validated['atasan_id'] ?? null,
                'tanggal_masuk' => $validated['tanggal_masuk'] ?? null,
                'status_kepegawaian' => $validated['status_kepegawaian'],
                'status' => $validated['status'],
            ]);
        });

        return redirect()
            ->route('master.pegawai.index')
            ->with('success', 'Data pegawai berhasil diperbarui.');
    }

    public function destroy(Pegawai $pegawai)
    {
        $jumlahBawahan = $pegawai->bawahans()->count();

        if ($jumlahBawahan > 0) {
            return redirect()
                ->route('master.pegawai.index')
                ->with('error', "Pegawai tidak dapat dihapus karena masih menjadi atasan bagi {$jumlahBawahan} pegawai lain.");
        }

        DB::transaction(function () use ($pegawai) {
            $user = $pegawai->user;
            $pegawai->delete();
            $user?->delete();
        });

        return redirect()
            ->route('master.pegawai.index')
            ->with('success', 'Pegawai berhasil dihapus.');
    }

    private function validasi(Request $request, ?Pegawai $pegawai = null): array
    {
        $emailRule = $pegawai
            ? Rule::unique('users', 'email')->ignore($pegawai->user_id)
            : 'unique:users,email';

        $nipRule = Rule::unique('pegawais', 'nip');

        if ($pegawai) {
            $nipRule->ignore($pegawai->id);
        }

        $atasanExcludeRule = $pegawai ? Rule::notIn([$pegawai->id]) : Rule::notIn([]);

        $rules = [
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:50', $nipRule],
            'email' => ['required', 'email', 'max:255', $emailRule],
            'password' => [$pegawai ? 'nullable' : 'required', 'string', 'min:6'],
            'role' => [
                'required',
                Rule::in(['pegawai', 'atasan', 'kepala_bagian', 'direktur']),
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->input('jenis_pegawai') === 'operator' && $value !== 'pegawai') {
                        $fail('Operator harus menggunakan peran akun Pegawai.');
                    }
                },
            ],
            'jenis_pegawai' => ['required', Rule::in(array_keys(Pegawai::JENIS_PEGAWAI))],
            'shift_operator' => [
                'nullable',
                'required_if:jenis_pegawai,operator',
                Rule::in(array_keys(Pegawai::SHIFT_OPERATOR)),
            ],
            'lokasi_ipa_diizinkan' => [
                'nullable',
                'required_if:jenis_pegawai,operator',
                'array',
                'min:1',
                'max:2',
            ],
            'lokasi_ipa_diizinkan.*' => [
                'required',
                'distinct',
                Rule::in(array_keys(Pegawai::LOKASI_IPA)),
            ],
            'jabatan_id' => ['required', 'exists:jabatans,id'],
            'lokasi_kantor' => ['nullable', Rule::in(array_keys(Pegawai::LOKASI_KANTOR))],
            'lokasi_absensi_kantor' => ['required_without:lokasi_kantor', 'array', 'min:1'],
            'lokasi_absensi_kantor.*' => ['required', Rule::in(array_keys(Pegawai::LOKASI_KANTOR))],
            'atasan_id' => [
                in_array($request->input('role'), ['pegawai', 'atasan'], true) ? 'required' : 'nullable',
                'exists:pegawais,id',
                $atasanExcludeRule,
                function ($attribute, $value, $fail) use ($request) {
                    $role = $request->input('role');
                    $targetRole = match ($role) {
                        'pegawai' => 'atasan',
                        'atasan' => 'kepala_bagian',
                        'kepala_bagian' => 'direktur',
                        default => null,
                    };

                    if (! $targetRole) {
                        if ($value) {
                            $fail('Direktur tidak boleh memiliki atasan langsung.');
                        }

                        return;
                    }

                    if (! $value) {
                        return;
                    }

                    $jabatan = Jabatan::find($request->input('jabatan_id'));
                    $atasan = Pegawai::with('jabatan')->whereHas('user', function ($query) use ($targetRole) {
                        $query->where('role', $targetRole);
                    })->find($value);

                    if (! $jabatan || ! $atasan) {
                        $fail('Atasan langsung yang dipilih tidak valid.');

                        return;
                    }

                    if ($atasan->status !== 'aktif') {
                        $fail('Atasan langsung yang dipilih harus berstatus aktif.');

                        return;
                    }

                    if (
                        $targetRole !== 'direktur'
                        && (! $atasan->jabatan || $atasan->jabatan->divisi_id !== $jabatan->divisi_id)
                    ) {
                        $fail('Atasan langsung harus berasal dari divisi yang sama.');
                    }
                },
            ],
            'tanggal_masuk' => ['nullable', 'date'],
            'status_kepegawaian' => ['required', Rule::in(['tetap', 'kontrak'])],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ];

        $messages = [
            'nama.required' => 'Nama wajib diisi.',
            'nip.unique' => 'NIP sudah digunakan oleh pegawai lain.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role yang dipilih tidak valid.',
            'jenis_pegawai.required' => 'Jenis pegawai wajib dipilih.',
            'jenis_pegawai.in' => 'Jenis pegawai yang dipilih tidak valid.',
            'shift_operator.required_if' => 'Shift kerja wajib dipilih untuk Operator.',
            'shift_operator.in' => 'Shift Operator yang dipilih tidak valid.',
            'lokasi_ipa_diizinkan.required_if' => 'Pilih minimal satu lokasi IPA untuk Operator.',
            'lokasi_ipa_diizinkan.min' => 'Pilih minimal satu lokasi IPA untuk Operator.',
            'lokasi_ipa_diizinkan.max' => 'Operator hanya dapat ditempatkan pada dua lokasi IPA.',
            'lokasi_ipa_diizinkan.*.in' => 'Lokasi IPA yang dipilih tidak valid.',
            'jabatan_id.required' => 'Jabatan wajib dipilih.',
            'jabatan_id.exists' => 'Jabatan yang dipilih tidak valid.',
            'lokasi_kantor.in' => 'Lokasi kantor yang dipilih tidak valid.',
            'lokasi_absensi_kantor.required_without' => 'Pilih minimal satu lokasi untuk absensi.',
            'lokasi_absensi_kantor.min' => 'Pilih minimal satu lokasi untuk absensi.',
            'lokasi_absensi_kantor.*.in' => 'Lokasi absensi yang dipilih tidak valid.',
            'atasan_id.exists' => 'Atasan yang dipilih tidak valid.',
            'atasan_id.required' => 'Pegawai dan atasan wajib memiliki atasan langsung sesuai divisinya.',
            'atasan_id.not_in' => 'Pegawai tidak boleh menjadi atasan bagi dirinya sendiri.',
            'status_kepegawaian.required' => 'Status kepegawaian wajib dipilih.',
            'status_kepegawaian.in' => 'Status kepegawaian tidak valid.',
            'status.required' => 'Status wajib dipilih.',
        ];

        $validated = $request->validate($rules, $messages);
        $lokasiAbsensi = $validated['lokasi_absensi_kantor']
            ?? [$validated['lokasi_kantor']];
        $validated['lokasi_absensi_kantor'] = array_values($lokasiAbsensi);
        $validated['lokasi_kantor'] = $validated['lokasi_absensi_kantor'][0];

        return $validated;
    }

    private function shiftOperator(array $validated): ?int
    {
        return $validated['jenis_pegawai'] === 'operator'
            ? (int) $validated['shift_operator']
            : null;
    }

    private function lokasiIpaDiizinkan(array $validated): ?array
    {
        return $validated['jenis_pegawai'] === 'operator'
            ? array_values($validated['lokasi_ipa_diizinkan'])
            : null;
    }

    private function daftarAtasan(?int $exceptPegawaiId = null)
    {
        $query = Pegawai::whereHas('user', function ($q) {
            $q->whereIn('role', ['atasan', 'kepala_bagian', 'direktur']);
        })
            ->where('status', 'aktif')
            ->with(['user', 'jabatan']);

        if ($exceptPegawaiId) {
            $query->where('id', '!=', $exceptPegawaiId);
        }

        return $query->orderBy('nama')->get();
    }
}
