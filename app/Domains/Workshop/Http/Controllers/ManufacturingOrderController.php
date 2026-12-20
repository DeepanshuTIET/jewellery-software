<?php

namespace App\Domains\Workshop\Http\Controllers;

use App\Domains\Workshop\Actions\AdvanceManufacturingStage;
use App\Domains\Workshop\Actions\CreateManufacturingOrder;
use App\Domains\Workshop\Actions\DeleteManufacturingOrder;
use App\Domains\Workshop\Http\Requests\StoreManufacturingOrderRequest;
use App\Domains\Workshop\Http\Requests\UpdateManufacturingStageRequest;
use App\Http\Controllers\Controller;
use App\Models\ManufacturingOrder;
use Illuminate\Http\RedirectResponse;

class ManufacturingOrderController extends Controller
{
    public function store(StoreManufacturingOrderRequest $request, CreateManufacturingOrder $createOrder): RedirectResponse
    {
        $order = $createOrder->handle($request->validated());

        return back()->with('success', "Manufacturing job {$order->job_no} created.");
    }

    public function updateStage(ManufacturingOrder $order, UpdateManufacturingStageRequest $request, AdvanceManufacturingStage $advanceStage): RedirectResponse
    {
        $actualWeight = $request->validated('actual_weight');
        $order = $advanceStage->handle($order, $request->validated('stage'), $actualWeight === null ? null : (float) $actualWeight);

        return back()->with('success', "Job {$order->job_no} moved to ".ManufacturingOrder::label($order->stage).'.');
    }

    public function destroy(ManufacturingOrder $order, DeleteManufacturingOrder $deleteOrder): RedirectResponse
    {
        $deleteOrder->handle($order);

        return back()->with('success', "Manufacturing order {$order->job_no} deleted.");
    }
}
