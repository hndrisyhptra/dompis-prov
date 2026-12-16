<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class BulkWorkOrderNumbers
{
    public static function parse(string $input): array
    {
        $numbers = preg_split('/[\s,;]+/u', trim($input), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (! $numbers || count($numbers) > 50) {
            throw ValidationException::withMessages(['numbers' => 'Masukkan 1–50 No WO. Maksimal 50 entri termasuk nomor duplikat.']);
        }
        foreach ($numbers as $number) {
            if (mb_strlen($number) > 191) {
                throw ValidationException::withMessages(['numbers' => 'Setiap No WO maksimal 191 karakter.']);
            }
        }

        return $numbers;
    }
}
