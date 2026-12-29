<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use App\Support\TeamDashboardMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TeamDashboardNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_navigation_has_consistent_order_and_role_specific_destinations(): void
    {
        foreach (['atasan', 'kepala_bagian'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user);
            $manage = [
                'Kelola Pegawai',
                'Kelola Absen Pegawai',
                'Kelola Laporan Pegawai',
                'Hasil Penilaian Pegawai',
                'Persetujuan Cuti Pegawai',
            ];
            if ($role === 'kepala_bagian') {
                $manage[] = 'Rekap Data';
            }

            $this->assertSame($manage, array_column(TeamDashboardMenu::links($user), 'title'));
            $this->assertSame(['Beranda', 'Presensi Anda', 'Laporan Harian', ...$manage],
                array_column(TeamDashboardMenu::sidebarLinks($user), 'title'));

            $mobile = TeamDashboardMenu::mobileLinks($user);
            $this->assertSame(['Beranda', 'Presensi', 'Laporan Harian', 'Absen Pegawai', 'Laporan Pegawai'],
                array_column($mobile, 'title'));
            $this->assertSame([
                route($role.'.dashboard'),
                route($role.'.absensi-saya.index'),
                route($role.'.laporan-harian.create'),
                route($role.'.absensi.index'),
                route($role.'.laporan.index', $role === 'kepala_bagian' ? ['status' => 'diajukan'] : []),
            ], array_column($mobile, 'url'));
            $this->assertTrue(Str::is($mobile[1]['active'], $role.'.absensi-saya.index'));
            $this->assertFalse(Str::is($mobile[3]['active'], $role.'.absensi-saya.index'));
            $this->assertTrue(Str::is($mobile[3]['active'], $role.'.absensi.show'));
            $html = view('components.bottom-nav')->render();
            $this->assertSame(5, substr_count($html, 'class="nav-item"'));
            $this->assertStringContainsString('aria-label="Presensi Anda"', $html);
            $this->assertStringContainsString('aria-label="Laporan Harian"', $html);
            $this->assertStringContainsString('>Absen Tim<', $html);
            $this->assertStringContainsString('>Laporan Tim<', $html);
            $this->assertSame(5, substr_count($html, 'class="team-nav-label"'));
            $this->assertStringNotContainsString('team-nav-label-full', $html);
            $this->assertStringNotContainsString('team-nav-label-compact', $html);
            $this->assertSame('Proses pengajuan cuti tim Anda.', TeamDashboardMenu::links($user)[4]['description']);
            $sidebar = view('components.sidebar')->render();
            $this->assertStringNotContainsString('Cuti Saya', $sidebar);
            $this->assertStringNotContainsString('Atur Jadwal Shift', $sidebar);
            foreach ($manage as $title) {
                $this->assertStringContainsString($title, $sidebar);
            }
        }
    }

    public function test_employee_mobile_navigation_uses_presensi_and_laporan_harian_labels(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pegawai']));
        $html = view('components.bottom-nav')->render();
        $this->assertSame(4, substr_count($html, 'class="nav-item"'));
        $this->assertStringContainsString('>Laporan Harian<', $html);
        $this->assertStringContainsString('>Presensi<', $html);
        $this->assertStringNotContainsString('>Absensi<', $html);
    }

    public function test_team_profile_has_employee_style_and_own_calendar_and_leave_routes(): void
    {
        foreach (['atasan', 'kepala_bagian'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $user->setRelation('pegawai', new Pegawai());
            $this->actingAs($user);

            $html = view('components.navbar')->render();
            $this->assertStringContainsString('team-profile-dropdown', $html);
            $this->assertStringContainsString(route($role.'.absensi-saya.kalender-kerja'), $html);
            $this->assertStringContainsString(route($role.'.cuti.index'), $html);
            $this->assertStringContainsString('>Logout<', $html);
            $this->assertStringNotContainsString('>Keluar<', $html);
        }
    }
}
