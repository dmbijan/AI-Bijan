<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(array $attr = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'pemilik@kedai.my',
            'password' => 'KataLaluanLama123',
        ], $attr));
    }

    public function test_forgot_password_dengan_emel_tidak_dikenali_pulang_200_tanpa_hantar(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'tiada@kedai.my'])
            ->assertOk()
            ->assertJsonStructure(['message']);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_forgot_password_dengan_emel_dikenali_hantar_emel_reset(): void
    {
        Mail::fake();
        $u = $this->pengguna();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $u->email])
            ->assertOk();

        Mail::assertSent(ResetPasswordMail::class, fn (ResetPasswordMail $m) => $m->hasTo($u->email));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $u->email]);
    }

    public function test_token_tidak_sah_ditolak(): void
    {
        $u = $this->pengguna();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $u->email,
            'token' => 'token-palsu-yang-tidak-wujud',
            'password' => 'KataLaluanBaru456',
            'password_confirmation' => 'KataLaluanBaru456',
        ])->assertStatus(422);

        $this->assertTrue(Hash::check('KataLaluanLama123', $u->fresh()->password));
    }

    public function test_token_sah_menukar_kata_laluan_dan_yang_lama_tidak_lagi_berfungsi(): void
    {
        $u = $this->pengguna();
        $token = Password::broker()->createToken($u);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $u->email,
            'token' => $token,
            'password' => 'KataLaluanBaru456',
            'password_confirmation' => 'KataLaluanBaru456',
        ])->assertOk()->assertJsonStructure(['message']);

        $fresh = $u->fresh();
        $this->assertTrue(Hash::check('KataLaluanBaru456', $fresh->password));
        $this->assertFalse(Hash::check('KataLaluanLama123', $fresh->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $u->email]);
    }

    public function test_had_kadar_mengembalikan_429_selepas_enam_cubaan(): void
    {
        Mail::fake();

        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => 'tiada'.$i.'@kedai.my'])
                ->assertOk();
        }

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'tiada6@kedai.my'])
            ->assertStatus(429);
    }

    public function test_halaman_lupa_dan_tetap_semula_kata_laluan_boleh_dipaparkan(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Lupa kata laluan?', false);
        $this->get('/reset-password/token-contoh?email=pemilik%40kedai.my')
            ->assertOk()
            ->assertSee('pemilik@kedai.my', false);
    }
}
