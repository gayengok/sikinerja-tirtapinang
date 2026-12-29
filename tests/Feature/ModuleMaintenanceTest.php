<?php

namespace Tests\Feature;

use App\Http\Middleware\ModuleMaintenance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role): User
    {
        return User::create([
            'name' => 'Maintenance test',
            'email' => $role.'-maintenance@example.test',
            'password' => bcrypt('password'),
            'role' => $role,
        ]);
    }

    public function test_requested_pages_are_maintained_for_the_correct_roles(): void
    {
        config(['module-maintenance.enabled' => true]);
        foreach ([
            'kepala_bagian' => [
                '/kepala-bagian/penilaian-atasan',
                '/kepala-bagian/penilaian-atasan/2/nilai',
                '/kepala-bagian/laporan?status=diajukan',
                '/kepala-bagian/laporan-harian/create',
            ],
            'atasan' => [
                '/atasan/penilaian-kpi/4/nilai',
                '/atasan/laporan',
                '/atasan/laporan-harian',
                '/atasan/laporan-harian/create',
                '/atasan/hasil-penilaian',
            ],
            'pegawai' => ['/pegawai/laporan-harian/create'],
        ] as $role => $paths) {
            $this->actingAs($this->account($role));
            foreach ($paths as $path) {
                $this->get($path)
                    ->assertStatus(503)
                    ->assertHeader('Retry-After', '300')
                    ->assertSee('Pemeliharaan berlangsung')
                    ->assertSee('Sedang dalam pemeliharaan')
                    ->assertDontSee('class="mm-header"', false)
                    ->assertSee('Kembali ke Beranda')
                    ->assertSee('Kembali ke Halaman Sebelumnya')
                    ->assertDontSee('Coba Lagi')
                    ->assertSee('Buka presensi saya');
            }
        }
    }

    public function test_report_maintenance_back_link_is_safe_and_writes_are_blocked(): void
    {
        config(['module-maintenance.enabled' => true]);
        $this->actingAs($this->account('atasan'));
        $previous = route('atasan.pegawai.index');
        $path = '/atasan/laporan-harian/create';

        $this->withHeader('Referer', $previous)->get($path)
            ->assertStatus(503)
            ->assertSee('href="'.$previous.'" class="mm-button mm-secondary"', false);

        $dashboard = route('atasan.dashboard');
        $this->withHeader('Referer', 'https://example.net/')->get($path)
            ->assertStatus(503)
            ->assertSee('href="'.$dashboard.'" class="mm-button mm-secondary"', false);
        $this->withHeader('Referer', route('atasan.laporan-harian.create'))->get($path)
            ->assertStatus(503)
            ->assertSee('href="'.$dashboard.'" class="mm-button mm-secondary"', false);

        $this->postJson('/atasan/laporan-harian', [])->assertStatus(503)
            ->assertJson(['module' => 'Laporan Harian']);
        $this->assertDatabaseCount('laporan_harians', 0);
        foreach (['index', 'create', 'store', 'show', 'edit', 'update', 'destroy', 'ajukan', 'image'] as $action) {
            $this->assertSame('Laporan Harian', ModuleMaintenance::moduleFor('atasan.laporan-harian.'.$action));
        }
    }

    public function test_writes_are_temporarily_blocked_without_modifying_records(): void
    {
        config(['module-maintenance.enabled' => true]);
        $this->actingAs($this->account('atasan'))
            ->postJson('/atasan/penilaian-kpi/999999', [])
            ->assertStatus(503)
            ->assertJson(['module' => 'Penilaian KPI']);
        $this->assertDatabaseCount('penilaian_kpis', 0);
    }

    public function test_maintenance_does_not_replace_role_authorization_or_unrelated_routes(): void
    {
        config(['module-maintenance.enabled' => true]);
        $this->get('/atasan/laporan')->assertRedirect(route('login'));
        $this->actingAs($this->account('pegawai'))->get('/atasan/laporan')->assertForbidden();
        $this->assertNull(ModuleMaintenance::moduleFor('pegawai.absensi.index'));
        $this->assertNull(ModuleMaintenance::moduleFor('atasan.absensi.verifikasi'));
        $this->assertNull(ModuleMaintenance::moduleFor('kepala_bagian.dashboard'));
        $this->assertNull(ModuleMaintenance::moduleFor('atasan.penilaian-kpi.index'));
        $this->assertNull(ModuleMaintenance::moduleFor('pegawai.laporan-harian.show'));
        $this->get('/up')->assertOk();
    }

    public function test_switch_restores_regular_routing(): void
    {
        config(['module-maintenance.enabled' => false]);
        $this->assertNull(ModuleMaintenance::moduleFor('atasan.penilaian-kpi.create'));
        $this->actingAs($this->account('atasan'))
            ->get('/atasan/penilaian-kpi/999999/nilai')
            ->assertNotFound();
    }
}
