<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Public self-registration is disabled in DTCS HIMS.
 *
 * All accounts are provisioned strictly through authorized Hospital Administration
 * onboarding workflows (Staff Onboarding, Doctor Provisioning, and Patient Portal Linking).
 */
class RegisteredUserController extends Controller
{
    public function create(): never
    {
        abort(403, 'Public self-registration is disabled. Accounts are provisioned by Hospital Administration.');
    }

    public function store(Request $request): never
    {
        abort(403, 'Public self-registration is disabled. Accounts are provisioned by Hospital Administration.');
    }
}
