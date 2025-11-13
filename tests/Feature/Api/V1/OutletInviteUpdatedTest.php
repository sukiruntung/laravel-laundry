<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Models\Outlet;
use App\Models\UserOutlet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OutletInviteUpdatedTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Outlet $outlet;

    protected function setUp(): void
    {
        parent::setUp();

        // Create owner and outlet
        $this->owner = User::factory()->create();
        $this->outlet = Outlet::factory()->create();

        // Assign owner to outlet
        UserOutlet::create([
            'user_id' => $this->owner->id,
            'outlet_id' => $this->outlet->id,
            'role' => UserOutlet::ROLE_OWNER,
            'is_active' => true,
        ]);

        Sanctum::actingAs($this->owner);
    }

    public function test_invite_kasir_successfully(): void
    {
        $requestData = [
            'name' => 'Ahmad Kasir',
            'phone' => '081234567890',
            'email' => 'ahmad.kasir@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'kasir',
            'address' => 'Jl. Raya Jakarta No. 123, Jakarta Selatan',
            'permissions' => [
                'manage_orders' => true,
                'manage_customers' => true,
                'manage_payments' => true,
                'view_reports' => false,
            ],
        ];

        $response = $this->postJson("/api/v1/outlets/{$this->outlet->id}/invite", $requestData);

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user_outlet' => [
                        'id',
                        'user_id',
                        'outlet_id',
                        'role',
                        'is_active',
                    ],
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'phone',
                        'address',
                        'is_active',
                    ],
                ],
            ])
            ->assertJsonPath('data.user.name', 'Ahmad Kasir')
            ->assertJsonPath('data.user.email', 'ahmad.kasir@example.com')
            ->assertJsonPath('data.user.phone', '081234567890')
            ->assertJsonPath('data.user.address', 'Jl. Raya Jakarta No. 123, Jakarta Selatan')
            ->assertJsonPath('data.user_outlet.role', 'kasir');

        // Verify user was created in database
        $this->assertDatabaseHas('users', [
            'name' => 'Ahmad Kasir',
            'email' => 'ahmad.kasir@example.com',
            'phone' => '081234567890',
            'address' => 'Jl. Raya Jakarta No. 123, Jakarta Selatan',
            'is_active' => true,
        ]);

        // Verify user_outlet was created
        $this->assertDatabaseHas('user_outlets', [
            'outlet_id' => $this->outlet->id,
            'role' => 'kasir',
            'is_active' => true,
        ]);
    }

    public function test_invite_owner_successfully(): void
    {
        $requestData = [
            'name' => 'Budi Owner',
            'phone' => '081234567891',
            'email' => 'budi.owner@example.com',
            'password' => 'securepass123',
            'password_confirmation' => 'securepass123',
            'role' => 'owner',
            'address' => 'Jl. Thamrin No. 10, Jakarta Pusat',
        ];

        $response = $this->postJson("/api/v1/outlets/{$this->outlet->id}/invite", $requestData);

        $response->assertOk()
            ->assertJsonPath('data.user.name', 'Budi Owner')
            ->assertJsonPath('data.user_outlet.role', 'owner');
    }

    public function test_invite_requires_all_fields(): void
    {
        $response = $this->postJson("/api/v1/outlets/{$this->outlet->id}/invite", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'name',
                'phone',
                'email',
                'password',
                'password_confirmation',
                'role',
                'address',
            ]);
    }

    public function test_invite_validates_password_confirmation(): void
    {
        $requestData = [
            'name' => 'Test User',
            'phone' => '081234567890',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different',
            'role' => 'kasir',
            'address' => 'Test Address',
        ];

        $response = $this->postJson("/api/v1/outlets/{$this->outlet->id}/invite", $requestData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_invite_validates_role(): void
    {
        $requestData = [
            'name' => 'Test User',
            'phone' => '081234567890',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'invalid_role',
            'address' => 'Test Address',
        ];

        $response = $this->postJson("/api/v1/outlets/{$this->outlet->id}/invite", $requestData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    public function test_invite_validates_email_format(): void
    {
        $requestData = [
            'name' => 'Test User',
            'phone' => '081234567890',
            'email' => 'invalid-email',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'kasir',
            'address' => 'Test Address',
        ];

        $response = $this->postJson("/api/v1/outlets/{$this->outlet->id}/invite", $requestData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_invite_requires_authentication(): void
    {
        // Create unauthenticated request
        $response = $this->postJson("/api/v1/outlets/{$this->outlet->id}/invite", []);

        $response->assertUnauthorized();
    }

    public function test_invite_existing_user_by_email(): void
    {
        // Create existing user
        $existingUser = User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $requestData = [
            'name' => 'New Name',
            'phone' => '081234567890',
            'email' => 'existing@example.com', // Same email as existing user
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'kasir',
            'address' => 'New Address',
        ];

        $response = $this->postJson("/api/v1/outlets/{$this->outlet->id}/invite", $requestData);

        $response->assertOk()
            ->assertJsonPath('data.user.id', $existingUser->id)
            ->assertJsonPath('data.user.email', 'existing@example.com');

        // Verify user_outlet was created for existing user
        $this->assertDatabaseHas('user_outlets', [
            'user_id' => $existingUser->id,
            'outlet_id' => $this->outlet->id,
            'role' => 'kasir',
        ]);
    }
}
