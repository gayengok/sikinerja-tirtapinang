<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class NewYearLoginPopupTest extends TestCase
{
    public function test_popup_is_available_during_wib_season_for_eligible_roles_and_marks_fresh_login(): void
    {
        $user = new User(['name' => 'Uji', 'email' => 'uji@example.test', 'role' => 'pegawai']);
        $this->actingAs($user);
        try {
            foreach (['2026-12-30 23:59:59' => false, '2026-12-31 00:00:00' => true, '2027-01-10 23:59:59' => true, '2027-01-11 00:00:00' => false] as $time => $visible) {
                $this->travelTo(Carbon::parse($time, 'Asia/Jakarta'));
                session()->flash('sikinerja_splash', 'login');
                $html = view('components.new-year-popup')->render();
                $this->assertSame($visible, str_contains($html, 'id="ny27-popup"'));
            }
            $this->travelTo(Carbon::parse('2027-01-05 12:00:00', 'Asia/Jakarta'));
            foreach (['pegawai', 'atasan', 'kepala_bagian'] as $role) {
                $user->role = $role;
                session()->flash('sikinerja_splash', 'login');
                $this->assertStringContainsString('id="ny27-popup"', view('components.new-year-popup')->render());
                session()->forget('sikinerja_splash');
                $this->assertStringContainsString('id="ny27-popup"', view('components.new-year-popup')->render());
                $this->assertStringContainsString('data-login="0"', view('components.new-year-popup')->render());
                session()->flash('sikinerja_splash', 'login');
                $this->assertStringContainsString('id="ny27-popup"', view('components.new-year-popup')->render());
                $this->assertStringContainsString('data-login="1"', view('components.new-year-popup')->render());
            }
            $user->role = 'master';
            $this->assertStringNotContainsString('id="ny27-popup"', view('components.new-year-popup')->render());
        } finally {
            $this->travelBack();
        }
    }
}
