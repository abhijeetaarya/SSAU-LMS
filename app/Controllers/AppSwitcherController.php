<?php

namespace App\Controllers;

use App\Services\AppSwitcherService;

class AppSwitcherController extends BaseController
{
    /**
     * Switch the active application context.
     *
     * GET /switch-app/{app}
     */
    public function switch(string $app)
    {
        if (! AppSwitcherService::switchTo($app)) {
            return redirect()->back()->with('error', 'You do not have access to that application.');
        }

        return redirect()->to(base_url(AppSwitcherService::dashboardUrl($app)));
    }
}
