<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\CreateBranch;
use App\Domains\Admin\Actions\DeleteBranch;
use App\Domains\Admin\Http\Requests\StoreBranchRequest;
use App\Domains\Admin\Support\CountedSales;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Counter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function index(): View
    {
        $branches = Branch::withCount(['users', 'inventoryItems', 'invoices'])
            ->withSum(['invoices as total_sales' => fn ($query) => CountedSales::apply($query)], 'grand_total')
            ->withSum(['inventoryItems as total_net_weight' => fn ($query) => $query->where('status', 'available')], 'net_weight')
            ->get();
        $counters = Counter::with('branch')->get();

        return view('admin.branches', compact('branches', 'counters'));
    }

    public function store(StoreBranchRequest $request, CreateBranch $createBranch): RedirectResponse
    {
        $createBranch->handle($request->validated());

        return back()->with('success', 'Showroom branch created.');
    }

    public function destroy(Request $request, Branch $branch, DeleteBranch $deleteBranch): RedirectResponse
    {
        $name = $deleteBranch->handle($branch, $request->user());

        return back()->with('success', "Branch {$name} deleted successfully.");
    }
}
