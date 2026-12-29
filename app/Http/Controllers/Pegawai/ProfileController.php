<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\TandaTanganPengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Services\ProfilePhotoService;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function index(Request $request)
    {
        $pegawai = $this->pegawaiLogin($request);

        $pegawai->load([
            'user',
            'jabatan.divisi',
            'atasan',
        ]);

        $riwayat = TandaTanganPengguna::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('versi')
            ->get();

        $tandaTanganAktif = $riwayat->firstWhere('is_active', true);

        return view('pegawai.profile.index', compact(
            'pegawai',
            'riwayat',
            'tandaTanganAktif'
        ));
    }

    public function update(Request $request)
    {
        $pegawai = $this->pegawaiLogin($request);
        $user = $request->user();

        if ($request->input('profile_section') === 'password') {
            $validated = $request->validate([
                'password' => ['required', 'string', 'min:6', 'confirmed'],
            ], [
                'password.required' => 'Kata sandi baru wajib diisi.',
                'password.min' => 'Kata sandi minimal 6 karakter.',
                'password.confirmed' => 'Konfirmasi kata sandi tidak sesuai.',
            ]);

            $user->update(['password' => Hash::make($validated['password'])]);

            return redirect()->route('pegawai.profile.index')
                ->with('success', 'Kata sandi berhasil diperbarui.');
        }

        $validated = $request->validate([
            'tanggal_lahir' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'nip' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('pegawais', 'nip')->ignore($pegawai->id),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => [
                'nullable',
                'string',
                'min:6',
                'confirmed',
            ],
        ], [
            'tanggal_lahir.date_format' => 'Format tanggal lahir tidak valid.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'nip.unique' => 'NIP sudah digunakan pegawai lain.',
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
        ]);

        DB::transaction(function () use ($pegawai, $user, $validated) {
            $dataUser = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (!empty($validated['password'])) {
                $dataUser['password'] = Hash::make($validated['password']);
            }

            $user->update($dataUser);

            $dataPegawai = ['nama' => $validated['name']];
            foreach (['nip', 'tanggal_lahir'] as $field) {
                if (array_key_exists($field, $validated)) {
                    $dataPegawai[$field] = $validated[$field];
                }
            }
            $pegawai->update($dataPegawai);
        });

        return redirect()
            ->route('pegawai.profile.index')
            ->with('success', 'Informasi akun berhasil diperbarui.');
    }

    public function updateFoto(Request $request)
    {
        $pegawai = $this->pegawaiLogin($request);

        $validated = $request->validate([
            'foto_profil' => ProfilePhotoService::RULES,
        ], ['foto_profil.dimensions' => 'Potong foto menjadi ukuran 512 × 512 piksel.']);

        try {
            app(ProfilePhotoService::class)->replace($pegawai, $validated['foto_profil']);
        } catch (\Throwable $exception) {
            report($exception);
            return response()->json(['success' => false, 'message' => 'Foto profil gagal diperbarui.'], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil disimpan.',
            'foto_url' => ProfilePhotoService::url($pegawai),
        ]);
    }

    private function pegawaiLogin(Request $request)
    {
        $pegawai = $request->user()->pegawai;

        abort_if(
            !$pegawai,
            403,
            'Data pegawai untuk akun Anda tidak ditemukan.'
        );

        return $pegawai;
    }
}
