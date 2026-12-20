<?php

namespace App\Domains\Workshop\Http\Controllers;

use App\Domains\Workshop\Actions\ChangeCustomOrderStatus;
use App\Domains\Workshop\Actions\CreateCustomOrder;
use App\Domains\Workshop\Actions\DeleteCustomOrder;
use App\Domains\Workshop\Http\Requests\StoreCustomOrderRequest;
use App\Domains\Workshop\Http\Requests\UpdateCustomOrderStatusRequest;
use App\Http\Controllers\Controller;
use App\Models\CustomOrder;
use Illuminate\Http\RedirectResponse;

class CustomOrderController extends Controller
{
    public function store(StoreCustomOrderRequest $request, CreateCustomOrder $createOrder): RedirectResponse
    {
        $order = $createOrder->handle($request->validated());

        return back()->with('success', "Custom order {$order->order_no} created.");
    }

    public function updateStatus(CustomOrder $order, UpdateCustomOrderStatusRequest $request, ChangeCustomOrderStatus $changeStatus): RedirectResponse
    {
        $order = $changeStatus->handle($order, $request->validated('status'));

        return back()->with('success', "Custom order {$order->order_no} updated.");
    }

    public function destroy(CustomOrder $order, DeleteCustomOrder $deleteOrder): RedirectResponse
    {
        $deleteOrder->handle($order);

        return back()->with('success', "Custom order {$order->order_no} deleted.");
    }
}
