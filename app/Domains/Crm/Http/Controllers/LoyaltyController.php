<?php

namespace App\Domains\Crm\Http\Controllers;

use App\Domains\Crm\Actions\AdjustLoyaltyPoints;
use App\Domains\Crm\Http\Requests\AdjustLoyaltyRequest;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;

class LoyaltyController extends Controller
{
    public function store(Customer $customer, AdjustLoyaltyRequest $request, AdjustLoyaltyPoints $adjustLoyaltyPoints): RedirectResponse
    {
        $adjustLoyaltyPoints->handle($customer, $request->validated());

        return back()->with('success', 'Loyalty points updated.');
    }
}
