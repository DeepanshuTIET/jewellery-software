<?php

namespace Tests\Feature\Domains\Billing;

use App\Domains\Billing\Actions\DecideSalesReturn;
use App\Models\ApprovalRequest;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\SalesReturn;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SalesReturnTest extends TestCase
{
    use BillingScenarios, RefreshDatabase;

    private InventoryItem $piece;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs($this->user());
        $this->piece = $this->availablePiece();
        $this->invoice = $this->sell($this->piece);
    }

    public function test_manager_return_is_approved_and_restores_the_piece(): void
    {
        $this->storeReturn()->assertSessionHasNoErrors();

        $return = SalesReturn::latest('id')->firstOrFail();
        $this->assertSame('approved', $return->status);
        $this->assertSame($this->user()->id, $return->approved_by);
        $this->assertSame('returned', $this->invoice->fresh()->status);
        $this->assertSame('available', $this->piece->fresh()->status);
        $this->assertSame(1, StockMovement::where('inventory_item_id', $this->piece->id)->where('type', 'return_in')->count());
        $this->assertFalse(ApprovalRequest::where('subject_type', SalesReturn::class)->exists());
    }

    public function test_cashier_return_waits_for_approval(): void
    {
        $this->enforceRoles();
        $cashier = $this->user('cashier@jewelerp.in');

        $this->actingAs($cashier)->storeReturn()->assertSessionHasNoErrors();

        $return = SalesReturn::latest('id')->firstOrFail();
        $this->assertSame('pending_approval', $return->status);
        $this->assertSame('sold', $this->piece->fresh()->status);
        $this->assertNotSame('returned', $this->invoice->fresh()->status);
        $this->assertDatabaseHas('approval_requests', [
            'subject_type' => SalesReturn::class,
            'subject_id' => $return->id,
            'requested_by' => $cashier->id,
            'status' => 'pending',
        ]);
    }

    public function test_approving_a_pending_return_applies_it_once(): void
    {
        $return = $this->pendingReturn();
        $request = new ApprovalRequest(['subject_id' => $return->id]);

        app(DecideSalesReturn::class)->decide($request, true, $this->user('manager@jewelerp.in'));

        $this->assertSame('approved', $return->fresh()->status);
        $this->assertSame('returned', $this->invoice->fresh()->status);
        $this->assertSame('available', $this->piece->fresh()->status);

        $this->expectException(ValidationException::class);
        app(DecideSalesReturn::class)->decide($request, true, $this->user('manager@jewelerp.in'));
    }

    public function test_rejecting_a_pending_return_leaves_the_sale_alone(): void
    {
        $return = $this->pendingReturn();

        app(DecideSalesReturn::class)->decide(new ApprovalRequest(['subject_id' => $return->id]), false, $this->user('manager@jewelerp.in'));

        $this->assertSame('rejected', $return->fresh()->status);
        $this->assertSame('sold', $this->piece->fresh()->status);
        $this->assertNotSame('returned', $this->invoice->fresh()->status);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidAmounts(): array
    {
        return [
            'refund above the return value' => [['return_value' => 1000, 'refund_amount' => 1500], 'refund_amount'],
            'unknown return type' => [['return_type' => 'swap'], 'return_type'],
            'negative weight' => [['return_weight' => -1], 'return_weight'],
            'condition too long' => [['condition' => str_repeat('x', 31)], 'condition'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidAmounts')]
    public function test_invalid_return_fields_are_rejected(array $overrides, string $field): void
    {
        $this->storeReturn($overrides)->assertSessionHasErrors($field);

        $this->assertSame(0, SalesReturn::where('invoice_id', $this->invoice->id)->count());
    }

    public function test_return_value_above_the_invoice_total_is_refused(): void
    {
        $value = (float) $this->invoice->grand_total + 1;

        $this->storeReturn(['return_value' => $value, 'refund_amount' => $value])->assertSessionHasErrors('return_value');
    }

    public function test_cancelled_invoice_cannot_be_returned(): void
    {
        $this->post(route('pos.cancel', $this->invoice))->assertSessionHasNoErrors();

        $this->storeReturn()->assertSessionHasErrors(['invoice_id' => "{$this->invoice->invoice_no} is cancelled, so it can't be returned."]);
    }

    public function test_estimate_cannot_be_returned(): void
    {
        $estimate = $this->sell($this->availablePiece(), ['invoice_type' => 'estimate']);

        $this->storeReturn(['invoice_id' => $estimate->id])->assertSessionHasErrors('invoice_id');
    }

    public function test_second_active_return_is_refused_but_a_rejected_one_does_not_count(): void
    {
        $return = $this->pendingReturn();

        $this->storeReturn()->assertSessionHasErrors('invoice_id');

        $return->update(['status' => 'rejected']);
        $this->storeReturn()->assertSessionHasNoErrors();
        $this->assertSame(1, SalesReturn::where('invoice_id', $this->invoice->id)->where('status', 'approved')->count());
    }

    public function test_deleting_a_pending_return_withdraws_its_request(): void
    {
        $this->enforceRoles();
        $this->actingAs($this->user('cashier@jewelerp.in'))->storeReturn()->assertSessionHasNoErrors();
        $return = SalesReturn::latest('id')->firstOrFail();

        $this->actingAs($this->user())->delete(route('pos.returns.destroy', $return))->assertSessionHasNoErrors();

        $this->assertModelMissing($return);
        $this->assertDatabaseHas('approval_requests', ['subject_type' => SalesReturn::class, 'subject_id' => $return->id, 'status' => 'rejected']);
    }

    public function test_approved_return_cannot_be_deleted(): void
    {
        $this->storeReturn()->assertSessionHasNoErrors();
        $return = SalesReturn::latest('id')->firstOrFail();

        $this->delete(route('pos.returns.destroy', $return))->assertSessionHasErrors('delete');

        $this->assertModelExists($return);
    }

    public function test_rejected_return_can_be_deleted(): void
    {
        $return = $this->pendingReturn();
        $return->update(['status' => 'rejected']);

        $this->delete(route('pos.returns.destroy', $return))->assertSessionHasNoErrors();

        $this->assertModelMissing($return);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function storeReturn(array $overrides = []): TestResponse
    {
        return $this->from(route('pos.invoices'))->post(route('pos.returns.store'), $overrides + [
            'invoice_id' => $this->invoice->id,
            'return_type' => 'refund',
            'return_weight' => 5,
            'tested_purity' => '22K',
            'return_value' => 1000,
            'refund_amount' => 900,
            'condition' => 'Good / Intact',
            'reason' => 'Size mismatch',
        ]);
    }

    private function pendingReturn(): SalesReturn
    {
        return SalesReturn::create([
            'return_no' => 'RET-PEND'.SalesReturn::count(),
            'invoice_id' => $this->invoice->id,
            'branch_id' => $this->invoice->branch_id,
            'return_value' => 1000,
            'refund_amount' => 900,
            'reason' => 'Size mismatch',
            'status' => 'pending_approval',
        ]);
    }
}
