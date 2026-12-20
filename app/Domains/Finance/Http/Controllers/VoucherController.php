<?php

namespace App\Domains\Finance\Http\Controllers;

use App\Domains\Finance\Actions\DeleteVoucher;
use App\Domains\Finance\Actions\PostVoucher;
use App\Domains\Finance\Http\Requests\StoreVoucherRequest;
use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;

class VoucherController extends Controller
{
    public function store(StoreVoucherRequest $request, PostVoucher $postVoucher): RedirectResponse
    {
        $voucher = $postVoucher->handle($request->validated(), $request->user());

        return back()->with('success', "Voucher {$voucher->voucher_no} posted.");
    }

    public function destroy(Voucher $voucher, DeleteVoucher $deleteVoucher): RedirectResponse
    {
        $deleteVoucher->handle($voucher);

        return back()->with('success', $voucher->balance_applied
            ? "Voucher {$voucher->voucher_no} deleted and its balance change reversed."
            : "Voucher {$voucher->voucher_no} deleted. It had changed no balances.");
    }
}
