<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SessionExpiredTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Route::post('/_test/expired-form', function () {
            Cache::put('expired-form-executed', true);
            return response('saved');
        })->middleware(['web', VerifyCsrfInSessionTest::class]);
    }

    private function signedIn(): User
    {
        return User::create([
            'name' => 'Sesi Uji', 'email' => 'expired@example.test',
            'password' => bcrypt('password'), 'role' => 'master',
        ]);
    }

    public function test_expired_form_signs_out_current_browser_and_displays_login_page(): void
    {
        $this->actingAs($this->signedIn())->withSession(['_token' => 'fresh-token', 'url.intended' => '/old']);
        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin', 'Sec-Fetch-Mode' => 'navigate'])
            ->post('/_test/expired-form', ['_token' => 'old-token'])
            ->assertStatus(419)->assertSee('Sesi Anda Telah Berakhir')->assertSee('Masuk Kembali')
            ->assertSee('expiredSeconds')->assertSessionMissing('url.intended');
        $this->assertGuest('web');
        $this->assertNotSame('fresh-token', session()->token());
        $this->assertNull(Cache::get('expired-form-executed'));
    }

    public function test_background_request_does_not_log_out_the_current_session(): void
    {
        $this->actingAs($this->signedIn())->withSession(['_token' => 'fresh-token']);
        $this->postJson('/_test/expired-form', ['_token' => 'old-token'])
            ->assertStatus(419)->assertJsonStructure(['message']);
        $this->assertAuthenticated('web');
        $this->assertNull(Cache::get('expired-form-executed'));
    }

    public function test_cross_origin_invalid_form_does_not_force_logout(): void
    {
        $this->actingAs($this->signedIn())->withSession(['_token' => 'fresh-token']);
        $this->withHeaders(['Sec-Fetch-Site' => 'cross-site', 'Sec-Fetch-Mode' => 'navigate'])
            ->post('/_test/expired-form', ['_token' => 'old-token'])
            ->assertStatus(419)->assertSee('Sesi Anda Telah Berakhir')->assertDontSee('expiredSeconds');
        $this->assertAuthenticated('web');
        $this->assertNull(Cache::get('expired-form-executed'));
    }
}

// Laravel normally skips CSRF checks during feature tests. Re-enable them
// only for the synthetic endpoint above so this exercises a real mismatch.
class VerifyCsrfInSessionTest extends ValidateCsrfToken
{
    protected function runningUnitTests()
    {
        return false;
    }
}
