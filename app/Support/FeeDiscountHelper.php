<?php

namespace App\Support;

class FeeDiscountHelper
{
    public static function calculateDiscountAmount(float $grossAmount, string $discountType, float $value): float
    {
        $gross = max(0.0, $grossAmount);
        $val = max(0.0, $value);

        $raw = $discountType === 'Percentage'
            ? $gross * (min(100.0, $val) / 100.0)
            : $val;

        return round(min($gross, max(0.0, $raw)), 2);
    }

    public static function netPayable(object $fee): float
    {
        $gross = max(0.0, (float) ($fee->amount ?? 0));
        $discount = max(0.0, (float) ($fee->discount_amount ?? 0));

        return round(max(0.0, $gross - $discount), 2);
    }

    public static function netPayableSql(string $table = 'fees'): string
    {
        return "CASE WHEN {$table}.amount > COALESCE({$table}.discount_amount, 0) THEN ({$table}.amount - COALESCE({$table}.discount_amount, 0)) ELSE 0 END";
    }

    public static function collectedSql(string $table = 'fees'): string
    {
        $netSql = self::netPayableSql($table);

        return "COALESCE({$table}.paid_amount, {$netSql})";
    }
}
