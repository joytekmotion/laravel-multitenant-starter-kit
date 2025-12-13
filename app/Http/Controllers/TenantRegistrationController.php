<?php

namespace App\Http\Controllers;

use App\Http\Requests\TenantRegistrationRequest;
use Illuminate\Http\RedirectResponse;
use Modules\Tenant\Models\Tenant;

class TenantRegistrationController extends Controller
{
    public function store(TenantRegistrationRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tenant = Tenant::create([
            'id' => $validated['subdomain'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'plan' => 'trial',
            'trial_ends_at' => now()->addDays(14),
        ]);

        $domain = $validated['subdomain'].'.'.config('app.domain', 'saas.test');
        $tenant->domains()->create([
            'domain' => $domain,
        ]);

        return redirect()->route('home')->with('status', 'Tenant created successfully! You can now access your tenant at: '.$domain);
    }
}
