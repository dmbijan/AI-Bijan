<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AppController extends Controller
{
    /**
     * Halaman utama selepas log masuk.
     *
     * T-254: fokus AI Bijan ialah jana + urus media sosial, jadi pengguna
     * terus mendarat di Studio. Papan pemuka ERP kekal di /app/dashboard.
     */
    public function dashboard(): RedirectResponse
    {
        return redirect('/app/studio');
    }

    /**
     * Papan pemuka ERP (lama) — masih boleh dibuka secara terus.
     */
    public function papanPemuka(): View
    {
        return view('app.dashboard');
    }

    /**
     * Halaman modul — memetakan slug kepada paparan.
     */
    public function module(string $module): View
    {
        $map = [
            'ai-agents'       => 'ai-agents',
            'team-ai'         => 'team-ai',
            'openbot'         => 'openbot',
            'command-centre'  => 'command-centre',
            'prospects'       => 'prospects',
            'blast'           => 'blast',
            'boardroom'       => 'boardroom',
            'personal-ai'     => 'personal-ai',
            'flows'           => 'flows',
            'ai'              => 'ai-chat',
            'ai-gateway'      => 'ai-gateway',
            'studio'          => 'studio',
            'video-studio'    => 'video-studio',
            'pejabat'         => 'pejabat',
            'admin-pakej'     => 'admin-pakej',
            'admin'           => 'admin-pakej',
            'kelulusan'       => 'kelulusan',
            'mula'            => 'mula',
            'organisasi'      => 'organisasi',
            'crm'             => 'crm',
            'invoicing'       => 'invoicing',
            'marketplace'     => 'marketplace',
            'booking'         => 'booking',
            'omnichannel'     => 'omnichannel',
            'helpdesk'        => 'helpdesk',
            'loyalty'         => 'loyalty',
            'affiliate'       => 'affiliate',
            'link'            => 'link',
            'marketing'       => 'marketing',
            'social'          => 'social',
            'kandungan'       => 'kandungan',
            'site'            => 'site',
            'inventory'       => 'inventory',
            'cogs'            => 'cogs',
            'cod'             => 'cod',
            'orders'          => 'orders',
            'scheduling'      => 'scheduling',
            'reminders'       => 'reminders',
            'sales-copilot'   => 'sales-copilot',
            'manufacturing'   => 'manufacturing',
            'logistics'       => 'logistics',
            'scm'             => 'scm',
            'assets'          => 'assets',
            'finance'         => 'finance',
            'import'          => 'import',
            'payroll'         => 'payroll',
            'hrms'            => 'hrms',
            'projects'        => 'projects',
            'sign-docs'       => 'sign-docs',
            'analytics'       => 'analytics',
            'brainhub'        => 'brainhub',
            'industry'        => 'industry',
        ];

        abort_unless(isset($map[$module]), 404);

        $view = "app.{$map[$module]}";

        if (!view()->exists($view)) {
            $view = 'app.placeholder';
        }

        return view($view, ['module' => $module]);
    }
}
