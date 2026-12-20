<?php

namespace App\Support;

class InvoiceBilling
{
    public static function collectedSql(string $table = 'invoices'): string
    {
        return "CASE
            WHEN {$table}.status = 'Paid' THEN {$table}.total_amount
            WHEN {$table}.status = 'Cancelled' THEN 0
            WHEN COALESCE({$table}.paid_amount, 0) <= 0 THEN 0
            WHEN COALESCE({$table}.paid_amount, 0) >= {$table}.total_amount THEN {$table}.total_amount
            ELSE COALESCE({$table}.paid_amount, 0)
        END";
    }

    public static function outstandingSql(string $table = 'invoices'): string
    {
        return "CASE
            WHEN {$table}.status IN ('Paid', 'Cancelled') THEN 0
            WHEN COALESCE({$table}.paid_amount, 0) <= 0 THEN {$table}.total_amount
            WHEN COALESCE({$table}.paid_amount, 0) >= {$table}.total_amount THEN 0
            ELSE ({$table}.total_amount - COALESCE({$table}.paid_amount, 0))
        END";
    }

    public static function collectedAmount(object $invoice): float
    {
        $total = max(0.0, (float) ($invoice->total_amount ?? 0));
        $status = (string) ($invoice->status ?? 'Pending');
        if ($status === 'Paid') {
            return round($total, 2);
        }
        if ($status === 'Cancelled') {
            return 0.0;
        }

        $paid = max(0.0, (float) ($invoice->paid_amount ?? 0));
        return round(min($total, $paid), 2);
    }

    public static function balanceAmount(object $invoice): float
    {
        $total = max(0.0, (float) ($invoice->total_amount ?? 0));
        $status = (string) ($invoice->status ?? 'Pending');
        if (in_array($status, ['Paid', 'Cancelled'], true)) {
            return 0.0;
        }

        return round(max(0.0, $total - self::collectedAmount($invoice)), 2);
    }

    /**
     * @return array{status: string, paid_amount: float, balance: float}
     */
    public static function reconcile(float $totalAmount, float $paidAmount, ?string $currentStatus = null): array
    {
        $total = round(max(0.0, $totalAmount), 2);
        if ($currentStatus === 'Cancelled') {
            return ['status' => 'Cancelled', 'paid_amount' => 0.0, 'balance' => 0.0];
        }

        $paid = round(max(0.0, min($total, $paidAmount)), 2);
        if ($total <= 0.0 || $paid >= $total - 0.005) {
            return ['status' => 'Paid', 'paid_amount' => $total, 'balance' => 0.0];
        }
        if ($paid > 0.0) {
            return ['status' => 'Partial', 'paid_amount' => $paid, 'balance' => round($total - $paid, 2)];
        }

        return ['status' => 'Pending', 'paid_amount' => 0.0, 'balance' => $total];
    }
}
