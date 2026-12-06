<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BposSso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * T-243: B-POS launcher. B-POS keeps its own domain, session and database; this
 * controller only moves a signed-in person over with a one-time signed ticket
 * and accepts the ticket B-POS sends back.
 */
class BposController extends Controller
{
    /** The B-POS hub: every B-POS area, grouped, each one a direct handoff link. */
    public function hub(BposSso $sso): View
    {
        return view('app.bpos', [
            'areas' => (array) config('bpos.areas', []),
            'ssoReady' => $sso->enabled(),
            'bposUrl' => (string) config('bpos.url', ''),
        ]);
    }

    /** Leave AI Bijan and arrive in B-POS already signed in. */
    public function keluar(Request $r, BposSso $sso): RedirectResponse
    {
        $user = $r->user();
        abort_unless($user, 401);

        $next = (string) $r->query('next', '');
        $pautan = $sso->pautanMasuk($user, $next);

        if ($pautan === null) {
            return redirect('/app/bpos')->with('ralat', 'B-POS belum disambungkan. Tetapkan BPOS_URL & BPOS_SSO_SECRET.');
        }

        return redirect()->away($pautan);
    }

    /** Accept a ticket from B-POS and open the requested AI Bijan page. */
    public function masuk(Request $r, BposSso $sso, AuditLogger $audit): RedirectResponse
    {
        $data = $sso->sahkan((string) $r->query('token', ''));

        if ($data === null) {
            $audit->log('auth.sso_bpos_rejected', null, null, ['reason' => 'invalid_or_replayed']);

            abort(403, 'Pautan log masuk tidak sah atau sudah digunakan.');
        }

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->is_active || $user->must_set_password) {
            $audit->log('auth.sso_bpos_rejected', $user, null, ['reason' => 'no_active_account']);

            abort(403, 'Tiada akaun aktif untuk e-mel ini.');
        }

        // 2FA is not bypassed: a confirmed account still asks for its code on the normal login page.
        if ($user->two_factor_confirmed_at) {
            $audit->log('auth.sso_bpos_2fa_required', $user);

            return redirect('/login')->with('ralat', 'Akaun ini guna 2FA. Masuk seperti biasa dengan kod pengesahan.');
        }

        $r->session()->invalidate();
        Auth::guard('web')->login($user);
        $r->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $audit->log('auth.sso_bpos', $user);

        $next = $data['next'] !== '' ? $data['next'] : '/app';

        return redirect($next);
    }
}
