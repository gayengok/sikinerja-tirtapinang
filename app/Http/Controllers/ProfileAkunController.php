<?php

namespace App\Http\Controllers;

use App\Models\TandaTanganPengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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
        $foto = null;

        if ($pegawai && $pegawai->foto_profil) {
            $foto = '/storage/' . ltrim($pegawai->foto_profil, '/');
        } elseif (
            Schema::hasColumn($user->getTable(), 'foto') &&
            $user->foto
        ) {
            $foto = '/storage/' . ltrim($user->foto, '/');
        }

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

                if (array_key_exists('nip', $validated)) {
                    $dataPegawai['nip'] = $validated['nip'];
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

        if (!$pegawai && !Schema::hasColumn($user->getTable(), 'foto')) {
            return redirect()
                ->route('profile.index')
                ->with('error', 'Penyimpanan foto profil untuk akun ini belum tersedia.');
        }

        $validated = $request->validate([
            'foto' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ], [
            'foto.required' => 'Silakan pilih foto profil.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Foto harus JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $disk = Storage::disk('public');

        $model = $pegawai ?: $user;
        $column = $pegawai ? 'foto_profil' : 'foto';

        $oldPhoto = $model->{$column};

        $path = $validated['foto']->store(
            'foto-profil',
            'public'
        );

        if (!$path || !$disk->exists($path)) {
            return redirect()
                ->route('profile.index')
                ->with('error', 'Foto profil gagal disimpan.');
        }

        try {
            $model->{$column} = $path;
            $model->save();
        } catch (\Throwable $exception) {
            $disk->delete($path);

            report($exception);

            return redirect()
                ->route('profile.index')
                ->with('error', 'Gagal memperbarui foto profil.');
        }

        if (
            $oldPhoto &&
            $oldPhoto !== $path &&
            str_starts_with($oldPhoto, 'foto-profil/')
        ) {
            try {
                $disk->delete($oldPhoto);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect()
            ->route('profile.index')
            ->with('success', 'Foto profil berhasil diperbarui.');
    }
}