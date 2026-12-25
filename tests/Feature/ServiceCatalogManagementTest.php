<?php

namespace Tests\Feature;

use App\Models\LaundryService;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceCatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_store_a_service_with_duration_in_hours(): void
    {
        $admin = User::factory()->admin()->create();
        $category = ServiceCategory::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.catalog.services.store'), [
                'category_id' => $category->id,
                'name' => 'Cuci Setrika',
                'unit' => 'kg',
                'price' => 7000,
                'duration_value' => 6,
                'duration_unit' => 'hour',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $service = LaundryService::query()->where('name', 'Cuci Setrika')->firstOrFail();

        $this->assertSame(360, $service->duration_minutes);
        $this->assertSame('6 jam', $service->durationLabel());
        $this->assertSame(6, $service->durationInputValue());
        $this->assertSame('hour', $service->durationInputUnit());
    }

    public function test_admin_can_store_and_update_a_service_with_duration_in_days(): void
    {
        $admin = User::factory()->admin()->create();
        $category = ServiceCategory::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.catalog.services.store'), [
                'category_id' => $category->id,
                'name' => 'Cuci Bed Cover',
                'unit' => 'pcs',
                'price' => 35000,
                'duration_value' => 2,
                'duration_unit' => 'day',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $service = LaundryService::query()->where('name', 'Cuci Bed Cover')->firstOrFail();

        $this->assertSame(2880, $service->duration_minutes);
        $this->assertSame('2 hari', $service->durationLabel());
        $this->assertSame(2, $service->durationInputValue());
        $this->assertSame('day', $service->durationInputUnit());

        $this->actingAs($admin)
            ->put(route('admin.catalog.services.update', $service), [
                'category_id' => $category->id,
                'name' => 'Cuci Bed Cover',
                'unit' => 'pcs',
                'price' => 35000,
                'duration_value' => 12,
                'duration_unit' => 'hour',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $service->refresh();

        $this->assertSame(720, $service->duration_minutes);
        $this->assertSame('12 jam', $service->durationLabel());
        $this->assertSame(12, $service->durationInputValue());
        $this->assertSame('hour', $service->durationInputUnit());
    }

    public function test_admin_can_store_a_service_with_a_price_range(): void
    {
        $admin = User::factory()->admin()->create();
        $category = ServiceCategory::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.catalog.services.store'), [
                'category_id' => $category->id,
                'name' => 'Cuci Selimut',
                'unit' => 'kg',
                'price' => 10000,
                'price_max' => 20000,
                'duration_value' => 1,
                'duration_unit' => 'day',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $service = LaundryService::query()->where('name', 'Cuci Selimut')->firstOrFail();

        $this->assertSame(10000, $service->price);
        $this->assertSame(20000, $service->price_max);
        $this->assertTrue($service->hasPriceRange());
        $this->assertSame(20000, $service->maximumPrice());
        $this->assertSame('Rp10.000 - Rp20.000', $service->priceRangeLabel());

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Rp10.000 - Rp20.000');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Rp10.000 - Rp20.000');
    }

    public function test_price_max_must_be_at_least_price_and_null_keeps_fixed_price(): void
    {
        $admin = User::factory()->admin()->create();
        $category = ServiceCategory::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.catalog.services.store'), [
                'category_id' => $category->id,
                'name' => 'Layanan Tidak Valid',
                'unit' => 'kg',
                'price' => 20000,
                'price_max' => 10000,
                'duration_value' => 1,
                'duration_unit' => 'day',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('price_max');

        $this->assertDatabaseMissing('services', ['name' => 'Layanan Tidak Valid']);

        $this->actingAs($admin)
            ->post(route('admin.catalog.services.store'), [
                'category_id' => $category->id,
                'name' => 'Layanan Harga Tetap',
                'unit' => 'kg',
                'price' => 15000,
                'price_max' => '',
                'duration_value' => 1,
                'duration_unit' => 'day',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $service = LaundryService::query()->where('name', 'Layanan Harga Tetap')->firstOrFail();

        $this->assertNull($service->price_max);
        $this->assertFalse($service->hasPriceRange());
        $this->assertSame(15000, $service->maximumPrice());
        $this->assertSame('Rp15.000', $service->priceRangeLabel());
    }

    public function test_duration_unit_must_be_hour_or_day(): void
    {
        $admin = User::factory()->admin()->create();
        $category = ServiceCategory::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.catalog.services.store'), [
                'category_id' => $category->id,
                'name' => 'Cuci Express',
                'unit' => 'kg',
                'price' => 18000,
                'duration_value' => 6,
                'duration_unit' => 'minute',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('duration_unit');

        $this->assertDatabaseMissing('services', ['name' => 'Cuci Express']);
    }

    public function test_admin_service_form_uses_hour_and_day_duration_inputs(): void
    {
        $admin = User::factory()->admin()->create();
        $service = LaundryService::factory()->create(['duration_minutes' => 2880]);

        $this->actingAs($admin)
            ->get(route('admin.catalog.services'))
            ->assertOk()
            ->assertSee('name="duration_value"', false)
            ->assertSee('name="duration_unit"', false)
            ->assertSee('name="price_max"', false)
            ->assertSee('placeholder="Harga maks (opsional)"', false)
            ->assertSee('2 hari')
            ->assertSee('value="2"', false)
            ->assertSee('value="day" selected', false);
    }
}
