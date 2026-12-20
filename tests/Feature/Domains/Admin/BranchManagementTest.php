<?php

namespace Tests\Feature\Domains\Admin;

use App\Models\Branch;
use App\Models\Counter;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BranchManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::where('email', 'admin@jewelerp.in')->firstOrFail());
    }

    public function test_creates_a_branch_and_audits_it(): void
    {
        $this->post(route('admin.branches.store'), [
            'name' => 'Pune Camp Showroom',
            'code' => 'PUN-CP',
            'phone' => '+91 20 2612 0000',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'gstin' => '27AABCS1429B1Z5',
            'address' => 'MG Road, Camp',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $branch = Branch::where('code', 'PUN-CP')->firstOrFail();
        $this->assertSame('Pune', $branch->city);
        $this->assertDatabaseHas('activity_logs', ['module' => 'Branch', 'action' => 'create', 'subject_id' => $branch->id]);
    }

    public function test_a_blank_state_falls_back_to_the_default_instead_of_failing(): void
    {
        $this->post(route('admin.branches.store'), ['name' => 'Thane Outlet', 'code' => 'THN-1', 'state' => ''])
            ->assertSessionHasNoErrors();

        $this->assertSame('Maharashtra', Branch::where('code', 'THN-1')->firstOrFail()->state);
    }

    public function test_rejects_a_duplicate_or_overlong_code(): void
    {
        $this->post(route('admin.branches.store'), ['name' => 'Copy', 'code' => 'MUM-ZB'])->assertSessionHasErrors('code');
        $this->post(route('admin.branches.store'), ['name' => 'Long', 'code' => str_repeat('X', 21)])->assertSessionHasErrors('code');

        $this->assertSame(2, Branch::count());
    }

    public function test_deletes_a_branch_without_history_along_with_its_counters(): void
    {
        $branch = Branch::create(['name' => 'Pop-up Stall', 'code' => 'POP-1']);
        $counter = Counter::create(['branch_id' => $branch->id, 'name' => 'Main', 'code' => 'POP-M1']);

        $this->delete(route('admin.branches.destroy', $branch))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertModelMissing($branch);
        $this->assertModelMissing($counter);
        $this->assertDatabaseHas('activity_logs', ['module' => 'Branch', 'action' => 'delete']);
    }

    public function test_refuses_to_delete_the_head_office(): void
    {
        $headOffice = Branch::where('is_head_office', true)->firstOrFail();

        $this->delete(route('admin.branches.destroy', $headOffice))->assertSessionHasErrors('delete');

        $this->assertModelExists($headOffice);
    }

    public function test_refuses_to_delete_a_branch_with_history_and_names_what_depends_on_it(): void
    {
        $branch = Branch::create(['name' => 'Andheri Kiosk', 'code' => 'AND-K']);
        User::create([
            'branch_id' => $branch->id,
            'name' => 'Kiosk Staff',
            'email' => 'kiosk@example.test',
            'password' => Hash::make('secret-pass'),
            'role' => 'salesperson',
        ]);
        $invoice = Invoice::create(['invoice_no' => 'INV-AND-1', 'branch_id' => $branch->id, 'billed_at' => now(), 'grand_total' => 5000]);
        Expense::create(['branch_id' => $branch->id, 'category' => 'Rent', 'amount' => 1000, 'expense_date' => today(), 'description' => 'Kiosk rent']);

        $this->delete(route('admin.branches.destroy', $branch))
            ->assertSessionHasErrors(['delete' => "Can't delete branch Andheri Kiosk: it still has 1 staff member(s), 1 invoice(s) and 1 expense(s)."]);

        $this->assertModelExists($branch);
        $this->assertModelExists($invoice);
    }

    public function test_seeded_branch_with_sales_and_stock_is_kept(): void
    {
        $bandra = Branch::where('code', 'MUM-BW')->firstOrFail();

        $this->delete(route('admin.branches.destroy', $bandra))->assertSessionHasErrors('delete');

        $this->assertModelExists($bandra);
    }
}
