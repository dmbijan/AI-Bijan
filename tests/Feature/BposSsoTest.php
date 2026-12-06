<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use App\Services\BposSso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BposSsoTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-sso-secret-0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('bpos.url', 'https://bpos.bijan.test');
        Config::set('bpos.sso_secret', self::SECRET);
        Config::set('aibijan.modules', config('aibijan.modules', []));
    }

    private function owner(string $email = 'owner@kedai.test'): User
    {
        $user = User::create([
            'name' => 'Owner Uji',
            'email' => $email,
            'password' => Hash::make('password123'),
        ]);
        $user->forceFill(['is_active' => true, 'email_verified_at' => now()])->save();
        app(\App\Services\TenantProvisioner::class)->create('Kedai Uji', $user);

        return $user->fresh();
    }

    /** A ticket the way B-POS mints it (issuer bpos, audience aibijan). */
    private function ticket(array $overrides = []): string
    {
        $data = [
            'iss' => 'bpos',
            'aud' => 'aibijan',
            'sub' => 'owner@kedai.test',
            'iat' => now()->timestamp,
            'jti' => bin2hex(random_bytes(16)),
        ];
        $data = array_merge($data, $overrides);
        $payload = json_encode($data, JSON_UNESCAPED_SLASHES);
        $b64 = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
        $sig = rtrim(strtr(base64_encode(hash_hmac('sha256', $b64, self::SECRET, true)), '+/', '-_'), '=');

        return $b64.'.'.$sig;
    }

    public function test_hub_lists_every_configured_bpos_area(): void
    {
        $user = $this->owner();

        $res = $this->actingAs($user)->get('/app/bpos');

        $res->assertOk();
        $res->assertSee('B-POS');
        foreach (config('bpos.areas') as $senarai) {
            foreach ($senarai as [$label]) {
                $res->assertSee($label);
            }
        }
    }

    public function test_hub_warns_when_sso_is_not_configured(): void
    {
        Config::set('bpos.sso_secret', '');
        $user = $this->owner();

        $this->actingAs($user)->get('/app/bpos')->assertSee('Belum disambungkan');
    }

    public function test_keluar_redirects_to_bpos_with_a_valid_ticket(): void
    {
        $user = $this->owner();

        $res = $this->actingAs($user)->get('/sso/bpos/keluar?next=/dashboard/products');

        $res->assertRedirectContains('https://bpos.bijan.test/sso/aibijan?token=');

        parse_str(parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);
        [$payloadB64, $sigB64] = explode('.', $q['token']);
        $this->assertTrue(hash_equals(
            hash_hmac('sha256', $payloadB64, self::SECRET, true),
            base64_decode(strtr($sigB64, '-_', '+/'))
        ));
        $payload = json_decode(base64_decode(strtr($payloadB64, '-_', '+/')), true);
        $this->assertSame('aibijan', $payload['iss']);
        $this->assertSame('bpos', $payload['aud']);
        $this->assertSame(strtolower($user->email), $payload['sub']);
        $this->assertSame('/dashboard/products', $payload['next']);
    }

    public function test_keluar_needs_a_session(): void
    {
        $this->get('/sso/bpos/keluar')->assertRedirect('/login');
    }

    public function test_keluar_falls_back_to_the_hub_when_not_configured(): void
    {
        Config::set('bpos.sso_secret', '');
        $user = $this->owner();

        $this->actingAs($user)->get('/sso/bpos/keluar')->assertRedirect('/app/bpos');
    }

    public function test_masuk_signs_the_owner_in(): void
    {
        $user = $this->owner();

        $res = $this->get('/sso/bpos?token='.urlencode($this->ticket()));

        $this->assertAuthenticatedAs($user->fresh());
        $res->assertRedirect('/app');
    }

    public function test_masuk_honours_a_local_next_path(): void
    {
        $this->owner();

        $this->get('/sso/bpos?token='.urlencode($this->ticket(['next' => '/app/invoicing'])))
            ->assertRedirect('/app/invoicing');
    }

    public function test_masuk_refuses_a_replayed_ticket(): void
    {
        $this->owner();
        $ticket = $this->ticket();

        $this->get('/sso/bpos?token='.urlencode($ticket))->assertRedirect('/app');
        auth()->logout();

        $this->get('/sso/bpos?token='.urlencode($ticket))->assertStatus(403);
        $this->assertGuest();
    }

    public function test_masuk_refuses_a_tampered_ticket(): void
    {
        $this->owner();
        $ticket = $this->ticket();
        $ticket[12] = $ticket[12] === 'A' ? 'B' : 'A';

        $this->get('/sso/bpos?token='.urlencode($ticket))->assertStatus(403);
        $this->assertGuest();
    }

    public function test_masuk_refuses_a_stale_ticket(): void
    {
        $this->owner();

        $this->get('/sso/bpos?token='.urlencode($this->ticket(['iat' => now()->subMinutes(5)->timestamp])))
            ->assertStatus(403);
        $this->assertGuest();
    }

    public function test_masuk_refuses_a_ticket_for_a_suspended_user(): void
    {
        $user = $this->owner();
        $user->forceFill(['is_active' => false])->save();

        $this->get('/sso/bpos?token='.urlencode($this->ticket()))->assertStatus(403);
        $this->assertGuest();
    }

    public function test_masuk_does_not_bypass_two_factor(): void
    {
        $user = $this->owner();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_secret' => 'ABC'])->save();

        $this->get('/sso/bpos?token='.urlencode($this->ticket()))->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_a_double_slash_next_is_dropped(): void
    {
        $this->owner();

        $this->get('/sso/bpos?token='.urlencode($this->ticket(['next' => '//evil.example/x'])))
            ->assertRedirect('/app');
    }

    public function test_an_inactive_account_never_gets_a_ticket(): void
    {
        $user = $this->owner();
        $user->forceFill(['is_active' => false])->save();

        $this->assertNull(app(BposSso::class)->pautanMasuk($user->fresh()));
    }

    public function test_every_hub_path_is_a_bpos_dashboard_path(): void
    {
        foreach (config('bpos.areas') as $senarai) {
            foreach ($senarai as [$label, $path]) {
                $this->assertStringStartsWith('/dashboard', $path, "$label has a non-B-POS path");
            }
        }
    }
}
