<?php

namespace Tests\Feature;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\ServiceUnit;
use App\Models\Address;
use App\Models\Customer;
use App\Models\LaundryService;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceRangeOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_range_service_estimates_with_minimum_price_and_snapshots_the_range(): void
    {
        [$customerUser, $customer, $address] = $this->makeCustomer();
        $service = LaundryService::factory()->create([
            'unit' => ServiceUnit::Kilogram,
            'price' => 10000,
            'price_max' => 20000,
        ]);

        $order = app(OrderService::class)->createOnline(
            customer: $customer,
            items: [['service_id' => $service->id, 'qty' => 2]],
            fulfillmentMethod: FulfillmentMethod::Pickup,
            addressId: $address->id,
            actor: $customerUser,
            idempotencyKey: 'price-range-estimate-1',
        );

        $item = $order->items->first();

        $this->assertSame(20000, $order->estimated_total);
        $this->assertSame(10000, $item->unit_price);
        $this->assertSame(10000, $item->unit_price_min);
        $this->assertSame(20000, $item->unit_price_max);
        $this->assertTrue($item->hasPriceRangeSnapshot());

        $this->actingAs($customerUser)
            ->get(route('customer.orders.create'))
            ->assertOk()
            ->assertSee('Rp10.000 - Rp20.000')
            ->assertSee('Harga final akan dikonfirmasi setelah penimbangan dan verifikasi.')
            ->assertDontSee('Estimasi memakai harga minimum.')
            ->assertDontSee('Estimasi (harga minimum)');

        $this->actingAs($customerUser)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('Harga final belum tersedia')
            ->assertSee('Menunggu verifikasi staff')
            ->assertDontSee('Rp');

        $this->actingAs($customerUser)
            ->get(route('customer.orders.index'))
            ->assertOk()
            ->assertSee('Harga belum final')
            ->assertDontSee('Rp20.000');

        $this->actingAs($customerUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Harga belum final')
            ->assertDontSee('Rp20.000');
    }

    public function test_staff_can_adjust_unit_price_within_range_during_final_recalculation(): void
    {
        [$customerUser, $customer, $address] = $this->makeCustomer();
        $staff = User::factory()->admin()->create();
        $service = LaundryService::factory()->create([
            'unit' => ServiceUnit::Kilogram,
            'price' => 10000,
            'price_max' => 20000,
        ]);

        $order = app(OrderService::class)->createOnline(
            customer: $customer,
            items: [['service_id' => $service->id, 'qty' => 2]],
            fulfillmentMethod: FulfillmentMethod::Pickup,
            addressId: $address->id,
            actor: $customerUser,
            idempotencyKey: 'price-range-adjust-1',
        );
        $item = $order->items->first();

        $this->actingAs($staff)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('name="items['.$item->id.'][unit_price]"', false)
            ->assertSee('Rentang Rp10.000 - Rp20.000');

        $this->actingAs($staff)
            ->post(route('admin.orders.recalculate', $order), [
                'items' => [
                    $item->id => [
                        'order_item_id' => $item->id,
                        'actual_qty' => 2,
                        'unit_price' => 15000,
                    ],
                ],
                'note' => 'Kondisi bahan menentukan harga.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $order->refresh();
        $item->refresh();

        $this->assertSame(30000, $order->final_subtotal);
        $this->assertSame(30000, $order->final_total);
        $this->assertSame(OrderStatus::AwaitingPriceApproval, $order->status);
        $this->assertSame(15000, $item->unit_price);
        $this->assertEquals(2, $item->actual_qty);
        $this->assertSame(30000, $item->final_subtotal);
        $this->assertSame(20000, $item->estimated_subtotal);

        $this->actingAs($customerUser)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('Persetujuan harga diperlukan')
            ->assertSee('Rp15.000')
            ->assertSee('Rp30.000')
            ->assertDontSee('Harga final belum tersedia');

        $order = app(OrderService::class)->approvePrice($order, $staff);

        $this->assertSame(OrderStatus::AwaitingPickup, $order->status);
        $this->assertNotNull($order->price_approved_at);
    }

    public function test_staff_cannot_set_unit_price_outside_the_service_range(): void
    {
        [$customerUser, $customer, $address] = $this->makeCustomer();
        $staff = User::factory()->admin()->create();
        $service = LaundryService::factory()->create([
            'unit' => ServiceUnit::Kilogram,
            'price' => 10000,
            'price_max' => 20000,
        ]);

        $order = app(OrderService::class)->createOnline(
            customer: $customer,
            items: [['service_id' => $service->id, 'qty' => 2]],
            fulfillmentMethod: FulfillmentMethod::Pickup,
            addressId: $address->id,
            actor: $customerUser,
            idempotencyKey: 'price-range-invalid-1',
        );
        $item = $order->items->first();

        foreach ([9000, 25000] as $invalidPrice) {
            $this->actingAs($staff)
                ->from(route('admin.orders.show', $order))
                ->post(route('admin.orders.recalculate', $order), [
                    'items' => [
                        $item->id => [
                            'order_item_id' => $item->id,
                            'actual_qty' => 2,
                            'unit_price' => $invalidPrice,
                        ],
                    ],
                ])
                ->assertRedirect(route('admin.orders.show', $order))
                ->assertSessionHasErrors("items.{$item->id}.unit_price");
        }

        $order = Order::query()->findOrFail($order->id);
        $item->refresh();

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->status);
        $this->assertSame(20000, $order->final_total);
        $this->assertSame(10000, $item->unit_price);
        $this->assertNull($item->actual_qty);
    }

    /**
     * @return array{0: User, 1: Customer, 2: Address}
     */
    private function makeCustomer(): array
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $address = Address::factory()->create(['customer_id' => $customer->id]);

        return [$user, $customer, $address];
    }
}
