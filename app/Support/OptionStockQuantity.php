<?php

namespace App\Support;

class OptionStockQuantity
{
    public static function fromName($optionName): int
    {
        $name = strtr((string) $optionName, [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]);

        if (preg_match('/^\s*(\d+)\s*(?:pics?|pcs?|pieces?|পিস|পিচ)/iu', $name, $matches)) {
            return max(1, (int) $matches[1]);
        }

        return 1;
    }
}
