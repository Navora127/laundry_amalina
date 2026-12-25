<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_with_phone_number_only(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'phone' => '0812 3456 7890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticated();

        $user = User::query()->whereNull('email')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('customers', [
            'user_id' => $user->id,
            'phone_e164' => '+6281234567890',
        ]);

        $this->get('/dashboard')->assertOk();
    }

    public function test_customer_can_login_with_phone_number(): void
    {
        $user = User::factory()->create([
            'email' => null,
            'password' => 'Password123!',
        ]);
        $user->customer()->create(['phone_e164' => '+6281234567890']);

        $this->post('/login', [
            'email' => '0812 3456 7890',
            'password' => 'Password123!',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_staff_can_login_with_email(): void
    {
        $user = User::factory()->admin()->create([
            'password' => 'Password123!',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'inactive@example.com',
            'password' => 'Password123!',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_validation_messages_use_indonesian(): void
    {
        $this->from('/register')->post('/register', [
            'name' => '',
            'phone' => '',
            'password' => 'pendek',
            'password_confirmation' => 'berbeda',
        ])->assertRedirect('/register')->assertSessionHasErrors([
            'name' => 'Kolom nama wajib diisi.',
            'phone' => 'Kolom nomor WhatsApp wajib diisi.',
            'password' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $this->assertGuest();
    }

    public function test_registration_rejects_invalid_phone_with_indonesian_message(): void
    {
        $this->post('/register', [
            'name' => 'Budi Santoso',
            'phone' => 'bukan-nomor',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors([
            'phone' => 'Nomor telepon tidak valid.',
        ]);

        $this->assertGuest();
    }

    public function test_registration_duplicate_phone_message_uses_indonesian(): void
    {
        $existing = User::factory()->create();
        $existing->customer()->create(['phone_e164' => '+6281234567890']);

        $this->post('/register', [
            'name' => 'Budi Santoso',
            'phone' => '0812 3456 7890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors([
            'phone' => 'Nomor telepon sudah digunakan.',
        ]);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_customer_profile_can_be_updated_without_email(): void
    {
        $user = User::factory()->create([
            'email' => null,
            'name' => 'Nama Lama',
        ]);
        $user->customer()->create(['phone_e164' => '+6281234567890']);
        $user->refresh();

        $this->actingAs($user)
            ->get('/settings')
            ->assertOk()
            ->assertSee('+6281234567890')
            ->assertSee('info.amalina@gmail.com')
            ->assertDontSee('name="email"', false);

        $this->actingAs($user)
            ->put(route('user-profile-information.update'), [
                'name' => 'Nama Baru',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $user->fresh()->name);
    }

    public function test_staff_account_validation_messages_use_indonesian(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.staff.index'))
            ->post(route('admin.staff.store'), [
                'name' => '',
                'email' => 'bukan-email',
                'role' => 'customer',
                'password' => 'pendek',
                'password_confirmation' => 'berbeda',
            ])
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHasErrors([
                'name' => 'Kolom nama wajib diisi.',
                'email' => 'Kolom email harus berupa alamat email yang valid.',
                'role' => 'Pilihan peran tidak valid.',
                'password' => 'Kolom kata sandi minimal 12 karakter.',
            ]);
    }
}
