<?php

namespace Tests\Feature\Domains\Dashboard;

use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\MetalRate;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::where('email', 'admin@jewelerp.in')->firstOrFail());
    }

    public function test_rate_chart_shows_the_latest_ten_approved_rates_oldest_first(): void
    {
        MetalRate::where('metal_type', 'Gold')->where('purity', '24K')->delete();
        $ids = [];
        foreach (range(12, 1) as $daysAgo) {
            $ids[] = $this->rate('Gold', '24K', 7000 + $daysAgo, now()->subDays($daysAgo))->id;
        }
        $this->rate('Gold', '24K', 9999, now()->subHour(), 'pending');
        $this->rate('Gold', '24K', 8888, now()->addDay());

        $history = $this->get(route('dashboard'))->assertOk()->viewData('rateHistory');

        $this->assertSame(array_slice($ids, -10), $history->pluck('id')->all());
    }

    public function test_stock_valuation_matches_pricing_every_available_piece(): void
    {
        $goldRate22 = MetalRate::latestRate('Gold', '22K');
        $expected = 0.0;
        $pieces = InventoryItem::with('product')->where('status', 'available')->get();
        foreach ($pieces as $piece) {
            $metal = $piece->product->metal_type;
            $rate = MetalRate::latestRate($metal, $piece->purity, $piece->branch_id) ?: ($metal === 'Gold' ? $goldRate22 : 0.0);
            $expected += ((float) $piece->net_weight * $rate) + (float) $piece->stone_charge + (float) $piece->diamond_charge;
        }

        $response = $this->get(route('dashboard'))->assertOk();

        $this->assertEqualsWithDelta($expected, $response->viewData('stockValuation'), 0.01);
        $this->assertSame($pieces->count(), $response->viewData('availablePieces'));
        $response->assertSee("{$pieces->count()} pieces in vault");
    }

    public function test_silver_without_a_rate_counts_at_zero_and_is_flagged(): void
    {
        MetalRate::where('metal_type', 'Silver')->delete();
        $before = $this->get(route('dashboard'))->viewData('stockValuation');

        $this->silverPiece(500);

        $response = $this->get(route('dashboard'))->assertOk();
        $this->assertEqualsWithDelta($before, $response->viewData('stockValuation'), 0.01);
        $this->assertContains('Silver', $response->viewData('unpricedMetals'));
        $response->assertSee('Silver rate not set');
    }

    public function test_silver_with_a_rate_is_valued_at_the_silver_rate(): void
    {
        $before = $this->get(route('dashboard'))->viewData('stockValuation');
        $silverRate = MetalRate::latestRate('Silver', '999');
        $this->assertGreaterThan(0, $silverRate);

        $this->silverPiece(100);

        $response = $this->get(route('dashboard'))->assertOk();
        $this->assertEqualsWithDelta($before + (100 * $silverRate), $response->viewData('stockValuation'), 0.01);
        $response->assertDontSee('Silver rate not set');
    }

    public function test_an_invalid_branch_filter_is_ignored(): void
    {
        $consolidated = $this->get(route('dashboard'))->viewData('stockValuation');

        foreach (['abc', '999999', '1 OR 1=1', '-1'] as $branchId) {
            $response = $this->get(route('dashboard', ['branch_id' => $branchId]))->assertOk();
            $this->assertNull($response->viewData('branchId'));
            $this->assertEqualsWithDelta($consolidated, $response->viewData('stockValuation'), 0.01);
        }
    }

    public function test_a_valid_branch_filter_limits_the_stock_figures(): void
    {
        $bandra = Branch::where('code', 'MUM-BW')->firstOrFail();

        $response = $this->get(route('dashboard', ['branch_id' => (string) $bandra->id]))->assertOk();

        $this->assertSame($bandra->id, $response->viewData('branchId'));
        $this->assertSame(
            InventoryItem::where('status', 'available')->where('branch_id', $bandra->id)->count(),
            $response->viewData('availablePieces'),
        );
    }

    private function rate(string $metal, string $purity, float $perGram, mixed $effectiveAt, string $status = 'approved'): MetalRate
    {
        return MetalRate::create([
            'metal_type' => $metal,
            'purity' => $purity,
            'rate_per_gram' => $perGram,
            'effective_at' => $effectiveAt,
            'status' => $status,
        ]);
    }

    private function silverPiece(float $netWeight): InventoryItem
    {
        return InventoryItem::create([
            'item_code' => 'SLV-TEST-'.$netWeight,
            'barcode' => 'BC-SLV-TEST-'.$netWeight,
            'product_id' => Product::where('metal_type', 'Silver')->firstOrFail()->id,
            'branch_id' => Branch::where('is_head_office', true)->firstOrFail()->id,
            'gross_weight' => $netWeight,
            'net_weight' => $netWeight,
            'purity' => '999',
            'status' => 'available',
        ]);
    }
}
