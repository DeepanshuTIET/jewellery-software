<?php

namespace App\Modules\Rates\Tests\Feature;

use App\Modules\Core\Models\ActivityLog;
use App\Modules\Core\Models\ApprovalRequest;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\User;
use App\Modules\Rates\Models\MetalRate;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteRateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('email', 'admin@jewelerp.in')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_the_only_approved_rate_in_effect_cannot_be_deleted(): void
    {
        $only = $this->rate('Silver', '925', 90);

        $this->from(route('rates.index'))
            ->delete(route('rates.destroy', $only))
            ->assertRedirect(route('rates.index'))
            ->assertSessionHasErrors(['delete' => "Can't delete the Silver 925 rate: it is the only approved rate in effect for all branches, so prices would fall to zero. Publish a new rate first, then delete this one."]);

        $this->assertModelExists($only);
        $this->assertEqualsWithDelta(90, MetalRate::latestRate('Silver', '925'), 0.001);
    }

    public function test_the_current_rate_can_be_deleted_when_an_older_approved_rate_takes_over(): void
    {
        $older = $this->rate('Silver', '925', 90, now()->subDay());
        $current = $this->rate('Silver', '925', 92);

        $this->delete(route('rates.destroy', $current))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertModelMissing($current);
        $this->assertEqualsWithDelta(90, MetalRate::latestRate('Silver', '925'), 0.001);
        $this->assertModelExists($older);
        $this->assertTrue(ActivityLog::where('module', 'MetalRates')->where('action', 'delete')->exists());
    }

    public function test_a_global_rate_does_not_count_on_a_branch_rate_to_take_over(): void
    {
        $global = $this->rate('Silver', '925', 90);
        $this->rate('Silver', '925', 91, branchId: Branch::firstOrFail()->id);

        $this->delete(route('rates.destroy', $global))->assertSessionHasErrors('delete');

        $this->assertModelExists($global);
    }

    public function test_a_branch_rate_can_be_deleted_when_the_global_rate_takes_over(): void
    {
        $this->rate('Silver', '925', 90);
        $branchRate = $this->rate('Silver', '925', 91, branchId: Branch::firstOrFail()->id);

        $this->delete(route('rates.destroy', $branchRate))->assertSessionHasNoErrors();

        $this->assertModelMissing($branchRate);
    }

    public function test_pending_and_future_rates_delete_freely(): void
    {
        $future = $this->rate('Silver', '925', 95, now()->addDay());
        $pending = $this->rate('Silver', '925', 96, status: 'pending');

        $this->delete(route('rates.destroy', $future))->assertSessionHasNoErrors();
        $this->delete(route('rates.destroy', $pending))->assertSessionHasNoErrors();

        $this->assertModelMissing($future);
        $this->assertModelMissing($pending);
    }

    public function test_deleting_a_pending_rate_closes_its_open_request(): void
    {
        $pending = $this->rate('Gold', '24K', MetalRate::latestRate('Gold', '24K') + 10, status: 'pending');
        $request = ApprovalRequest::create([
            'type' => 'rate_change',
            'subject_type' => Relation::getMorphAlias(MetalRate::class),
            'subject_id' => $pending->id,
            'requested_by' => $this->admin->id,
            'reason' => 'Rate update request',
        ]);

        $this->delete(route('rates.destroy', $pending))->assertSessionHasNoErrors();

        $request->refresh();
        $this->assertSame('rejected', $request->status);
        $this->assertSame('Rate entry deleted before a decision.', $request->decision_notes);
        $this->assertNotNull($request->decided_at);
    }

    private function rate(string $metal, string $purity, float $rate, mixed $effectiveAt = null, string $status = 'approved', ?int $branchId = null): MetalRate
    {
        return MetalRate::create([
            'branch_id' => $branchId,
            'metal_type' => $metal,
            'purity' => $purity,
            'rate_per_gram' => $rate,
            'effective_at' => $effectiveAt ?? now()->subMinute(),
            'status' => $status,
            'created_by' => $this->admin->id,
            'approved_by' => $status === 'approved' ? $this->admin->id : null,
        ]);
    }
}
