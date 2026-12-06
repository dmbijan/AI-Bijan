<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordMail;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController extends Controller
{
    /**
     * Kirim pautan tetapan semula kata laluan.
     *
     * Sentiasa 200 — tidak mendedahkan sama ada e-mel berdaftar atau tidak
     * (elak penghitungan akaun).
     */
    public function forgot(Request $r)
    {
        $d = $r->validate(['email' => 'required|email:rfc|max:190']);
        $email = strtolower($d['email']);

        Password::sendResetLink(['email' => $email], function (User $user, string $token) {
            Mail::to($user->email)->send(new ResetPasswordMail($token, $user->email));
        });

        return response()->json([
            'message' => 'If an account exists for that email address, a password reset link has been sent.',
        ]);
    }

    /**
     * Tetapkan semula kata laluan dengan token yang sah.
     */
    public function reset(Request $r, AuditLogger $audit)
    {
        $d = $r->validate([
            'email' => 'required|email:rfc|max:190',
            'token' => 'required|string',
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ]);

        $status = Password::reset(
            ['email' => strtolower($d['email']), 'password' => $d['password'], 'token' => $d['token']],
            function (User $user) use ($d) {
                $user->forceFill([
                    'password' => Hash::make($d['password']),
                    'remember_token' => Str::random(60),
                    'must_set_password' => false,
                ])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            // Token salah/tamat tempoh, atau pengguna tiada — satu mesej sahaja.
            abort(422, 'This password reset token is invalid or has expired.');
        }

        $audit->log('auth.password_reset', User::where('email', strtolower($d['email']))->first());

        return response()->json(['message' => 'Your password has been reset.']);
    }
}
