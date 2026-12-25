<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReceiptService
{
    /**
     * @var array<string, array{default: string, type: string}>
     */
    private const DEFINITIONS = [
        'store.name' => ['default' => 'Laundry Amalina', 'type' => 'string'],
        'store.phone_e164' => ['default' => '+6281234567890', 'type' => 'string'],
        'store.address' => ['default' => 'Alamat toko laundry', 'type' => 'string'],
        'receipt.paper_width' => ['default' => '58', 'type' => 'integer'],
        'receipt.header_note' => ['default' => 'Laundry Bersih, Rapi & Wangi', 'type' => 'string'],
        'receipt.footer_note' => ['default' => 'Terima kasih atas kepercayaan Anda. Barang tidak diambil lebih dari 30 hari di luar tanggung jawab toko.', 'type' => 'string'],
        'receipt.show_customer_phone' => ['default' => '1', 'type' => 'boolean'],
        'receipt.show_cashier_name' => ['default' => '1', 'type' => 'boolean'],
        'receipt.auto_print' => ['default' => '0', 'type' => 'boolean'],
        'receipt.printer_name' => ['default' => '', 'type' => 'string'],
        'receipt.print_copies' => ['default' => '1', 'type' => 'integer'],
    ];

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @return array{
     *     store_name: string,
     *     store_phone: string,
     *     store_address: string,
     *     paper_width: int,
     *     header_note: string,
     *     footer_note: string,
     *     show_customer_phone: bool,
     *     show_cashier_name: bool,
     *     auto_print: bool,
     *     printer_name: string,
     *     print_copies: int
     * }
     */
    public function getSettings(): array
    {
        $rows = Setting::query()
            ->whereIn('key', array_keys(self::DEFINITIONS))
            ->get()
            ->keyBy('key');

        $value = function (string $key) use ($rows): mixed {
            $definition = self::DEFINITIONS[$key];
            $setting = $rows->get($key);

            if ($setting === null) {
                return match ($definition['type']) {
                    'boolean' => filter_var($definition['default'], FILTER_VALIDATE_BOOL),
                    'integer' => (int) $definition['default'],
                    default => $definition['default'],
                };
            }

            return $setting->typed_value;
        };

        $paperWidth = (int) $value('receipt.paper_width');
        $copies = (int) $value('receipt.print_copies');

        return [
            'store_name' => (string) ($value('store.name') ?: 'Laundry Amalina'),
            'store_phone' => (string) ($value('store.phone_e164') ?: ''),
            'store_address' => (string) ($value('store.address') ?: ''),
            'paper_width' => in_array($paperWidth, [58, 80], true) ? $paperWidth : 58,
            'header_note' => (string) ($value('receipt.header_note') ?? ''),
            'footer_note' => (string) ($value('receipt.footer_note') ?? ''),
            'show_customer_phone' => (bool) $value('receipt.show_customer_phone'),
            'show_cashier_name' => (bool) $value('receipt.show_cashier_name'),
            'auto_print' => (bool) $value('receipt.auto_print'),
            'printer_name' => (string) ($value('receipt.printer_name') ?? ''),
            'print_copies' => max(1, min(3, $copies)),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(array $data, User $actor): void
    {
        $map = [
            'store.name' => (string) trim((string) $data['store_name']),
            'store.phone_e164' => (string) trim((string) ($data['store_phone'] ?? '')),
            'store.address' => (string) trim((string) ($data['store_address'] ?? '')),
            'receipt.paper_width' => (string) ((int) $data['paper_width']),
            'receipt.header_note' => (string) trim((string) ($data['header_note'] ?? '')),
            'receipt.footer_note' => (string) trim((string) ($data['footer_note'] ?? '')),
            'receipt.show_customer_phone' => ! empty($data['show_customer_phone']) ? '1' : '0',
            'receipt.show_cashier_name' => ! empty($data['show_cashier_name']) ? '1' : '0',
            'receipt.auto_print' => ! empty($data['auto_print']) ? '1' : '0',
            'receipt.printer_name' => (string) trim((string) ($data['printer_name'] ?? '')),
            'receipt.print_copies' => (string) max(1, min(3, (int) ($data['print_copies'] ?? 1))),
        ];

        $oldSettings = $this->getSettings();

        DB::transaction(function () use ($map, $actor, $oldSettings): void {
            $firstSetting = null;

            foreach ($map as $key => $value) {
                $setting = Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value, 'type' => self::DEFINITIONS[$key]['type']],
                );
                $firstSetting ??= $setting;
            }

            if ($firstSetting !== null) {
                $this->auditLogger->record($firstSetting, 'receipt.settings_updated', $actor, $oldSettings, $this->getSettings());
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPayload(Order $order, ?int $paperWidth = null): array
    {
        $order->loadMissing(['items', 'payments.verifier', 'creator']);
        $settings = $this->getSettings();
        $width = in_array($paperWidth, [58, 80], true) ? $paperWidth : $settings['paper_width'];

        $paidPayments = $order->payments
            ->filter(fn ($payment): bool => $payment->status === PaymentStatus::Paid)
            ->values();

        $paidAmount = (int) $paidPayments->sum('amount');
        $remainingAmount = max(0, (int) $order->final_total - $paidAmount);

        $latestPayment = $paidPayments->sortByDesc('paid_at')->first()
            ?? $order->payments->sortByDesc('created_at')->first();

        $cashReceived = 0;
        $cashChange = 0;
        foreach ($paidPayments as $payment) {
            if ($payment->method === PaymentMethod::Cash) {
                $meta = is_array($payment->metadata) ? $payment->metadata : [];
                $cashReceived += (int) ($meta['received_amount'] ?? $payment->amount);
                $cashChange += (int) ($meta['change_amount'] ?? 0);
            }
        }

        $printStats = ActivityLog::query()
            ->where('subject_type', Order::class)
            ->where('subject_id', $order->getKey())
            ->where('action', 'receipt.printed');

        $printCount = (clone $printStats)->count();
        $lastPrintedAt = (clone $printStats)->latest('created_at')->value('created_at');

        $items = $order->items->map(function ($item): array {
            $qty = (float) ($item->actual_qty ?? $item->estimated_qty);
            $subtotal = (int) ($item->actual_qty !== null ? $item->final_subtotal : $item->estimated_subtotal);

            return [
                'name' => $item->service_name,
                'qty' => $qty,
                'unit' => $item->service_unit->value,
                'unit_price' => (int) $item->unit_price,
                'subtotal' => $subtotal,
            ];
        })->all();

        $payments = $order->payments->map(function ($payment): array {
            $meta = is_array($payment->metadata) ? $payment->metadata : [];

            return [
                'id' => $payment->id,
                'method' => $payment->method->value,
                'method_label' => $payment->method->label(),
                'status' => $payment->status->value,
                'status_label' => $payment->status->label(),
                'amount' => (int) $payment->amount,
                'received_amount' => isset($meta['received_amount']) ? (int) $meta['received_amount'] : null,
                'change_amount' => isset($meta['change_amount']) ? (int) $meta['change_amount'] : null,
                'reference_number' => $payment->reference_number,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'verifier' => $payment->verifier?->name,
            ];
        })->all();

        $cashierName = $latestPayment?->verifier?->name ?? $order->creator?->name ?? 'Kasir';

        return [
            'store' => [
                'name' => $settings['store_name'],
                'phone' => $settings['store_phone'],
                'address' => $settings['store_address'],
            ],
            'receipt' => [
                'paper_width' => $width,
                'chars_per_line' => $width === 80 ? 48 : 32,
                'header_note' => $settings['header_note'],
                'footer_note' => $settings['footer_note'],
                'show_customer_phone' => $settings['show_customer_phone'],
                'show_cashier_name' => $settings['show_cashier_name'],
                'auto_print' => $settings['auto_print'],
                'printer_name' => $settings['printer_name'],
                'print_copies' => $settings['print_copies'],
                'print_count' => $printCount,
                'last_printed_at' => $lastPrintedAt,
                'is_reprint' => $printCount > 0,
            ],
            'order' => [
                'id' => $order->id,
                'code' => $order->code,
                'source' => $order->source->label(),
                'fulfillment_method' => $order->fulfillment_method->label(),
                'status' => $order->status->label(),
                'payment_status' => $order->payment_status->value,
                'payment_status_label' => $order->payment_status->label(),
                'created_at' => $order->created_at->format('d/m/Y H:i'),
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone_e164,
                'cashier_name' => $cashierName,
                'notes' => $order->notes,
                'items' => $items,
                'subtotal' => (int) $order->final_subtotal,
                'discount_amount' => (int) $order->discount_amount,
                'delivery_fee' => (int) $order->delivery_fee,
                'final_total' => (int) $order->final_total,
                'paid_amount' => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'cash_received' => $cashReceived,
                'cash_change' => $cashChange,
                'payments' => $payments,
            ],
        ];
    }

    public function buildEscPosText(Order $order, ?int $paperWidth = null): string
    {
        $payload = $this->buildPayload($order, $paperWidth);
        $width = (int) $payload['receipt']['chars_per_line'];
        $divider = str_repeat('-', $width);
        $doubleDivider = str_repeat('=', $width);

        $lines = [];
        $lines[] = $this->centerText($payload['store']['name'], $width);
        if ($payload['store']['address'] !== '') {
            foreach ($this->wrapText($payload['store']['address'], $width) as $line) {
                $lines[] = $this->centerText($line, $width);
            }
        }
        if ($payload['store']['phone'] !== '') {
            $lines[] = $this->centerText($payload['store']['phone'], $width);
        }
        if ($payload['receipt']['header_note'] !== '') {
            foreach ($this->wrapText($payload['receipt']['header_note'], $width) as $line) {
                $lines[] = $this->centerText($line, $width);
            }
        }

        $lines[] = $doubleDivider;
        $lines[] = $this->twoColumn('No. Order', $payload['order']['code'], $width);
        $lines[] = $this->twoColumn('Tanggal', $payload['order']['created_at'], $width);
        if ($payload['receipt']['show_cashier_name']) {
            $lines[] = $this->twoColumn('Kasir', $payload['order']['cashier_name'], $width);
        }
        $lines[] = $this->twoColumn('Pelanggan', $payload['order']['customer_name'], $width);
        if ($payload['receipt']['show_customer_phone']) {
            $lines[] = $this->twoColumn('Telp/WA', $payload['order']['customer_phone'], $width);
        }
        $lines[] = $this->twoColumn('Layanan', $payload['order']['fulfillment_method'], $width);
        if ($payload['receipt']['is_reprint']) {
            $lines[] = $this->centerText('*** SALINAN STRUK (CETAK ULANG) ***', $width);
        }

        $lines[] = $divider;

        foreach ($payload['order']['items'] as $item) {
            $lines[] = mb_substr($item['name'], 0, $width);
            $qtyFormatted = rtrim(rtrim(number_format((float) $item['qty'], 2, ',', '.'), '0'), ',');
            $left = $qtyFormatted.' '.$item['unit'].' x '.$this->rupiah($item['unit_price']);
            $right = $this->rupiah($item['subtotal']);
            $lines[] = $this->twoColumn($left, $right, $width);
        }

        $lines[] = $divider;
        $lines[] = $this->twoColumn('Subtotal', $this->rupiah($payload['order']['subtotal']), $width);
        if ($payload['order']['discount_amount'] > 0) {
            $lines[] = $this->twoColumn('Diskon', '-'.$this->rupiah($payload['order']['discount_amount']), $width);
        }
        if ($payload['order']['delivery_fee'] > 0) {
            $lines[] = $this->twoColumn('Biaya Antar', $this->rupiah($payload['order']['delivery_fee']), $width);
        }
        $lines[] = $doubleDivider;
        $lines[] = $this->twoColumn('TOTAL', $this->rupiah($payload['order']['final_total']), $width);
        $lines[] = $divider;

        $lines[] = $this->twoColumn('Dibayar', $this->rupiah($payload['order']['paid_amount']), $width);
        if ($payload['order']['cash_received'] > 0) {
            $lines[] = $this->twoColumn('Tunai Diterima', $this->rupiah($payload['order']['cash_received']), $width);
            $lines[] = $this->twoColumn('Kembalian', $this->rupiah($payload['order']['cash_change']), $width);
        }
        if ($payload['order']['remaining_amount'] > 0) {
            $lines[] = $this->twoColumn('Sisa Tagihan', $this->rupiah($payload['order']['remaining_amount']), $width);
        }
        $lines[] = $this->twoColumn('Status Bayar', strtoupper($payload['order']['payment_status_label']), $width);
        $lines[] = $this->twoColumn('Status Order', $payload['order']['status'], $width);

        if (! empty($payload['order']['notes'])) {
            $lines[] = $divider;
            $lines[] = 'Catatan:';
            foreach ($this->wrapText((string) $payload['order']['notes'], $width) as $line) {
                $lines[] = $line;
            }
        }

        $lines[] = $divider;
        if ($payload['receipt']['footer_note'] !== '') {
            foreach ($this->wrapText($payload['receipt']['footer_note'], $width) as $line) {
                $lines[] = $this->centerText($line, $width);
            }
        }

        $lines[] = '';
        $lines[] = $this->centerText('Dicetak: '.now()->format('d/m/Y H:i'), $width);
        $lines[] = '';
        $lines[] = '';

        return implode("\n", $lines);
    }

    public function recordPrint(Order $order, User $actor, string $channel = 'browser', ?int $paperWidth = null): void
    {
        $settings = $this->getSettings();
        $width = in_array($paperWidth, [58, 80], true) ? $paperWidth : $settings['paper_width'];

        $this->auditLogger->record($order, 'receipt.printed', $actor, [], [
            'channel' => $channel,
            'paper_width' => $width,
            'order_code' => $order->code,
        ]);
    }

    private function rupiah(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }

    private function centerText(string $text, int $width): string
    {
        $trimmed = trim($text);
        $length = mb_strlen($trimmed);

        if ($length >= $width) {
            return mb_substr($trimmed, 0, $width);
        }

        $leftPad = intdiv($width - $length, 2);

        return str_repeat(' ', $leftPad).$trimmed;
    }

    private function twoColumn(string $left, string $right, int $width): string
    {
        $leftLen = mb_strlen($left);
        $rightLen = mb_strlen($right);

        if ($leftLen + $rightLen + 1 > $width) {
            $maxLeft = max(1, $width - $rightLen - 1);
            $left = mb_substr($left, 0, $maxLeft);
            $leftLen = mb_strlen($left);
        }

        $spaces = max(1, $width - $leftLen - $rightLen);

        return $left.str_repeat(' ', $spaces).$right;
    }

    /**
     * @return list<string>
     */
    private function wrapText(string $text, int $width): array
    {
        $wrapped = wordwrap(trim($text), $width, "\n", true);

        return array_values(array_filter(explode("\n", $wrapped), fn (string $line): bool => $line !== ''));
    }
}
