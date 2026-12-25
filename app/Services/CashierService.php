<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShiftStatus;
use App\Models\ActivityLog;
use App\Models\CashierShift;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashierService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function currentOpenShift(): ?CashierShift
    {
        return CashierShift::query()
            ->with(['user', 'closedBy'])
            ->where('status', ShiftStatus::Open->value)
            ->latest('opened_at')
            ->first();
    }

    public function openShift(User $actor, int $openingCash, ?string $notes = null): CashierShift
    {
        return DB::transaction(function () use ($actor, $openingCash, $notes): CashierShift {
            $existing = CashierShift::query()
                ->where('status', ShiftStatus::Open->value)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                throw ValidationException::withMessages([
                    'opening_cash' => ['Masih ada sesi kasir aktif. Tutup sesi sebelumnya terlebih dahulu.'],
                ]);
            }

            $shift = CashierShift::create([
                'user_id' => $actor->getKey(),
                'status' => ShiftStatus::Open,
                'opening_cash' => $openingCash,
                'total_cash_sales' => 0,
                'total_non_cash_sales' => 0,
                'expected_cash' => $openingCash,
                'transaction_count' => 0,
                'opening_notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'opened_at' => now(),
            ]);

            $this->auditLogger->record($shift, 'cashier_shift.opened', $actor, [], [
                'opening_cash' => $openingCash,
            ]);

            return $shift->fresh(['user']);
        });
    }

    public function closeShift(CashierShift $shift, User $actor, int $closingCash, ?string $notes = null): CashierShift
    {
        return DB::transaction(function () use ($shift, $actor, $closingCash, $notes): CashierShift {
            $locked = CashierShift::query()
                ->lockForUpdate()
                ->findOrFail($shift->getKey());

            if (! $locked->isOpen()) {
                throw ValidationException::withMessages([
                    'closing_cash' => ['Sesi kasir ini sudah ditutup.'],
                ]);
            }

            $closedAt = now();
            $totals = $this->calculateWindowTotals($locked->opened_at, $closedAt);
            $expectedCash = (int) $locked->opening_cash + $totals['cash_sales'];
            $difference = $closingCash - $expectedCash;

            $locked->forceFill([
                'closed_by' => $actor->getKey(),
                'status' => ShiftStatus::Closed,
                'total_cash_sales' => $totals['cash_sales'],
                'total_non_cash_sales' => $totals['non_cash_sales'],
                'expected_cash' => $expectedCash,
                'closing_cash' => $closingCash,
                'difference_amount' => $difference,
                'transaction_count' => $totals['transaction_count'],
                'closing_notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'closed_at' => $closedAt,
            ])->save();

            $this->auditLogger->record($locked, 'cashier_shift.closed', $actor, ['status' => ShiftStatus::Open->value], [
                'status' => ShiftStatus::Closed->value,
                'expected_cash' => $expectedCash,
                'closing_cash' => $closingCash,
                'difference_amount' => $difference,
                'transaction_count' => $totals['transaction_count'],
            ]);

            return $locked->fresh(['user', 'closedBy']);
        });
    }

    /**
     * @return array{
     *     cash_sales: int,
     *     non_cash_sales: int,
     *     expected_cash: int,
     *     transaction_count: int,
     *     cash_transaction_count: int,
     *     non_cash_transaction_count: int
     * }
     */
    public function calculateShiftTotals(CashierShift $shift): array
    {
        $totals = $this->calculateWindowTotals($shift->opened_at, $shift->closed_at ?? now());

        return [
            'cash_sales' => $totals['cash_sales'],
            'non_cash_sales' => $totals['non_cash_sales'],
            'expected_cash' => (int) $shift->opening_cash + $totals['cash_sales'],
            'transaction_count' => $totals['transaction_count'],
            'cash_transaction_count' => $totals['cash_transaction_count'],
            'non_cash_transaction_count' => $totals['non_cash_transaction_count'],
        ];
    }

    /**
     * Rincian pembayaran lunas pada satu sesi kasir, terbaru lebih dulu.
     *
     * @return Collection<int, Payment>
     */
    public function shiftPayments(CashierShift $shift): Collection
    {
        return Payment::query()
            ->with(['order', 'verifier'])
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$shift->opened_at, $shift->closed_at ?? now()])
            ->latest('paid_at')
            ->limit(50)
            ->get();
    }

    /**
     * @return array{
     *     total_paid: int,
     *     cash_sales: int,
     *     transfer_sales: int,
     *     qris_sales: int,
     *     transaction_count: int,
     *     unpaid_orders_count: int,
     *     printed_receipts_count: int
     * }
     */
    public function dailySummary(?CarbonInterface $date = null): array
    {
        $day = $date ? $date->copy() : now();
        $start = $day->copy()->startOfDay();
        $end = $day->copy()->endOfDay();

        $paidQuery = Payment::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$start, $end]);

        $cashSales = (int) (clone $paidQuery)->where('method', PaymentMethod::Cash->value)->sum('amount');
        $transferSales = (int) (clone $paidQuery)->where('method', PaymentMethod::Transfer->value)->sum('amount');
        $qrisSales = (int) (clone $paidQuery)->where('method', PaymentMethod::Qris->value)->sum('amount');

        $unpaidOrdersCount = Order::query()
            ->whereNotIn('status', [OrderStatus::Cancelled->value])
            ->whereIn('payment_status', [PaymentStatus::Unpaid->value, PaymentStatus::Pending->value])
            ->count();

        $printedReceiptsCount = ActivityLog::query()
            ->where('subject_type', Order::class)
            ->where('action', 'receipt.printed')
            ->whereBetween('created_at', [$start, $end])
            ->count();

        return [
            'total_paid' => $cashSales + $transferSales + $qrisSales,
            'cash_sales' => $cashSales,
            'transfer_sales' => $transferSales,
            'qris_sales' => $qrisSales,
            'transaction_count' => (clone $paidQuery)->count(),
            'unpaid_orders_count' => $unpaidOrdersCount,
            'printed_receipts_count' => $printedReceiptsCount,
        ];
    }

    /**
     * @return array{
     *     cash_sales: int,
     *     non_cash_sales: int,
     *     transaction_count: int,
     *     cash_transaction_count: int,
     *     non_cash_transaction_count: int
     * }
     */
    private function calculateWindowTotals(CarbonInterface $from, CarbonInterface $to): array
    {
        $query = Payment::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$from, $to]);

        $cashSales = (int) (clone $query)->where('method', PaymentMethod::Cash->value)->sum('amount');
        $nonCashSales = (int) (clone $query)->whereIn('method', [PaymentMethod::Transfer->value, PaymentMethod::Qris->value])->sum('amount');

        return [
            'cash_sales' => $cashSales,
            'non_cash_sales' => $nonCashSales,
            'transaction_count' => (clone $query)->count(),
            'cash_transaction_count' => (clone $query)->where('method', PaymentMethod::Cash->value)->count(),
            'non_cash_transaction_count' => (clone $query)->whereIn('method', [PaymentMethod::Transfer->value, PaymentMethod::Qris->value])->count(),
        ];
    }
}
