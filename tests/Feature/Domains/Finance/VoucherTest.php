<?php

namespace Tests\Feature\Domains\Finance;

use App\Domains\Finance\Actions\DeleteVoucher;
use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\FinancialAccount;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use RefreshDatabase;

    private FinancialAccount $cash;

    private FinancialAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::where('email', 'admin@jewelerp.in')->firstOrFail());

        $this->cash = FinancialAccount::create(['code' => 'T-CASH', 'name' => 'Test Cash', 'type' => 'cash', 'balance' => 10000]);
        $this->bank = FinancialAccount::create(['code' => 'T-BANK', 'name' => 'Test Bank', 'type' => 'bank', 'balance' => 50000]);
    }

    /**
     * @return array<string, array{string, bool, float, float}>
     */
    public static function balanceEffects(): array
    {
        return [
            'receipt adds to the account' => ['receipt', false, 12500, 50000],
            'payment takes from the account' => ['payment', false, 7500, 50000],
            'contra moves to the second account' => ['contra', true, 7500, 52500],
            'journal moves nothing' => ['journal', false, 10000, 50000],
        ];
    }

    #[DataProvider('balanceEffects')]
    public function test_posting_applies_the_voucher_type_to_the_balances(string $type, bool $withContra, float $cashAfter, float $bankAfter): void
    {
        $this->post(route('finance.vouchers.store'), $this->voucher([
            'type' => $type,
            'contra_account_id' => $withContra ? $this->bank->id : '',
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertEquals($cashAfter, $this->cash->refresh()->balance);
        $this->assertEquals($bankAfter, $this->bank->refresh()->balance);

        $voucher = Voucher::latest('id')->firstOrFail();
        $this->assertSame($type, $voucher->type);
        $this->assertSame($withContra ? $this->bank->id : null, $voucher->contra_account_id);
        $this->assertSame(1, ActivityLog::where('action', 'create_voucher')->where('subject_id', $voucher->id)->count());
    }

    #[DataProvider('balanceEffects')]
    public function test_deleting_reverses_exactly_what_posting_applied(string $type, bool $withContra): void
    {
        $this->post(route('finance.vouchers.store'), $this->voucher([
            'type' => $type,
            'contra_account_id' => $withContra ? $this->bank->id : '',
        ]))->assertSessionHasNoErrors();
        $voucher = Voucher::latest('id')->firstOrFail();

        $this->delete(route('finance.vouchers.destroy', $voucher))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertModelMissing($voucher);
        $this->assertEquals(10000, $this->cash->refresh()->balance);
        $this->assertEquals(50000, $this->bank->refresh()->balance);
        $this->assertSame(1, ActivityLog::where('action', 'delete_voucher')->count());
    }

    public function test_a_payment_larger_than_the_balance_is_refused(): void
    {
        $before = Voucher::count();

        $this->post(route('finance.vouchers.store'), $this->voucher(['type' => 'payment', 'amount' => '10000.01']))
            ->assertSessionHasErrors('amount');

        $this->assertStringContainsString('Test Cash has ₹10,000.00', session('errors')->first('amount'));
        $this->assertEquals(10000, $this->cash->refresh()->balance);
        $this->assertSame($before, Voucher::count());
    }

    public function test_a_contra_larger_than_the_source_balance_is_refused(): void
    {
        $this->post(route('finance.vouchers.store'), $this->voucher(['type' => 'contra', 'contra_account_id' => $this->bank->id, 'amount' => '20000']))
            ->assertSessionHasErrors('amount');

        $this->assertEquals(10000, $this->cash->refresh()->balance);
        $this->assertEquals(50000, $this->bank->refresh()->balance);
    }

    public function test_a_contra_needs_a_second_account_that_differs_from_the_first(): void
    {
        $this->post(route('finance.vouchers.store'), $this->voucher(['type' => 'contra', 'contra_account_id' => '']))
            ->assertSessionHasErrors(['contra_account_id' => 'Choose the account a contra voucher moves the money to.']);

        $this->post(route('finance.vouchers.store'), $this->voucher(['type' => 'contra', 'contra_account_id' => $this->cash->id]))
            ->assertSessionHasErrors(['contra_account_id' => 'A contra voucher must move money to a different account.']);

        $this->assertEquals(10000, $this->cash->refresh()->balance);
    }

    public function test_only_a_contra_takes_a_second_account(): void
    {
        $this->post(route('finance.vouchers.store'), $this->voucher(['type' => 'receipt', 'contra_account_id' => $this->bank->id]))
            ->assertSessionHasErrors('contra_account_id');

        $this->assertEquals(10000, $this->cash->refresh()->balance);
    }

    public function test_rejects_unknown_types_inactive_branches_and_long_narrations(): void
    {
        $inactive = Branch::query()->firstOrFail()->replicate(['code'])->fill(['code' => 'OFF-V', 'is_active' => false]);
        $inactive->save();

        $this->post(route('finance.vouchers.store'), $this->voucher([
            'type' => 'gift',
            'branch_id' => $inactive->id,
            'narration' => str_repeat('x', 256),
        ]))->assertSessionHasErrors(['type', 'branch_id', 'narration']);
    }

    public function test_deleting_is_refused_when_the_reversal_would_take_an_account_below_zero(): void
    {
        $this->post(route('finance.vouchers.store'), $this->voucher(['type' => 'receipt', 'amount' => '5000']))->assertSessionHasNoErrors();
        $receipt = Voucher::latest('id')->firstOrFail();
        $this->post(route('finance.vouchers.store'), $this->voucher(['type' => 'payment', 'amount' => '15000']))->assertSessionHasNoErrors();
        $this->assertEquals(0, $this->cash->refresh()->balance);

        $this->delete(route('finance.vouchers.destroy', $receipt))->assertSessionHasErrors('delete');

        $this->assertStringContainsString('reversing it would take Test Cash', session('errors')->first('delete'));
        $this->assertModelExists($receipt);
        $this->assertEquals(0, $this->cash->refresh()->balance);
    }

    public function test_a_repeated_delete_of_the_same_voucher_reverses_only_once(): void
    {
        $this->post(route('finance.vouchers.store'), $this->voucher(['type' => 'receipt', 'amount' => '2000']))->assertSessionHasNoErrors();
        $voucher = Voucher::latest('id')->firstOrFail();
        $action = app(DeleteVoucher::class);

        $action->handle($voucher);

        try {
            $action->handle($voucher);
            $this->fail('The second delete should have been refused.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('already deleted', $exception->errors()['delete'][0]);
        }

        $this->assertEquals(10000, $this->cash->refresh()->balance);
    }

    /**
     * @param  array<string, string|int>  $overrides
     * @return array<string, string|int>
     */
    private function voucher(array $overrides = []): array
    {
        return $overrides + [
            'branch_id' => Branch::where('is_active', true)->firstOrFail()->id,
            'type' => 'receipt',
            'account_id' => $this->cash->id,
            'amount' => '2500',
            'voucher_date' => now()->toDateString(),
            'narration' => 'Test voucher',
        ];
    }
}
