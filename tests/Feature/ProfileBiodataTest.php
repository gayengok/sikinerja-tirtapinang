<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileBiodataTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_roles_can_save_birthdays_and_change_password_separately(): void
    {
        $divisi = Divisi::create(['nama_divisi' => 'Operasional']);
        $jabatan = Jabatan::create(['divisi_id' => $divisi->id, 'nama_jabatan' => 'Staf']);

        foreach (['pegawai', 'atasan', 'kepala_bagian', 'direktur'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $pegawai = Pegawai::create([
                'user_id' => $user->id,
                'nama' => $user->name,
                'nip' => 'NIP-'.$role,
                'jabatan_id' => $jabatan->id,
                'status' => 'aktif',
            ]);
            $prefix = $role === 'pegawai' ? 'pegawai.profile.' : 'profile.';
            $profile = route($prefix.'index');
            $update = route($prefix.'update');

            $this->actingAs($user)->get($profile)->assertOk()
                ->assertSee('Tanggal Lahir')->assertSee('Simpan Biodata')
                ->assertSee('Keamanan Akun')->assertSee('Simpan Kata Sandi');

            $oldHash = $user->password;
            $identity = ['name' => $user->name, 'email' => $user->email, 'nip' => $pegawai->nip];
            $this->put($update, $identity + ['tanggal_lahir' => '1995-05-12'])
                ->assertRedirect($profile)->assertSessionHasNoErrors();
            $this->assertSame('1995-05-12', $pegawai->fresh()->tanggal_lahir->format('Y-m-d'));
            $this->assertSame($oldHash, $user->fresh()->password);

            $this->put($update, $identity + ['tanggal_lahir' => now()->addDay()->toDateString()])
                ->assertSessionHasErrors('tanggal_lahir');
            $this->assertSame('1995-05-12', $pegawai->fresh()->tanggal_lahir->format('Y-m-d'));

            $this->put($update, ['profile_section' => 'password', 'password' => 'PasswordUji123!', 'password_confirmation' => 'berbeda'])
                ->assertSessionHasErrors('password');
            $this->assertSame($oldHash, $user->fresh()->password);

            $this->put($update, [
                'profile_section' => 'password',
                'password' => 'PasswordUji123!',
                'password_confirmation' => 'PasswordUji123!',
                'name' => 'Tidak boleh berubah',
                'tanggal_lahir' => '2000-01-01',
            ])->assertRedirect($profile)->assertSessionHasNoErrors();
            $this->assertTrue(Hash::check('PasswordUji123!', $user->fresh()->password));
            $this->assertSame($identity['name'], $user->fresh()->name);
            $this->assertSame('1995-05-12', $pegawai->fresh()->tanggal_lahir->format('Y-m-d'));
            $this->assertSame($identity['nip'], $pegawai->fresh()->nip);
        }
    }

    public function test_master_without_employee_record_has_separate_password_form(): void
    {
        $master = User::factory()->create(['role' => 'master']);
        $this->actingAs($master)->get(route('profile.index'))->assertOk()
            ->assertSee('Simpan Biodata')->assertSee('Simpan Kata Sandi')
            ->assertDontSee('name="tanggal_lahir"', false);
        $this->put(route('profile.update'), [
            'profile_section' => 'password',
            'password' => 'PasswordUji123!',
            'password_confirmation' => 'PasswordUji123!',
        ])->assertRedirect(route('profile.index'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('PasswordUji123!', $master->fresh()->password));
    }
}
