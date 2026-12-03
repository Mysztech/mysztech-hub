<?php

namespace App\Services;

use App\Enums\CashManagementTypeEnum;
use App\Enums\PaymentTypeCategoryEnum;
use App\Enums\ReceiptStatusEnum;
use App\Models\CashManagement;
use App\Models\PaymentType;
use App\Models\Receipt;
use App\Models\Shift;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Closes a shift that was left open (e.g. the POS device is unavailable),
 * mirroring the reconciliation the mobile app performs when a staff member
 * closes a shift on the device: it derives the sales summary and cash
 * reconciliation figures from the shift's receipts/cash movements rather
 * than trusting client-supplied totals.
 */
class CloseShiftService
{
    public function close(Shift $shift, float $actualCash): Shift
    {
        return DB::transaction(function () use ($shift, $actualCash) {
            $summary = $this->buildSummary($shift);

            $expectedCash = round(
                (float) $shift->starting_cash
                    + $summary['cash_payments']
                    - $summary['cash_refunds']
                    + $summary['paid_in']
                    - $summary['paid_out']
                    - $summary['safe_drop'],
                2
            );

            $shift->update([
                'closed_at' => now(),
                'closed_by' => Auth::user()?->staff?->id,
                'expected_cash' => $expectedCash,
                'actual_cash' => $actualCash,
                'short_cash' => round($actualCash - $expectedCash, 2),
                'cash_payments' => $summary['cash_payments'],
                'cash_refunds' => $summary['cash_refunds'],
                'sales_summary_json' => $summary['sales_summary_json'],
            ]);

            return $shift->fresh();
        });
    }

    /**
     * Re-derives the sales summary and cash reconciliation figures for a
     * shift that is already closed, from its current receipts/cash
     * movements. Keeps the previously recorded actual cash count as-is and
     * only recomputes the figures derived from other data.
     */
    public function recalculate(Shift $shift): Shift
    {
        return DB::transaction(function () use ($shift) {
            $summary = $this->buildSummary($shift);

            $expectedCash = round(
                (float) $shift->starting_cash
                    + $summary['cash_payments']
                    - $summary['cash_refunds']
                    + $summary['paid_in']
                    - $summary['paid_out']
                    - $summary['safe_drop'],
                2
            );

            $shift->update([
                'expected_cash' => $expectedCash,
                'short_cash' => round((float) $shift->actual_cash - $expectedCash, 2),
                'cash_payments' => $summary['cash_payments'],
                'cash_refunds' => $summary['cash_refunds'],
                'sales_summary_json' => $summary['sales_summary_json'],
            ]);

            return $shift->fresh();
        });
    }

    /**
     * @return array{cash_payments: float, cash_refunds: float, paid_in: float, paid_out: float, sales_summary_json: array}
     */
    private function buildSummary(Shift $shift): array
    {
        $receipts = Receipt::query()->where('shift_id', $shift->id)->get();

        $normal = $receipts->whereNotIn('receipt_status', [
            ReceiptStatusEnum::Cancelled()->value,
            ReceiptStatusEnum::Refunded()->value,
        ]);
        $refunded = $receipts->where('receipt_status', ReceiptStatusEnum::Refunded()->value);

        // Cast to string: payment_type_category is varchar on Postgres
        // (enum() migrates to varchar + check constraint there), which has
        // no `= integer` operator.
        $cashPaymentTypeNames = PaymentType::query()
            ->where('payment_type_category', (string) PaymentTypeCategoryEnum::Cash()->value)
            ->pluck('name')
            ->all();

        [$paymentTypeTotals, $cashPayments, $cashRefunds] = $this->summarizePayments($receipts, $cashPaymentTypeNames);

        // Cast to string: cash_managements.type is varchar on Postgres.
        $paidIn = (float) CashManagement::query()
            ->where('shift_id', $shift->id)
            ->whereNull('cancelled_at')
            ->where('type', (string) CashManagementTypeEnum::PayIn()->value)
            ->sum('amount');

        $paidOut = (float) CashManagement::query()
            ->where('shift_id', $shift->id)
            ->whereNull('cancelled_at')
            ->where('type', (string) CashManagementTypeEnum::PayOut()->value)
            ->sum('amount');

        $safeDrop = (float) CashManagement::query()
            ->where('shift_id', $shift->id)
            ->whereNull('cancelled_at')
            ->where('type', (string) CashManagementTypeEnum::SafeDrop()->value)
            ->sum('amount');

        return [
            'cash_payments' => round($cashPayments, 2),
            'cash_refunds' => round($cashRefunds, 2),
            'paid_in' => $paidIn,
            'paid_out' => $paidOut,
            'safe_drop' => $safeDrop,
            'sales_summary_json' => [
                'gross_sales' => round((float) $normal->sum('gross_sale'), 2),
                'refunds' => round((float) $refunded->sum('payable_amount'), 2),
                'discounts' => round((float) $normal->sum('total_discount'), 2),
                'adjustment' => round((float) $normal->sum('adjusted_price'), 2),
                'net_sales' => round(
                    ((float) $normal->sum('net_sale')) - ((float) $refunded->sum('net_sale')),
                    2
                ),
                'taxes' => round((float) $normal->sum('total_taxes'), 2),
                'rounding' => round((float) $normal->sum('total_cash_rounding'), 2),
                'payment_type' => $paymentTypeTotals,
            ],
        ];
    }

    /**
     * Groups payments (including split payments) by payment type name, netting
     * refunds against payments for the same type, and totals the cash-category
     * portion separately for the cash-drawer reconciliation.
     *
     * @return array{0: array<int, array{paymentTypeName: string, amount: float}>, 1: float, 2: float}
     */
    private function summarizePayments($receipts, array $cashPaymentTypeNames): array
    {
        $totalsByType = [];
        $cashPayments = 0.0;
        $cashRefunds = 0.0;

        foreach ($receipts as $receipt) {
            if ($receipt->receipt_status == ReceiptStatusEnum::Cancelled()->value) {
                continue;
            }

            $isRefunded = $receipt->receipt_status == ReceiptStatusEnum::Refunded()->value;

            $portions = [];

            if ($receipt->payment_type === 'Split Payment' && ! empty($receipt->split_amount)) {
                $splitData = is_string($receipt->split_amount)
                    ? json_decode($receipt->split_amount, true)
                    : $receipt->split_amount;

                foreach (($splitData['payments'] ?? []) as $payment) {
                    $portions[] = [
                        'name' => $payment['payment_type'] ?? 'Unknown',
                        'amount' => (float) ($payment['amount'] ?? 0),
                    ];
                }
            } else {
                $portions[] = [
                    'name' => $receipt->payment_type ?? 'Unknown',
                    'amount' => (float) $receipt->payable_amount,
                ];
            }

            foreach ($portions as $portion) {
                $name = $portion['name'];
                $amount = $portion['amount'];

                $totalsByType[$name] = ($totalsByType[$name] ?? 0) + ($isRefunded ? -$amount : $amount);

                if (in_array($name, $cashPaymentTypeNames, true)) {
                    if ($isRefunded) {
                        $cashRefunds += $amount;
                    } else {
                        $cashPayments += $amount;
                    }
                }
            }
        }

        $paymentTypeTotals = collect($totalsByType)
            ->map(fn ($amount, $name) => [
                'paymentTypeName' => $name,
                'amount' => round($amount, 2),
            ])
            ->values()
            ->all();

        return [$paymentTypeTotals, $cashPayments, $cashRefunds];
    }
}
