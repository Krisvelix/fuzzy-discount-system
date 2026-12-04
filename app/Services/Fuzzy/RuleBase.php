<?php

namespace App\Services\Fuzzy;

class RuleBase
{
    /**
     * @return list<array{stok: string, tekanan_diskon: string, diskon: string}>
     */
    public static function getRules(): array
    {
        return [
            ['stok' => 'sedikit', 'tekanan_diskon' => 'rendah', 'diskon' => 'rendah'], // R1
            ['stok' => 'sedikit', 'tekanan_diskon' => 'sedang', 'diskon' => 'rendah'], // R2
            ['stok' => 'sedikit', 'tekanan_diskon' => 'tinggi', 'diskon' => 'sedang'], // R3
            ['stok' => 'sedang', 'tekanan_diskon' => 'rendah', 'diskon' => 'rendah'], // R4
            ['stok' => 'sedang', 'tekanan_diskon' => 'sedang', 'diskon' => 'sedang'], // R5
            ['stok' => 'sedang', 'tekanan_diskon' => 'tinggi', 'diskon' => 'tinggi'], // R6
            ['stok' => 'banyak', 'tekanan_diskon' => 'rendah', 'diskon' => 'sedang'], // R7
            ['stok' => 'banyak', 'tekanan_diskon' => 'sedang', 'diskon' => 'tinggi'], // R8
            ['stok' => 'banyak', 'tekanan_diskon' => 'tinggi', 'diskon' => 'tinggi'], // R9
        ];
    }
}
