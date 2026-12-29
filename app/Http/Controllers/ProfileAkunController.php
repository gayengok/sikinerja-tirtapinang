<?php

namespace App\Http\Controllers;

use App\Models\TandaTanganPengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use App\Services\ProfilePhotoService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileAkunController extends Controller
{
    private const ROLES = [
        'master',
        'atasan',
        'kepala_bagian',
        'direktur',
    ];

    private const ROLES_TANDA_TANGAN = [
        'atasan',
        'kepala_bagian',
        'direktur',
    ];

    private function authorizeRole(Request $request): void
    {
        abort_unless(
            in_array($request->user()?->role, self::ROLES, true),
            403
        );
    }

    public function index(Request $request)
    {
        $this->authorizeRole($request);

        $user = $request->user()->loadMissing([
            'pegawai.jabatan.divisi',
            'pegawai.atasan',
        ]);

        $pegawai = $user->pegawai;
        $foto = ProfilePhotoService::url($pegawai, $user);

        $bolehKelolaTandaTangan = in_array(
            $user->role,
            self::ROLES_TANDA_TANGAN,
            true
        ) && $pegawai && $pegawai->status === 'aktif';

        $riwayat = collect();
        $tandaTanganAktif = null;

        if ($bolehKelolaTandaTangan) {
            $riwayat = TandaTanganPengguna::query()
                ->where('user_id', $user->id)
                ->orderByDesc('versi')
                ->get();

            $tandaTanganAktif = $riwayat->firstWhere('is_active', true);
        }

        return view('components.profile', compact(
            'user',
            'pegawai',
            'foto',
            'bolehKelolaTandaTangan',
            'riwayat',
            'tandaTanganAktif'
        ));
    }

    public function update(Request $request)
    {
        $this->authorizeRole($request);

        $user = $request->user();
        $pegawai = $user->pegawai;

        if ($request->input('profile_section') === 'password') {
            $validated = $request->validate([
                'password' => ['required', 'confirmed', Password::defaults()],
            ], [
                'password.required' => 'Kata sandi baru wajib diisi.',
                'password.confirmed' => 'Konfirmasi kata sandi tidak sesuai.',
            ]);

            $user->update(['password' => Hash::make($validated['password'])]);

            return redirect()->route('profile.index')
                ->with('success', 'Kata sandi berhasil diperbarui.');
        }

        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique($user->getTable(), 'email')
                    ->ignore($user->getKey(), $user->getKeyName()),
            ],
            'password' => [
                'nullable',
                'confirmed',
                Password::defaults(),
            ],
        ];

        if ($pegawai) {
            $rules['tanggal_lahir'] = ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'];
            $rules['nip'] = [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                Rule::unique('pegawais', 'nip')
                    ->ignore($pegawai->id),
            ];
        }

        $validated = $request->validate($rules, [
            'tanggal_lahir.date_format' => 'Format tanggal lahir tidak valid.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'nip.unique' => 'NIP sudah digunakan pegawai lain.',
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
        ]);

        DB::transaction(function () use ($user, $pegawai, $validated) {
            $user->name = $validated['name'];
            $user->email = $validated['email'];

            if (!empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }

            $user->save();

            if ($pegawai) {
                $dataPegawai = [
                    'nama' => $validated['name'],
                ];

                foreach (['nip', 'tanggal_lahir'] as $field) {
                    if (array_key_exists($field, $validated)) {
                        $dataPegawai[$field] = $validated[$field];
                    }
                }

                $pegawai->update($dataPegawai);
            }
        });

        return redirect()
            ->route('profile.index')
            ->with('success', 'Informasi akun berhasil diperbarui.');
    }

    public function updatePhoto(Request $request)
    {
        $this->authorizeRole($request);

        $user = $request->user();
        $pegawai = $user->pegawai;

        abort_unless($pegawai || Schema::hasColumn('users', 'foto'), 503);
        $validated = $request->validate([
            'foto' => ProfilePhotoService::RULES,
        ], ['foto.dimensions' => 'Potong foto menjadi ukuran 512 × 512 piksel.']);

        try {
            app(ProfilePhotoService::class)->replace($pegawai ?: $user, $validated['foto']);
        } catch (\Throwable $exception) {
            report($exception);
            return response()->json(['success' => false, 'message' => 'Foto profil gagal diperbarui.'], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil disimpan.',
            'foto_url' => ProfilePhotoService::url($pegawai, $user),
        ]);
    }
}
