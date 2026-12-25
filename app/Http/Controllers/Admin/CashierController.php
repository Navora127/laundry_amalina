<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CloseCashierShiftRequest;
use App\Http\Requests\Admin\StoreCashierShiftRequest;
use App\Http\Requests\Admin\UpdateReceiptSettingsRequest;
use App\Models\CashierShift;
use App\Models\Order;
use App\Services\CashierService;
use App\Services\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CashierController extends Controller
{
    public function __construct(
        private readonly CashierService $cashier,
        private readonly ReceiptService $receipts,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);

        $search = $request->string('search')->trim()->toString();
        $filter = $request->string('payment')->toString();

        $query = Order::query()
            ->with(['payments.verifier', 'items'])
            ->whereNotIn('status', [OrderStatus::Cancelled->value])
            ->latest();

        if ($filter === 'unpaid') {
            $query->whereIn('payment_status', [PaymentStatus::Unpaid->value, PaymentStatus::Pending->value]);
        } elseif ($filter === 'paid') {
            $query->where('payment_status', PaymentStatus::Paid->value);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone_e164', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate(12)->withQueryString();
        $summary = $this->cashier->dailySummary();
        $activeShift = $this->cashier->currentOpenShift();
        $activeShiftTotals = $activeShift !== null ? $this->cashier->calculateShiftTotals($activeShift) : null;
        $activeShiftPayments = $activeShift !== null ? $this->cashier->shiftPayments($activeShift) : collect();
        $recentShifts = CashierShift::query()
            ->with(['user', 'closedBy'])
            ->latest('opened_at')
            ->limit(6)
            ->get();
        $receiptSettings = $this->receipts->getSettings();

        return view('admin.cashier.index', [
            'orders' => $orders,
            'search' => $search,
            'filter' => $filter,
            'summary' => $summary,
            'activeShift' => $activeShift,
            'activeShiftTotals' => $activeShiftTotals,
            'activeShiftPayments' => $activeShiftPayments,
            'recentShifts' => $recentShifts,
            'receiptSettings' => $receiptSettings,
        ]);
    }

    public function openShift(StoreCashierShiftRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->cashier->openShift(
            actor: $request->user(),
            openingCash: (int) $validated['opening_cash'],
            notes: $validated['opening_notes'] ?? null,
        );

        return redirect()
            ->route('admin.cashier.index')
            ->with('success', 'Sesi kasir berhasil dibuka.');
    }

    public function closeShift(CloseCashierShiftRequest $request, CashierShift $cashierShift): RedirectResponse
    {
        $validated = $request->validated();

        $closed = $this->cashier->closeShift(
            shift: $cashierShift,
            actor: $request->user(),
            closingCash: (int) $validated['closing_cash'],
            notes: $validated['closing_notes'] ?? null,
        );

        $diff = (int) $closed->difference_amount;
        $diffText = $diff === 0
            ? 'Kas sesuai.'
            : ($diff > 0
                ? 'Selisih lebih: Rp'.number_format($diff, 0, ',', '.').'.'
                : 'Selisih kurang: Rp'.number_format(abs($diff), 0, ',', '.').'.');

        return redirect()
            ->route('admin.cashier.index')
            ->with('success', 'Sesi kasir berhasil ditutup. '.$diffText);
    }

    public function settings(): View
    {
        $settings = $this->receipts->getSettings();
        $sampleOrder = Order::query()->with(['items', 'payments.verifier', 'creator'])->latest()->first();

        return view('admin.cashier.settings', compact('settings', 'sampleOrder'));
    }

    public function updateSettings(UpdateReceiptSettingsRequest $request): RedirectResponse
    {
        $this->receipts->updateSettings($request->validated(), $request->user());

        return redirect()
            ->route('admin.cashier.settings')
            ->with('success', 'Pengaturan struk dan printer berhasil disimpan.');
    }

    public function receipt(Request $request, Order $order): View
    {
        Gate::authorize('view', $order);

        $requestedWidth = $request->integer('width');
        $width = in_array($requestedWidth, [58, 80], true) ? $requestedWidth : null;
        $payload = $this->receipts->buildPayload($order, $width);
        $escPosText = $this->receipts->buildEscPosText($order, $width);
        $autoPrint = $request->boolean('auto') || (bool) $payload['receipt']['auto_print'];

        return view('admin.cashier.receipt', [
            'order' => $order,
            'payload' => $payload,
            'escPosText' => $escPosText,
            'autoPrint' => $autoPrint,
        ]);
    }

    public function receiptText(Request $request, Order $order): Response
    {
        Gate::authorize('view', $order);

        $requestedWidth = $request->integer('width');
        $width = in_array($requestedWidth, [58, 80], true) ? $requestedWidth : null;
        $text = $this->receipts->buildEscPosText($order, $width);
        $filename = 'struk-'.$order->code.'.txt';

        $headers = [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ];

        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="'.$filename.'"';
        }

        return response($text, 200, $headers);
    }

    public function receiptPayload(Request $request, Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        $requestedWidth = $request->integer('width');
        $width = in_array($requestedWidth, [58, 80], true) ? $requestedWidth : null;

        return response()->json([
            ...$this->receipts->buildPayload($order, $width),
            'escpos_text' => $this->receipts->buildEscPosText($order, $width),
        ]);
    }

    public function markPrinted(Request $request, Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        $channel = $request->string('channel')->trim()->toString();
        $allowedChannels = ['browser', 'rawbt', 'web_serial', 'escpos_text', 'download_txt'];
        $safeChannel = in_array($channel, $allowedChannels, true) ? $channel : 'browser';
        $width = $request->integer('paper_width');

        $this->receipts->recordPrint(
            $order,
            $request->user(),
            $safeChannel,
            in_array($width, [58, 80], true) ? $width : null,
        );

        return response()->json([
            'ok' => true,
            'message' => 'Riwayat cetak struk tercatat.',
        ]);
    }
}
