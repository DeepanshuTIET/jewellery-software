<?php

namespace Tests\Unit;

use App\Services\JewelleryPriceCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The POS previews totals in the browser with resources/js/pos-calc.js. Both that module
 * (tests/js/pos-calc.test.js) and the server calculator are held to the same fixture file,
 * so the amount a cashier sees is the amount that gets invoiced.
 */
class PosCalcParityTest extends TestCase
{
    /**
     * @return iterable<string, array{array<int, array<string, mixed>>, array<string, mixed>, array<string, mixed>}>
     */
    public static function cases(): iterable
    {
        $cases = json_decode(file_get_contents(__DIR__.'/../fixtures/pos-calc-cases.json'), true, flags: JSON_THROW_ON_ERROR);

        foreach ($cases as $case) {
            yield $case['name'] => [$case['items'], $case['options'], $case['expected']];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $expected
     */
    #[DataProvider('cases')]
    public function test_server_calculator_matches_fixture(array $items, array $options, array $expected): void
    {
        $actual = (new JewelleryPriceCalculator)->calculateInvoice($items, $options);

        foreach ($expected['items'] ?? [] as $index => $expectedItem) {
            foreach ($expectedItem as $key => $value) {
                $this->assertEquals($value, $actual['items'][$index][$key], "items[$index].$key");
            }
        }
        unset($expected['items']);

        foreach ($expected as $key => $value) {
            $this->assertEquals($value, $actual[$key], $key);
        }
    }
}
