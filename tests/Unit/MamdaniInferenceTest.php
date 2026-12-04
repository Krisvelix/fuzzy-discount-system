<?php

use App\Services\Fuzzy\MamdaniInference;
use App\Services\Fuzzy\RuleBase;

test('rule base contains all nine unique stock and discount-pressure combinations', function () {
    $rules = RuleBase::getRules();
    expect($rules)->toHaveCount(9);

    $combinations = array_map(
        fn ($rule) => "{$rule['stok']}-{$rule['tekanan_diskon']}",
        $rules
    );
    expect(array_unique($combinations))->toHaveCount(9);
});

test('discount pressure combines storage and sales memberships', function () {
    $result = MamdaniInference::calculateDiscount(50, 90, 50);

    expect($result['discount_pressure'])->toBe([
        'rendah' => 0.0,
        'sedang' => 1.0,
        'tinggi' => 0.0,
    ]);
});

test('stock, storage, and sales each influence the discount recommendation', function () {
    $lowStock = MamdaniInference::calculateDiscount(0, 90, 50);
    $highStock = MamdaniInference::calculateDiscount(100, 90, 50);
    $freshPopular = MamdaniInference::calculateDiscount(50, 0, 100);
    $stalePopular = MamdaniInference::calculateDiscount(50, 180, 100);
    $freshPopularSales = MamdaniInference::calculateDiscount(50, 0, 100);
    $freshSlowSales = MamdaniInference::calculateDiscount(50, 0, 0);

    expect($lowStock['discount'])->toBeLessThan($highStock['discount']);
    expect($freshPopular['discount'])->toBeLessThan($stalePopular['discount']);
    expect($freshPopularSales['discount'])->toBeLessThan($freshSlowSales['discount']);
});

test('the nine-rule base produces active rules across the input domain', function () {
    foreach ([0, 20, 50, 80, 100] as $stock) {
        foreach ([0, 30, 60, 90, 120, 150, 180] as $storageDays) {
            foreach ([0, 20, 50, 80, 100] as $sales) {
                $result = MamdaniInference::calculateDiscount($stock, $storageDays, $sales);

                expect($result['active_rules'])->not->toBeEmpty();
            }
        }
    }
});

test('extreme high stock, old storage, low sales produces high discount', function () {
    $result = MamdaniInference::calculateDiscount(90, 160, 10);

    expect($result['aggregated_alpha']['tinggi'])->toBe(1.0);
    expect($result['discount'])->toBeGreaterThan(35.0);
    expect($result['category'])->toBe('Diskon Tinggi');
});

test('extreme low stock, new storage, high sales produces low discount', function () {
    $result = MamdaniInference::calculateDiscount(10, 15, 90);

    expect($result['aggregated_alpha']['rendah'])->toBe(1.0);
    expect($result['discount'])->toBeLessThan(15.0);
    expect($result['category'])->toBe('Diskon Rendah');
});

test('sample product Tas Wanita calculates valid recommendation', function () {
    // Contoh data Anggota 3: Stok 100, Lama penyimpanan 120 hari, Penjualan 10/bulan
    $result = MamdaniInference::calculateDiscount(100, 120, 10);

    expect($result['discount'])->toBeFloat();
    expect($result['discount'])->toBeGreaterThan(25.0);
    expect($result['active_rules'])->not->toBeEmpty();
});

test('low discount centroid stays within one percent of its analytical value', function () {
    $discount = MamdaniInference::defuzzifyCentroid([
        'rendah' => 1.0,
        'sedang' => 0.0,
        'tinggi' => 0.0,
    ]);

    expect(abs($discount - (70 / 9)))->toBeLessThan((70 / 9) * 0.01);
});

test('medium discount centroid equals its analytical center', function () {
    $discount = MamdaniInference::defuzzifyCentroid([
        'rendah' => 0.0,
        'sedang' => 1.0,
        'tinggi' => 0.0,
    ]);

    expect($discount)->toBe(25.0);
});

test('high discount centroid stays within one percent of its analytical value', function () {
    $discount = MamdaniInference::defuzzifyCentroid([
        'rendah' => 0.0,
        'sedang' => 0.0,
        'tinggi' => 1.0,
    ]);

    expect(abs($discount - (380 / 9)))->toBeLessThan((380 / 9) * 0.01);
});
