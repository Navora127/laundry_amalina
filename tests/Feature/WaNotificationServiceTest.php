<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Models\WaTemplate;
use App\Services\WaNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaNotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_whatsapp_is_logged_as_prepared(): void
    {
        $order = Order::factory()->create(['customer_phone_e164' => '+6281234567890']);
        $staff = User::factory()->cashier()->create();
        WaTemplate::factory()->create([
            'status' => $order->status,
            'body' => 'Halo {nama}, pesanan {kode} berstatus {status}.',
        ]);

        $result = app(WaNotificationService::class)->prepare($order, $staff);

        $this->assertStringContainsString('wa.me/6281234567890', $result['url']);
        $this->assertDatabaseHas('wa_logs', [
            'order_id' => $order->id,
            'delivery_status' => 'prepared',
        ]);
    }

    public function test_ready_pickup_message_uses_pickup_method_and_total(): void
    {
        $order = Order::factory()->create([
            'customer_name' => 'Nisa',
            'customer_phone_e164' => '+6281234567890',
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'status' => OrderStatus::ReadyForPickup,
            'final_total' => 75000,
        ]);
        $staff = User::factory()->cashier()->create();

        $result = app(WaNotificationService::class)->prepare($order, $staff);

        $this->assertSame(
            'Hallo Nisa, laundry pesanan '.$order->code.' sudah siap diambil. Silakan beri tahu kapan Anda akan mengambilnya. Total: Rp75.000.',
            $result['log']->message,
        );
    }

    public function test_ready_delivery_message_asks_for_delivery_time(): void
    {
        $order = Order::factory()->create([
            'customer_name' => 'Nisa',
            'customer_phone_e164' => '+6281234567890',
            'fulfillment_method' => FulfillmentMethod::Delivery,
            'status' => OrderStatus::ReadyForPickup,
            'final_total' => 125000,
        ]);
        $staff = User::factory()->cashier()->create();

        $result = app(WaNotificationService::class)->prepare($order, $staff);

        $this->assertSame(
            'Hallo Nisa, laundry pesanan '.$order->code.' sudah siap diantar. Mau diantar jam berapa? Total: Rp125.000.',
            $result['log']->message,
        );
    }
}
