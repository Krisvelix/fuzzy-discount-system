<?php

namespace App\Services\Fuzzy;

class MamdaniInference
{
    private const OUTPUT_MEMBERSHIP_FUNCTIONS = [
        'label' => 'Persentase Diskon',
        'unit' => '%',
        'domain' => [0, 50],
        'sets' => [
            'rendah' => ['type' => 'trapezoid', 'parameters' => [0, 0, 10, 20]],
            'sedang' => ['type' => 'triangle', 'parameters' => [15, 25, 35]],
            'tinggi' => ['type' => 'trapezoid', 'parameters' => [30, 40, 50, 50]],
        ],
    ];

    /**
     * @return array{inputs: array<string, array{label: string, input: string, unit: string, domain: array{int, int}, sets: array<string, array{type: string, parameters: list<int>}>}>, output: array{label: string, unit: string, domain: array{int, int}, sets: array<string, array{type: string, parameters: list<int>}>}}
     */
    public static function getMembershipFunctions(): array
    {
        return [
            'inputs' => Fuzzification::getMembershipFunctions(),
            'output' => self::OUTPUT_MEMBERSHIP_FUNCTIONS,
        ];
    }

    /**
     * Fungsi keanggotaan variabel output Diskon (Domain: 0% - 50%).
     */
    public static function getDiscountMembership(float $z, string $category): float
    {
        $definition = self::OUTPUT_MEMBERSHIP_FUNCTIONS['sets'][$category] ?? null;

        if ($definition === null) {
            return 0.0;
        }

        return match ($definition['type']) {
            'triangle' => MembershipFunction::triangle($z, ...$definition['parameters']),
            'trapezoid' => MembershipFunction::trapezoid($z, ...$definition['parameters']),
        };
    }

    /**
     * Proses Inferensi Mamdani:
     * 1. Implikasi menggunakan operator MIN
     * 2. Agregasi menggunakan operator MAX
     */
    public static function infer(array $fuzzified): array
    {
        $rules = RuleBase::getRules();
        $discountPressure = self::fuzzifyDiscountPressure($fuzzified);

        $aggregatedAlpha = [
            'rendah' => 0.0,
            'sedang' => 0.0,
            'tinggi' => 0.0,
        ];

        $activeRules = [];

        foreach ($rules as $index => $rule) {
            $muStok = $fuzzified['stok'][$rule['stok']] ?? 0.0;
            $muTekananDiskon = $discountPressure[$rule['tekanan_diskon']];

            // Operator MIN untuk implikasi
            $alpha = min($muStok, $muTekananDiskon);

            if ($alpha > 0) {
                $activeRules[] = [
                    'rule_number' => $index + 1,
                    'condition' => "IF stok {$rule['stok']} AND tekanan diskon {$rule['tekanan_diskon']}",
                    'output' => $rule['diskon'],
                    'alpha' => round($alpha, 4),
                ];

                // Operator MAX untuk agregasi himpunan output yang sama
                $outputSet = $rule['diskon'];
                if ($alpha > $aggregatedAlpha[$outputSet]) {
                    $aggregatedAlpha[$outputSet] = $alpha;
                }
            }
        }

        return [
            'aggregated_alpha' => $aggregatedAlpha,
            'active_rules' => $activeRules,
            'discount_pressure' => $discountPressure,
            'rule_count' => count($rules),
        ];
    }

    /**
     * @param  array<string, array<string, float>>  $fuzzified
     * @return array{rendah: float, sedang: float, tinggi: float}
     */
    private static function fuzzifyDiscountPressure(array $fuzzified): array
    {
        return [
            'rendah' => min(
                $fuzzified['penyimpanan']['baru'],
                $fuzzified['penjualan']['tinggi'],
            ),
            'sedang' => max(
                $fuzzified['penyimpanan']['sedang'],
                $fuzzified['penjualan']['sedang'],
            ),
            'tinggi' => max(
                $fuzzified['penyimpanan']['lama'],
                $fuzzified['penjualan']['rendah'],
            ),
        ];
    }

    /**
     * Proses Defuzzifikasi menggunakan metode Centroid (Center of Gravity).
     */
    public static function defuzzifyCentroid(array $aggregatedAlpha, int $samples = 100): float
    {
        [$minDomain, $maxDomain] = self::OUTPUT_MEMBERSHIP_FUNCTIONS['domain'];
        $step = ($maxDomain - $minDomain) / $samples;

        $numerator = 0.0;
        $denominator = 0.0;

        for ($i = 0; $i <= $samples; $i++) {
            $z = $minDomain + ($i * $step);

            $muRendah = min($aggregatedAlpha['rendah'], self::getDiscountMembership($z, 'rendah'));
            $muSedang = min($aggregatedAlpha['sedang'], self::getDiscountMembership($z, 'sedang'));
            $muTinggi = min($aggregatedAlpha['tinggi'], self::getDiscountMembership($z, 'tinggi'));

            $muCombined = max($muRendah, $muSedang, $muTinggi);
            $integrationWeight = ($i === 0 || $i === $samples) ? 0.5 : 1.0;

            $numerator += $integrationWeight * $z * $muCombined;
            $denominator += $integrationWeight * $muCombined;
        }

        if ($denominator == 0.0) {
            return 0.0;
        }

        return round($numerator / $denominator, 2);
    }

    /**
     * Method utama untuk dipanggil oleh Backend (Anggota 3).
     * Menerima input mentah produk dan mengembalikan hasil perhitungan lengkap.
     */
    public static function calculateDiscount(float $stock, float $storageDays, float $sales): array
    {
        // Amankan input agar selalu berada dalam batas domain Anggota 1
        $clampedStock = max(0.0, min(100.0, $stock));
        $clampedStorage = max(0.0, min(180.0, $storageDays));
        $clampedSales = max(0.0, min(100.0, $sales));

        // 1. Fuzzifikasi (Modul Anggota 1)
        $fuzzified = Fuzzification::fuzzify($clampedStock, $clampedStorage, $clampedSales);

        // 2. Inferensi MIN & Agregasi MAX (Modul Anggota 2)
        $inferenceResult = self::infer($fuzzified);

        // 3. Defuzzifikasi Centroid (Modul Anggota 2)
        $discountPercentage = self::defuzzifyCentroid($inferenceResult['aggregated_alpha']);

        // Label kategori untuk mempermudah tampilan UI (Anggota 4)
        $category = match (true) {
            $discountPercentage >= 30.0 => 'Diskon Tinggi',
            $discountPercentage >= 15.0 => 'Diskon Sedang',
            default => 'Diskon Rendah',
        };

        return [
            'fuzzification' => $fuzzified,
            'discount_pressure' => $inferenceResult['discount_pressure'],
            'aggregated_alpha' => $inferenceResult['aggregated_alpha'],
            'active_rules' => $inferenceResult['active_rules'],
            'rule_count' => $inferenceResult['rule_count'],
            'discount' => $discountPercentage,
            'category' => $category,
            'membership_functions' => self::getMembershipFunctions(),
        ];
    }
}
