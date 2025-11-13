<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Models\Outlet;
use App\Models\UserOutlet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OutletFlutterTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_outlets_for_flutter_with_outlets(): void
    {
        // Create user and outlets
        $user = User::factory()->create();
        $outlet1 = Outlet::factory()->create();
        $outlet2 = Outlet::factory()->create();

        // Assign user to outlets with different roles
        UserOutlet::create([
            'user_id' => $user->id,
            'outlet_id' => $outlet1->id,
            'role' => UserOutlet::ROLE_OWNER,
            'is_active' => true,
        ]);

        UserOutlet::create([
            'user_id' => $user->id,
            'outlet_id' => $outlet2->id,
            'role' => UserOutlet::ROLE_KARYAWAN,
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/outlets/flutter');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'outlets' => [
                        '*' => [
                            'id',
                            'name',
                            'address',
                            'phone',
                            'is_active',
                            'user_role',
                            'can_manage',
                            'joined_at',
                        ]
                    ],
                    'total_count',
                    'has_outlets',
                    'show_manage_button',
                ]
            ])
            ->assertJsonPath('data.total_count', 2)
            ->assertJsonPath('data.has_outlets', true)
            ->assertJsonPath('data.show_manage_button', false)
            ->assertJsonPath('data.outlets.0.can_manage', true) // Owner
            ->assertJsonPath('data.outlets.1.can_manage', false); // Karyawan
    }

    public function test_get_outlets_for_flutter_without_outlets(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/outlets/flutter');

        $response->assertOk()
            ->assertJsonPath('data.outlets', [])
            ->assertJsonPath('data.total_count', 0)
            ->assertJsonPath('data.has_outlets', false)
            ->assertJsonPath('data.show_manage_button', true);
    }

    public function test_get_outlets_for_flutter_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/outlets/flutter');

        $response->assertUnauthorized();
    }

    public function test_get_outlets_for_flutter_only_active_outlets(): void
    {
        $user = User::factory()->create();
        $outlet = Outlet::factory()->create();

        // Create inactive user-outlet relationship
        UserOutlet::create([
            'user_id' => $user->id,
            'outlet_id' => $outlet->id,
            'role' => UserOutlet::ROLE_OWNER,
            'is_active' => false, // Inactive
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/outlets/flutter');

        $response->assertOk()
            ->assertJsonPath('data.total_count', 0)
            ->assertJsonPath('data.has_outlets', false)
            ->assertJsonPath('data.show_manage_button', true);
    }
}
