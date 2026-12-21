<?php

namespace App\Domains\Schemes\Http\Controllers;

use App\Domains\Schemes\Actions\CollectSchemeInstallment;
use App\Domains\Schemes\Http\Requests\PayInstallmentRequest;
use App\Http\Controllers\Controller;
use App\Models\SchemeInstallment;
use Illuminate\Http\RedirectResponse;

class SchemeInstallmentController extends Controller
{
    public function pay(SchemeInstallment $installment, PayInstallmentRequest $request, CollectSchemeInstallment $collectSchemeInstallment): RedirectResponse
    {
        $paid = $collectSchemeInstallment->handle($installment, $request->validated('method'));

        $method = SchemeInstallment::METHODS[$paid->method];

        return back()->with('success', "Installment #{$paid->installment_no} collected by {$method}, receipt {$paid->receipt_no}.");
    }
}
