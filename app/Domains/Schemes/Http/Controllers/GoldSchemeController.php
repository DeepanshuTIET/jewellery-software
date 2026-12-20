<?php

namespace App\Domains\Schemes\Http\Controllers;

use App\Domains\Schemes\Actions\DeleteGoldScheme;
use App\Domains\Schemes\Actions\EnrolGoldScheme;
use App\Domains\Schemes\Http\Requests\StoreGoldSchemeRequest;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\GoldScheme;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GoldSchemeController extends Controller
{
    public function index(): View
    {
        $schemes = GoldScheme::with(['customer', 'branch', 'installments' => fn ($query) => $query->orderBy('installment_no')])
            ->latest()
            ->paginate(20);
        $customers = Customer::orderBy('name')->get(['id', 'name', 'phone']);
        $branches = Branch::where('is_active', true)->get();

        return view('schemes.index', compact('schemes', 'customers', 'branches'));
    }

    public function store(StoreGoldSchemeRequest $request, EnrolGoldScheme $enrolGoldScheme): RedirectResponse
    {
        $scheme = $enrolGoldScheme->handle($request->validated());

        return back()->with('success', "Gold scheme {$scheme->scheme_no} enrolled.");
    }

    public function destroy(GoldScheme $scheme, DeleteGoldScheme $deleteGoldScheme): RedirectResponse
    {
        $deleteGoldScheme->handle($scheme);

        return back()->with('success', "Gold scheme {$scheme->scheme_no} deleted successfully.");
    }
}
