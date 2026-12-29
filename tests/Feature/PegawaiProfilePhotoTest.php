<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PegawaiProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    private function employee(string $role = 'pegawai', array $attributes = []): array
    {
        $user = User::factory()->create(['role' => $role]);
        $divisi = Divisi::firstOrCreate(['nama_divisi' => 'Operasional']);
        $jabatan = Jabatan::firstOrCreate(['divisi_id' => $divisi->id, 'nama_jabatan' => 'Staf']);
        $pegawai = Pegawai::create(array_merge([
            'user_id' => $user->id, 'nama' => $user->name, 'jabatan_id' => $jabatan->id,
            'status' => 'aktif', 'status_kepegawaian' => 'kontrak',
        ], $attributes));

        return [$user, $pegawai];
    }

    // Generate an actual PNG without depending on GD in the test runner.
    private function png(int $width = 512, int $height = 512): string
    {
        $chunk = fn ($type, $bytes) => pack('N', strlen($bytes)).$type.$bytes.pack('N', crc32($type.$bytes));
        return "\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$chunk('IDAT', gzcompress(str_repeat("\x00".str_repeat("\x10\x80\xaa", $width), $height)))
            .$chunk('IEND', '');
    }

    private function photo(int $width = 512): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('profil.png', $this->png($width));
    }

    public function test_photo_replacement_serves_the_image_without_public_storage_link(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->employee();
        $old = 'foto-profil/old.png';
        Storage::disk('public')->put($old, $this->png());
        $pegawai->update(['foto_profil' => $old]);

        $response = $this->actingAs($user)->putJson(route('pegawai.profile.foto'), [
            'foto_profil' => $this->photo(),
        ])->assertOk()->assertJsonPath('success', true);

        $pegawai->refresh();
        $url = ProfilePhotoService::url($pegawai);
        $response->assertJsonPath('foto_url', $url);
        $this->assertStringStartsWith('/foto-profil/pegawai/', $url);
        $this->assertNotSame($old, $pegawai->foto_profil);
        Storage::disk('public')->assertExists($pegawai->foto_profil);
        Storage::disk('public')->assertMissing($old);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('pegawai.profile.index'))->assertOk()
            ->assertSee('Sesuaikan Foto Profil')->assertSee($url)
            ->assertSee('Status Akun')->assertSee('Tipe Kerja')->assertSee('Pegawai Kontrak');
    }

    public function test_invalid_crop_preserves_existing_photo(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->employee();
        $old = 'foto-profil/old.png';
        Storage::disk('public')->put($old, $this->png());
        $pegawai->update(['foto_profil' => $old]);
        $this->actingAs($user)->putJson(route('pegawai.profile.foto'), [
            'foto_profil' => $this->photo(200),
        ])->assertUnprocessable()->assertJsonValidationErrors('foto_profil');
        $this->assertSame($old, $pegawai->fresh()->foto_profil);
        Storage::disk('public')->assertExists($old);
    }

    public function test_shared_old_file_is_not_deleted(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->employee();
        [, $other] = $this->employee();
        $old = 'foto-profil/shared.png';
        Storage::disk('public')->put($old, $this->png());
        $pegawai->update(['foto_profil' => $old]);
        $other->update(['foto_profil' => '/storage/'.$old]);
        $this->actingAs($user)->putJson(route('pegawai.profile.foto'), ['foto_profil' => $this->photo()])->assertOk();
        Storage::disk('public')->assertExists($old);
    }

    public function test_team_roles_and_master_use_the_same_photo_endpoint(): void
    {
        Storage::fake('public');
        foreach (['atasan', 'kepala_bagian', 'direktur'] as $role) {
            [$user, $pegawai] = $this->employee($role);
            $response = $this->actingAs($user)->postJson(route('profile.photo.update'), ['foto' => $this->photo()])->assertOk();
            $this->get($response->json('foto_url'))->assertOk();
            $this->assertSame(ProfilePhotoService::url($pegawai->fresh()), $response->json('foto_url'));
        }
        $master = User::factory()->create(['role' => 'master']);
        $response = $this->actingAs($master)->postJson(route('profile.photo.update'), ['foto' => $this->photo()])->assertOk();
        $this->get($response->json('foto_url'))->assertOk();
        Storage::disk('public')->assertExists($master->fresh()->getRawOriginal('foto'));
    }

    public function test_missing_or_unsafe_path_never_serves_an_unrelated_file(): void
    {
        Storage::fake('public');
        [$user, $pegawai] = $this->employee();
        Storage::disk('public')->put('absensi/secret.png', $this->png());
        $pegawai->update(['foto_profil' => 'absensi/secret.png']);
        $this->assertNull(ProfilePhotoService::url($pegawai));
        $this->actingAs($user)->get(route('profile.image', ['kind'=>'pegawai','id'=>$pegawai->id]))->assertForbidden();
        $pegawai->update(['foto_profil' => 'foto-profil/missing.png']);
        $this->get(ProfilePhotoService::url($pegawai))->assertNotFound();
    }

    public function test_photo_route_requires_login(): void
    {
        [, $pegawai] = $this->employee();
        $this->get(route('profile.image', ['kind'=>'pegawai','id'=>$pegawai->id]))->assertRedirect(route('login'));
    }
}
