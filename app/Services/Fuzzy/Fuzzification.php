<?php

namespace App\Services\Fuzzy;

class Fuzzification
{
    private const MEMBERSHIP_FUNCTIONS = [
        'stok' => [
            'label' => 'Jumlah Stok',
            'input' => 'stock',
            'unit' => 'unit',
            'domain' => [0, 100],
            'sets' => [
                'sedikit' => ['type' => 'trapezoid', 'parameters' => [0, 0, 20, 40]],
                'sedang' => ['type' => 'triangle', 'parameters' => [20, 50, 80]],
                'banyak' => ['type' => 'trapezoid', 'parameters' => [60, 80, 100, 100]],
            ],
        ],
        'penyimpanan' => [
            'label' => 'Lama Penyimpanan',
            'input' => 'storage_duration',
            'unit' => 'hari',
            'domain' => [0, 180],
            'sets' => [
                'baru' => ['type' => 'trapezoid', 'parameters' => [0, 0, 30, 60]],
                'sedang' => ['type' => 'triangle', 'parameters' => [30, 90, 150]],
                'lama' => ['type' => 'trapezoid', 'parameters' => [120, 150, 180, 180]],
            ],
        ],
        'penjualan' => [
            'label' => 'Penjualan Bulanan',
            'input' => 'monthly_sales',
            'unit' => 'unit/bulan',
            'domain' => [0, 100],
            'sets' => [
                'rendah' => ['type' => 'trapezoid', 'parameters' => [0, 0, 20, 40]],
                'sedang' => ['type' => 'triangle', 'parameters' => [20, 50, 80]],
                'tinggi' => ['type' => 'trapezoid', 'parameters' => [60, 80, 100, 100]],
            ],
        ],
    ];

    /**
     * @return array<string, array{label: string, input: string, unit: string, domain: array{int, int}, sets: array<string, array{type: string, parameters: list<int>}>}>
     */
    public static function getMembershipFunctions(): array
    {
        return self::MEMBERSHIP_FUNCTIONS;
    }

    /**
     * Menghitung derajat keanggotaan untuk variabel stok.
     *
     * @return array<string, float>
     */
    public static function fuzzifyStock(float $stock): array
    {
        return self::calculateMemberships($stock, self::MEMBERSHIP_FUNCTIONS['stok']['sets']);
    }

    /**
     * Menghitung derajat keanggotaan untuk lama penyimpanan.
     *
     * @return array<string, float>
     */
    public static function fuzzifyStorage(float $days): array
    {
        return self::calculateMemberships($days, self::MEMBERSHIP_FUNCTIONS['penyimpanan']['sets']);
    }

    /**
     * Menghitung derajat keanggotaan untuk tingkat penjualan.
     *
     * @return array<string, float>
     */
    public static function fuzzifySales(float $sales): array
    {
        return self::calculateMemberships($sales, self::MEMBERSHIP_FUNCTIONS['penjualan']['sets']);
    }

    /**
     * Melakukan fuzzifikasi seluruh variabel input.
     *
     * @return array<string, array<string, float>>
     */
    public static function fuzzify(
        float $stock,
        float $storageDays,
        float $sales
    ): array {
        return [
            'stok' => self::fuzzifyStock($stock),
            'penyimpanan' => self::fuzzifyStorage($storageDays),
            'penjualan' => self::fuzzifySales($sales),
        ];
    }

    /**
     * @param  array<string, array{type: string, parameters: list<int>}>  $sets
     * @return array<string, float>
     */
    private static function calculateMemberships(float $value, array $sets): array
    {
        $memberships = [];

        foreach ($sets as $name => $definition) {
            $memberships[$name] = match ($definition['type']) {
                'triangle' => MembershipFunction::triangle($value, ...$definition['parameters']),
                'trapezoid' => MembershipFunction::trapezoid($value, ...$definition['parameters']),
            };
        }

        return $memberships;
    }
}
