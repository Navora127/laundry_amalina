<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShiftStatus;
use App\Models\CashierShift;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\CashierService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_open_and_close_cashier_shift_with_sales_summary(): void
    {
        $cashier = User::factory()->cashier()->create();
        $order = Order::factory()->create(['final_total' => 50000]);

        $this->actingAs($cashier)
            ->post(route('admin.cashier.shifts.open'), [
                'opening_cash' => 100000,
                'opening_notes' => 'Shift pagi',
            ])
            ->assertRedirect(route('admin.cashier.index'));

        $shift = CashierShift::query()->firstOrFail();
        $this->assertSame(ShiftStatus::Open, $shift->status);
        $this->assertSame(100000, $shift->opening_cash);

        // Cannot open second shift while one is active
        $this->actingAs($cashier)
            ->post(route('admin.cashier.shifts.open'), [
                'opening_cash' => 50000,
            ])
            ->assertSessionHasErrors('opening_cash');

        // Record cash payment with change metadata
        $payment = app(PaymentService::class)->record(
            order: $order,
            method: PaymentMethod::Cash,
            amount: 50000,
            actor: $cashier,
            receivedAmount: 100000,
        );

        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame(100000, $payment->metadata['received_amount']);
        $this->assertSame(50000, $payment->metadata['change_amount']);

        // Close shift with 5000 less than expected (150000)
        $this->actingAs($cashier)
            ->post(route('admin.cashier.shifts.close', $shift), [
                'closing_cash' => 145000,
                'closing_notes' => 'Selisih receh',
            ])
            ->assertRedirect(route('admin.cashier.index'));

        $shift->refresh();
        $this->assertSame(ShiftStatus::Closed, $shift->status);
        $this->assertSame(50000, $shift->total_cash_sales);
        $this->assertSame(150000, $shift->expected_cash);
        $this->assertSame(145000, $shift->closing_cash);
        $this->assertSame(-5000, $shift->difference_amount);
        $this->assertSame(1, $shift->transaction_count);
    }

    public function test_active_cashier_shift_page_explains_calculation_and_lists_transactions(): void
    {
        $cashier = User::factory()->cashier()->create();
        $cashOrder = Order::factory()->create([
            'customer_name' => 'Rina Tunai',
            'final_total' => 50000,
            'final_subtotal' => 50000,
        ]);
        $qrisOrder = Order::factory()->create([
            'customer_name' => 'Budi QRIS',
            'final_total' => 30000,
            'final_subtotal' => 30000,
        ]);

        $this->actingAs($cashier)
            ->post(route('admin.cashier.shifts.open'), [
                'opening_cash' => 100000,
                'opening_notes' => 'Shift malam',
            ])
            ->assertRedirect(route('admin.cashier.index'));

        $shift = CashierShift::query()->firstOrFail();
        $payments = app(PaymentService::class);
        $payments->record($cashOrder, PaymentMethod::Cash, 50000, $cashier, receivedAmount: 100000);
        $qrisPayment = $payments->record($qrisOrder, PaymentMethod::Qris, 30000, $cashier, referenceNumber: 'QR-123');
        $payments->verify($qrisPayment, $cashier);

        $totals = app(CashierService::class)->calculateShiftTotals($shift);
        $this->assertSame(50000, $totals['cash_sales']);
        $this->assertSame(30000, $totals['non_cash_sales']);
        $this->assertSame(150000, $totals['expected_cash']);
        $this->assertSame(2, $totals['transaction_count']);
        $this->assertSame(1, $totals['cash_transaction_count']);
        $this->assertSame(1, $totals['non_cash_transaction_count']);

        $this->actingAs($cashier)
            ->get(route('admin.cashier.index'))
            ->assertOk()
            ->assertSee('Hanya uang tunai yang dihitung di laci.')
            ->assertSee('Rumus kas seharusnya:')
            ->assertSee('Total tunai sesi ini')
            ->assertSee('Total non-tunai sesi ini')
            ->assertSee('Total kas seharusnya')
            ->assertSee('Rp150.000')
            ->assertSee('Rp80.000')
            ->assertSee('Total seluruh pembayaran lunas sesi ini')
            ->assertSee('1 transaksi tunai masuk ke laci.')
            ->assertSee('1 transaksi transfer/QRIS, tidak masuk laci.')
            ->assertSee('Rincian transaksi sesi ini')
            ->assertSee('Shift malam')
            ->assertSee('Ya, masuk laci')
            ->assertSee('Tidak, non-tunai')
            ->assertSee($cashOrder->code)
            ->assertSee($qrisOrder->code)
            ->assertSee('Cara menutup sesi &amp; menghitung laci', false)
            ->assertSee('Total uang fisik di laci (Rp)')
            ->assertSee('Isi total uang fisik dulu')
            ->assertSee('Tombol aktif setelah total uang fisik diisi.');

        $this->actingAs($cashier)
            ->post(route('admin.cashier.shifts.close', $shift), [
                'closing_cash' => 150000,
            ])
            ->assertRedirect(route('admin.cashier.index'));

        $shift->refresh();
        $this->assertSame(2, $shift->transaction_count);
        $this->assertSame(150000, $shift->expected_cash);
        $this->assertSame(0, $shift->difference_amount);

        $this->actingAs($cashier)
            ->get(route('admin.cashier.index'))
            ->assertOk()
            ->assertSee('Riwayat Sesi Kasir')
            ->assertSee('Uang fisik:')
            ->assertSee('Selisih:')
            ->assertSee('Sesuai');
    }

    public function test_staff_can_view_cashier_page_and_print_receipt(): void
    {
        $cashier = User::factory()->cashier()->create();
        $order = Order::factory()->create([
            'customer_name' => 'Siti Aminah',
            'final_total' => 24000,
            'final_subtotal' => 24000,
            'delivery_fee' => 0,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'service_name' => 'Cuci Komplit',
            'estimated_qty' => 3,
            'unit_price' => 8000,
            'estimated_subtotal' => 24000,
            'final_subtotal' => 24000,
        ]);

        $this->actingAs($cashier)
            ->get(route('admin.cashier.index'))
            ->assertOk()
            ->assertSee('Manajemen Kasir')
            ->assertSee($order->code);

        $this->actingAs($cashier)
            ->get(route('admin.cashier.receipt', ['order' => $order, 'width' => 80]))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('Cuci Komplit')
            ->assertSee('80mm');

        $this->actingAs($cashier)
            ->get(route('admin.cashier.receipt.text', ['order' => $order, 'width' => 58]))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee($order->code);

        $this->actingAs($cashier)
            ->getJson(route('admin.cashier.receipt.payload', $order))
            ->assertOk()
            ->assertJsonPath('order.code', $order->code)
            ->assertJsonStructure(['store', 'receipt', 'order', 'escpos_text']);

        $this->actingAs($cashier)
            ->postJson(route('admin.cashier.receipt.printed', $order), [
                'channel' => 'browser',
                'paper_width' => 58,
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => Order::class,
            'subject_id' => $order->id,
            'action' => 'receipt.printed',
        ]);
    }

    public function test_only_admin_can_update_receipt_settings(): void
    {
        $cashier = User::factory()->cashier()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($cashier)
            ->get(route('admin.cashier.settings'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.cashier.settings'))
            ->assertOk()
            ->assertSee('Pengaturan Struk');

        $this->actingAs($admin)
            ->put(route('admin.cashier.settings.update'), [
                'store_name' => 'Laundry Amalina Cabang Utama',
                'store_phone' => '+628111222333',
                'store_address' => 'Jl. Merdeka No. 10',
                'paper_width' => 80,
                'header_note' => 'Cepat & Bersih',
                'footer_note' => 'Terima kasih sudah mencuci di sini.',
                'printer_name' => 'Epson TM-T82',
                'print_copies' => 2,
                'show_customer_phone' => '1',
                'show_cashier_name' => '1',
            ])
            ->assertRedirect(route('admin.cashier.settings'));

        $this->assertDatabaseHas('settings', [
            'key' => 'store.name',
            'value' => 'Laundry Amalina Cabang Utama',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'receipt.paper_width',
            'value' => '80',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'receipt.printer_name',
            'value' => 'Epson TM-T82',
        ]);
    }

    public function test_customer_cannot_access_cashier_routes(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->create();

        $this->actingAs($customer)->get(route('admin.cashier.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.cashier.receipt', $order))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.cashier.settings'))->assertForbidden();
    }

    public function test_paid_order_page_hides_payment_form_and_rejects_extra_payment(): void
    {
        $cashier = User::factory()->cashier()->create();
        $order = Order::factory()->create([
            'final_total' => 87000,
            'final_subtotal' => 87000,
        ]);

        app(PaymentService::class)->record(
            order: $order,
            method: PaymentMethod::Cash,
            amount: 87000,
            actor: $cashier,
        );

        $this->actingAs($cashier)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Pesanan sudah lunas.')
            ->assertSee('Rp87.000')
            ->assertDontSee('Catat pembayaran');

        $this->actingAs($cashier)
            ->post(route('admin.orders.payments.store', $order), [
                'method' => 'cash',
                'amount' => 1,
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame(1, $order->payments()->count());
        $this->assertSame(87000, (int) $order->payments()->sum('amount'));
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_cash_payment_rejects_received_amount_less_than_payment(): void
    {
        $cashier = User::factory()->cashier()->create();
        $order = Order::factory()->create(['final_total' => 50000]);

        $this->actingAs($cashier)
            ->post(route('admin.orders.payments.store', $order), [
                'method' => 'cash',
                'amount' => 50000,
                'received_amount' => 20000,
            ])
            ->assertSessionHasErrors('received_amount');
    }

    public function test_payment_with_open_receipt_redirects_to_receipt_view(): void
    {
        $cashier = User::factory()->cashier()->create();
        $order = Order::factory()->create(['final_total' => 30000]);

        $this->actingAs($cashier)
            ->post(route('admin.orders.payments.store', $order), [
                'method' => 'cash',
                'amount' => 30000,
                'received_amount' => 50000,
                'open_receipt' => '1',
            ])
            ->assertRedirect(route('admin.cashier.receipt', ['order' => $order, 'auto' => 1]));
    }
}
