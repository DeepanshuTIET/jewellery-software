@extends('layouts.app')

@section('header', 'Karigar Manufacturing, Custom Orders & Jewellery Repairs')

@section('content')
<div class="space-y-6">
    <!-- 3 Creation Forms -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Manufacturing Job -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-semibold text-slate-800 mb-3">New Karigar Manufacturing Job</h2>
            <form action="{{ route('workshop.mfg.store') }}" method="POST" class="space-y-2 text-xs">
                @csrf
                <input type="hidden" name="_form" value="workshop.mfg.store">
                <div class="grid grid-cols-2 gap-2">
                    <x-select scope="workshop.mfg.store" id="mfg-branch" label="Branch" name="branch_id" class="border border-slate-300 rounded-lg px-2 py-2">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</x-select>
                    <x-select scope="workshop.mfg.store" id="mfg-artisan" label="Artisan" name="artisan_id" class="border border-slate-300 rounded-lg px-2 py-2">
                        <option value="">Not assigned</option>
                        @foreach($artisans as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
                    </x-select>
                </div>
                <x-input scope="workshop.mfg.store" id="mfg-design" label="Design name" type="text" name="design_name" required class="border border-slate-300 rounded-lg px-3 py-2" />
                <div class="grid grid-cols-3 gap-2">
                    <x-select scope="workshop.mfg.store" id="mfg-metal" label="Metal" name="metal_type" class="border border-slate-300 rounded-lg px-2 py-2"><option>Gold</option><option>Silver</option></x-select>
                    <x-input scope="workshop.mfg.store" id="mfg-purity" label="Purity" type="text" name="purity" value="22K" class="border border-slate-300 rounded-lg px-2 py-2" />
                    <x-input scope="workshop.mfg.store" id="mfg-weight" label="Issue wt (g)" type="number" min="0" step="0.001" inputmode="decimal" name="issued_weight" required class="border border-slate-300 rounded-lg px-2 py-2" />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <x-input scope="workshop.mfg.store" id="mfg-labour" label="Labour ₹" type="number" min="0" step="1" inputmode="decimal" name="labour_charge" class="border border-slate-300 rounded-lg px-2 py-2" />
                    <x-input scope="workshop.mfg.store" id="mfg-expected" label="Expected date" type="date" name="expected_date" class="border border-slate-300 rounded-lg px-2 py-2" />
                </div>
                <button type="submit" class="btn w-full bg-amber-600 hover:bg-amber-700 text-white py-2 rounded-lg font-semibold">Issue Metal & Start Job</button>
            </form>
        </div>

        <!-- Custom Order -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-semibold text-slate-800 mb-3">New Custom Jewellery Order</h2>
            <form action="{{ route('workshop.custom.store') }}" method="POST" class="space-y-2 text-xs">
                @csrf
                <input type="hidden" name="_form" value="workshop.custom.store">
                <div class="grid grid-cols-2 gap-2">
                    <x-select scope="workshop.custom.store" id="custom-branch" label="Branch" name="branch_id" class="border border-slate-300 rounded-lg px-2 py-2">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</x-select>
                    <x-select scope="workshop.custom.store" id="custom-customer" label="Customer" name="customer_id" required class="border border-slate-300 rounded-lg px-2 py-2">@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</x-select>
                </div>
                <x-input scope="workshop.custom.store" id="custom-title" label="Design title" type="text" name="title" required class="border border-slate-300 rounded-lg px-3 py-2" />
                <div class="grid grid-cols-3 gap-2">
                    <x-select scope="workshop.custom.store" id="custom-metal" label="Metal" name="metal_type" class="border border-slate-300 rounded-lg px-2 py-2"><option>Gold</option><option>Silver</option><option>Platinum</option></x-select>
                    <x-input scope="workshop.custom.store" id="custom-purity" label="Purity" type="text" name="purity" value="22K" class="border border-slate-300 rounded-lg px-2 py-2" />
                    <x-input scope="workshop.custom.store" id="custom-weight" label="Est. wt (g)" type="number" min="0" step="0.001" inputmode="decimal" name="estimated_weight" required class="border border-slate-300 rounded-lg px-2 py-2" />
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <x-input scope="workshop.custom.store" id="custom-rate" label="Locked rate ₹/g" type="number" min="0" step="1" inputmode="decimal" name="locked_rate" value="{{ $rate22k }}" class="border border-slate-300 rounded-lg px-2 py-2" />
                    <x-input scope="workshop.custom.store" id="custom-amount" label="Est. amount ₹" type="number" min="0" step="1" inputmode="decimal" name="estimated_amount" required class="border border-slate-300 rounded-lg px-2 py-2" />
                    <x-input scope="workshop.custom.store" id="custom-advance" label="Advance ₹" type="number" min="0" step="1" inputmode="decimal" name="advance_paid" value="0" class="border border-slate-300 rounded-lg px-2 py-2" />
                </div>
                <button type="submit" class="btn w-full bg-slate-900 hover:bg-slate-700 text-white py-2 rounded-lg font-semibold">Create Custom Order</button>
            </form>
        </div>

        <!-- Repair Job -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-semibold text-slate-800 mb-3">Register Jewellery Repair</h2>
            <form action="{{ route('workshop.repair.store') }}" method="POST" class="space-y-2 text-xs">
                @csrf
                <input type="hidden" name="_form" value="workshop.repair.store">
                <div class="grid grid-cols-2 gap-2">
                    <x-select scope="workshop.repair.store" id="repair-branch" label="Branch" name="branch_id" class="border border-slate-300 rounded-lg px-2 py-2">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</x-select>
                    <x-select scope="workshop.repair.store" id="repair-customer" label="Customer" name="customer_id" required class="border border-slate-300 rounded-lg px-2 py-2">@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</x-select>
                </div>
                <x-input scope="workshop.repair.store" id="repair-description" label="Item & repair description" type="text" name="item_description" required placeholder="e.g. Gold chain, broken clasp" class="border border-slate-300 rounded-lg px-3 py-2" />
                <div class="grid grid-cols-3 gap-2">
                    <x-input scope="workshop.repair.store" id="repair-weight" label="Recv. wt (g)" type="number" min="0" step="0.001" inputmode="decimal" name="receiving_weight" required class="border border-slate-300 rounded-lg px-2 py-2" />
                    <x-input scope="workshop.repair.store" id="repair-charges" label="Charges ₹" type="number" min="0" step="1" inputmode="decimal" name="repair_charges" required class="border border-slate-300 rounded-lg px-2 py-2" />
                    <x-input scope="workshop.repair.store" id="repair-delivery" label="Delivery date" type="date" name="expected_delivery" class="border border-slate-300 rounded-lg px-2 py-2" />
                </div>
                <x-select scope="workshop.repair.store" id="repair-artisan" label="Artisan" name="artisan_id" class="border border-slate-300 rounded-lg px-3 py-2">
                    <option value="">Not assigned</option>
                    @foreach($artisans as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
                </x-select>
                <button type="submit" class="btn w-full bg-slate-800 hover:bg-slate-900 text-white py-2 rounded-lg font-semibold">Log Repair Job</button>
            </form>
        </div>
    </div>

    <!-- Lists -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-semibold text-slate-800 mb-3">Manufacturing Job Work</h3>
            <div class="space-y-3 text-xs">
                @forelse($manufacturingOrders as $m)
                    <div class="border border-slate-200 rounded-lg p-3">
                        <div class="flex justify-between font-bold"><span>{{ $m->job_no }}</span><x-status-badge :status="$m->stage" /></div>
                        <div class="font-medium mt-0.5">{{ $m->design_name }} ({{ $m->purity }})</div>
                        <div class="text-slate-500">Issued: {{ $m->issued_weight }}g · Artisan: {{ $m->artisan->name ?? '-' }}</div>
                        <div class="mt-2 flex items-center gap-1">
                            <form action="{{ route('workshop.mfg.stage', $m) }}" method="POST" class="flex gap-1 flex-1">
                                @csrf
                                <select name="stage" aria-label="Stage for {{ $m->job_no }}" class="border rounded px-1.5 py-1 flex-1">
                                    @foreach(['metal_issued','stone_setting','polishing','finishing','qc','completed'] as $st)
                                        <option value="{{ $st }}" {{ $m->stage === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn bg-slate-800 hover:bg-slate-900 text-white px-2 py-1 rounded">Update</button>
                            </form>
                            <form action="{{ route('workshop.mfg.destroy', $m) }}" method="POST" class="inline" data-confirm="Delete manufacturing order {{ $m->job_no }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline px-1 py-1">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-slate-500">No manufacturing jobs.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-semibold text-slate-800 mb-3">Custom Jewellery Orders</h3>
            <div class="space-y-3 text-xs">
                @forelse($customOrders as $co)
                    <div class="border border-slate-200 rounded-lg p-3">
                        <div class="flex justify-between font-bold"><span>{{ $co->order_no }}</span><x-status-badge :status="$co->status" /></div>
                        <div class="font-medium mt-0.5">{{ $co->title }}</div>
                        <div class="text-slate-500">{{ $co->customer->name ?? '' }} · Est: @inr($co->estimated_amount, 0) (Adv: @inr($co->advance_paid, 0))</div>
                        <div class="mt-2 flex items-center gap-1">
                            <form action="{{ route('workshop.custom.status', $co) }}" method="POST" class="flex gap-1 flex-1">
                                @csrf
                                <select name="status" aria-label="Status for {{ $co->order_no }}" class="border rounded px-1.5 py-1 flex-1">
                                    @foreach(['pending_approval','approved','in_production','ready','delivered','cancelled'] as $st)
                                        <option value="{{ $st }}" {{ $co->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn bg-slate-800 hover:bg-slate-900 text-white px-2 py-1 rounded">Save</button>
                            </form>
                            <form action="{{ route('workshop.custom.destroy', $co) }}" method="POST" class="inline" data-confirm="Delete custom order {{ $co->order_no }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline px-1 py-1">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-slate-500">No custom orders.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="text-sm font-semibold text-slate-800 mb-3">Repair & Service Jobs</h3>
            <div class="space-y-3 text-xs">
                @forelse($repairJobs as $rj)
                    <div class="border border-slate-200 rounded-lg p-3">
                        <div class="flex justify-between font-bold"><span>{{ $rj->job_no }}</span><x-status-badge :status="$rj->status" /></div>
                        <div class="font-medium mt-0.5">{{ $rj->item_description }}</div>
                        <div class="text-slate-500">{{ $rj->customer->name ?? '' }} · Wt: {{ $rj->receiving_weight }}g · @inr($rj->repair_charges, 0)</div>
                        <div class="mt-2 flex items-center gap-1">
                            <form action="{{ route('workshop.repair.status', $rj) }}" method="POST" class="flex gap-1 flex-1">
                                @csrf
                                <select name="status" aria-label="Status for {{ $rj->job_no }}" class="border rounded px-1.5 py-1 flex-1">
                                    @foreach(['received','in_progress','qc','ready','delivered'] as $st)
                                        <option value="{{ $st }}" {{ $rj->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn bg-slate-800 hover:bg-slate-900 text-white px-2 py-1 rounded">Save</button>
                            </form>
                            <form action="{{ route('workshop.repair.destroy', $rj) }}" method="POST" class="inline" data-confirm="Delete repair job {{ $rj->job_no }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline px-1 py-1">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-slate-500">No repair jobs.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

