<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterPegawaiIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_can_create_pegawai_with_nip(): void
    {
        [$master, $jabatan] = $this->buatMasterDanJabatan();
        $atasanUser = User::create([
            'name' => 'Atasan Operator',
            'email' => 'atasan.operator@example.test',
            'password' => 'password-atasan',
            'role' => 'atasan',
        ]);
        $atasan = Pegawai::create([
            'user_id' => $atasanUser->id,
            'nama' => 'Atasan Operator',
            'jabatan_id' => $jabatan->id,
            'status' => 'aktif',
        ]);

        $this->actingAs($master)
            ->get(route('master.pegawai.create'))
            ->assertOk()
            ->assertSee('name="nip"', false)
            ->assertSee('name="lokasi_absensi_kantor[]"', false)
            ->assertDontSee('name="lokasi_kantor"', false)
            ->assertSee('name="jenis_pegawai"', false)
            ->assertDontSee('name="shift_operator"', false)
            ->assertSee('name="lokasi_ipa_diizinkan[]"', false)
            ->assertSee('name="password"', false);

        $this->actingAs($master)
            ->post(route('master.pegawai.store'), [
                'nama' => 'Budi Santoso',
                'nip' => '1987654321',
                'email' => 'budi@example.test',
                'password' => 'rahasia123',
                'role' => 'pegawai',
                'jenis_pegawai' => 'operator',
                'lokasi_ipa_diizinkan' => ['bacang', 'pedindang'],
                'jabatan_id' => $jabatan->id,
                'status_kepegawaian' => 'tetap',
                'lokasi_kantor' => Pegawai::LOKASI_KANTOR_KOLONG_BACANG,
                'lokasi_absensi_kantor' => [
                    Pegawai::LOKASI_KANTOR_KOLOM_UTAMA,
                    Pegawai::LOKASI_KANTOR_KOLONG_BACANG,
                ],
                'atasan_id' => $atasan->id,
                'status' => 'aktif',
            ])
            ->assertRedirect(route('master.pegawai.index'));

        $pegawai = Pegawai::where('nip', '1987654321')->firstOrFail();
        $this->assertSame('Budi Santoso', $pegawai->nama);
        $this->assertSame('operator', $pegawai->jenis_pegawai);
        $this->assertSame('pegawai', $pegawai->user->role);
        $this->assertNull($pegawai->shift_operator);
        $this->assertSame(['bacang', 'pedindang'], $pegawai->lokasi_ipa_diizinkan);
        $this->assertSame(Pegawai::LOKASI_KANTOR_KOLOM_UTAMA, $pegawai->lokasi_kantor);
        $this->assertSame([
            Pegawai::LOKASI_KANTOR_KOLOM_UTAMA,
            Pegawai::LOKASI_KANTOR_KOLONG_BACANG,
        ], $pegawai->lokasi_absensi_kantor);
        $this->assertTrue(Hash::check('rahasia123', $pegawai->user->password));
    }

    public function test_master_can_update_nip_and_reset_pegawai_password(): void
    {
        [$master, $jabatan] = $this->buatMasterDanJabatan();
        $user = User::create([
            'name' => 'Pegawai Lama',
            'email' => 'pegawai@example.test',
            'password' => 'password-lama',
            'role' => 'direktur',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Pegawai Lama',
            'nip' => '1234567890',
            'jabatan_id' => $jabatan->id,
            'status' => 'aktif',
        ]);

        $this->actingAs($master)
            ->get(route('master.pegawai.edit', $pegawai))
            ->assertOk()
            ->assertSee('name="nip"', false)
            ->assertSee('name="lokasi_absensi_kantor[]"', false)
            ->assertDontSee('name="lokasi_kantor"', false)
            ->assertSee('name="jenis_pegawai"', false)
            ->assertDontSee('name="shift_operator"', false)
            ->assertSee('Reset Password');

        $this->actingAs($master)
            ->put(route('master.pegawai.update', $pegawai), [
                'nama' => 'Pegawai Baru',
                'nip' => '0987654321',
                'email' => 'pegawai@example.test',
                'password' => 'password-baru',
                'role' => 'direktur',
                'jenis_pegawai' => 'pegawai',
                'jabatan_id' => $jabatan->id,
                'status_kepegawaian' => 'tetap',
                'lokasi_absensi_kantor' => [Pegawai::LOKASI_KANTOR_KOLOM_UTAMA],
                'atasan_id' => '',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('master.pegawai.index'));

        $pegawai->refresh();
        $user->refresh();
        $this->assertSame('0987654321', $pegawai->nip);
        $this->assertSame('pegawai', $pegawai->jenis_pegawai);
        $this->assertNull($pegawai->shift_operator);
        $this->assertSame(Pegawai::LOKASI_KANTOR_KOLOM_UTAMA, $pegawai->lokasi_kantor);
        $this->assertTrue(Hash::check('password-baru', $user->password));
    }

    public function test_operator_can_be_created_without_a_fixed_shift(): void
    {
        [$master, $jabatan] = $this->buatMasterDanJabatan();
        $atasanUser = User::create([
            'name' => 'Atasan Operator',
            'email' => 'atasan.operator.tanpa.shift@example.test',
            'password' => 'password-atasan',
            'role' => 'atasan',
        ]);
        $atasan = Pegawai::create([
            'user_id' => $atasanUser->id,
            'nama' => 'Atasan Operator',
            'jabatan_id' => $jabatan->id,
            'status' => 'aktif',
        ]);

        $this->actingAs($master)
            ->post(route('master.pegawai.store'), [
                'nama' => 'Operator Tanpa Shift',
                'email' => 'operator.tanpa.shift@example.test',
                'password' => 'rahasia123',
                'role' => 'pegawai',
                'jenis_pegawai' => 'operator',
                'lokasi_ipa_diizinkan' => ['bacang'],
                'jabatan_id' => $jabatan->id,
                'lokasi_kantor' => Pegawai::LOKASI_KANTOR_KOLOM_UTAMA,
                'atasan_id' => $atasan->id,
                'status_kepegawaian' => 'tetap',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('master.pegawai.index'));

        $pegawai = Pegawai::where('nama', 'Operator Tanpa Shift')->firstOrFail();
        $this->assertNull($pegawai->shift_operator);
    }

    public function test_operator_requires_at_least_one_assigned_ipa(): void
    {
        [$master, $jabatan] = $this->buatMasterDanJabatan();

        $this->actingAs($master)
            ->from(route('master.pegawai.create'))
            ->post(route('master.pegawai.store'), [
                'nama' => 'Operator Tanpa Lokasi IPA',
                'email' => 'operator.tanpa.ipa@example.test',
                'password' => 'rahasia123',
                'role' => 'direktur',
                'jenis_pegawai' => 'operator',
                'jabatan_id' => $jabatan->id,
                'lokasi_kantor' => Pegawai::LOKASI_KANTOR_KOLOM_UTAMA,
                'atasan_id' => '',
                'status_kepegawaian' => 'tetap',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('master.pegawai.create'))
            ->assertSessionHasErrors('lokasi_ipa_diizinkan');
    }

    public function test_operator_must_use_the_pegawai_account_role(): void
    {
        [$master, $jabatan] = $this->buatMasterDanJabatan();

        $this->actingAs($master)
            ->from(route('master.pegawai.create'))
            ->post(route('master.pegawai.store'), [
                'nama' => 'Operator Role Tidak Sesuai',
                'email' => 'operator.role@example.test',
                'password' => 'rahasia123',
                'role' => 'direktur',
                'jenis_pegawai' => 'operator',
                'shift_operator' => 1,
                'lokasi_ipa_diizinkan' => ['bacang'],
                'jabatan_id' => $jabatan->id,
                'lokasi_kantor' => Pegawai::LOKASI_KANTOR_KOLOM_UTAMA,
                'atasan_id' => '',
                'status_kepegawaian' => 'tetap',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('master.pegawai.create'))
            ->assertSessionHasErrors('role');
    }

    public function test_nip_must_be_unique_when_creating_pegawai(): void
    {
        [$master, $jabatan] = $this->buatMasterDanJabatan();
        $user = User::create([
            'name' => 'Pegawai Terdaftar',
            'email' => 'terdaftar@example.test',
            'password' => 'password-lama',
            'role' => 'direktur',
        ]);
        Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Pegawai Terdaftar',
            'nip' => '111222333',
            'jabatan_id' => $jabatan->id,
            'status' => 'aktif',
        ]);

        $this->actingAs($master)
            ->from(route('master.pegawai.create'))
            ->post(route('master.pegawai.store'), [
                'nama' => 'Pegawai Duplikat',
                'nip' => '111222333',
                'email' => 'duplikat@example.test',
                'password' => 'rahasia123',
                'role' => 'direktur',
                'jenis_pegawai' => 'pegawai',
                'jabatan_id' => $jabatan->id,
                'status_kepegawaian' => 'tetap',
                'lokasi_kantor' => Pegawai::LOKASI_KANTOR_KOLOM_UTAMA,
                'atasan_id' => '',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('master.pegawai.create'))
            ->assertSessionHasErrors('nip');
    }

    public function test_master_cannot_assign_an_unknown_office_location(): void
    {
        [$master, $jabatan] = $this->buatMasterDanJabatan();

        $this->actingAs($master)
            ->from(route('master.pegawai.create'))
            ->post(route('master.pegawai.store'), [
                'nama' => 'Pegawai Lokasi Tidak Valid',
                'email' => 'lokasi.tidak.valid@example.test',
                'password' => 'rahasia123',
                'role' => 'direktur',
                'jenis_pegawai' => 'pegawai',
                'jabatan_id' => $jabatan->id,
                'status_kepegawaian' => 'tetap',
                'lokasi_kantor' => 'kantor_tidak_dikenal',
                'atasan_id' => '',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('master.pegawai.create'))
            ->assertSessionHasErrors('lokasi_kantor');

        $this->assertDatabaseMissing('pegawais', [
            'nama' => 'Pegawai Lokasi Tidak Valid',
        ]);
    }

    public function test_admin_pegawai_list_displays_nip(): void
    {
        [$master, $jabatan] = $this->buatMasterDanJabatan();
        $user = User::create([
            'name' => 'Pegawai Tampil',
            'email' => 'tampil@example.test',
            'password' => 'password-lama',
            'role' => 'pegawai',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Pegawai Tampil',
            'nip' => '987654321',
            'jenis_pegawai' => 'operator',
            'shift_operator' => 2,
            'jabatan_id' => $jabatan->id,
            'status' => 'aktif',
        ]);

        $this->actingAs($master)
            ->get(route('master.pegawai.index'))
            ->assertOk()
            ->assertSee('NIP')
            ->assertSee('987654321')
            ->assertSee('Jenis Pegawai')
            ->assertSee('Operator')
            ->assertDontSee('Shift 2')
            ->assertDontSee('Shift Operator')
            ->assertSee('IPA Bacang, IPA Pedindang');

        $this->actingAs($master)
            ->get(route('master.pegawai.show', $pegawai))
            ->assertOk()
            ->assertSee('Jenis Pegawai')
            ->assertSee('Operator')
            ->assertDontSee('Shift 2')
            ->assertDontSee('Shift Operator')
            ->assertSee('Lokasi IPA Diizinkan');
    }

    private function buatMasterDanJabatan(): array
    {
        $master = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password-admin',
            'role' => 'master',
        ]);
        $divisi = Divisi::create(['nama_divisi' => 'Umum']);
        $jabatan = Jabatan::create([
            'divisi_id' => $divisi->id,
            'nama_jabatan' => 'Direktur',
            'base_tukin' => 0,
        ]);

        return [$master, $jabatan];
    }
}
