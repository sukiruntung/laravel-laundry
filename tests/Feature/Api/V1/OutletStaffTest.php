<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Models\Outlet;
use App\Models\UserOutlet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OutletStaffTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_outlet_staff_success(): void
    {
        // Create outlet with owner and employee
        $owner = User::factory()->create(['name' => 'Owner User']);
        $employee = User::factory()->create(['name' => 'Employee User']);
        $outlet = Outlet::factory()->create(['name' => 'Test Outlet']);

        // Create owner relationship
        UserOutlet::create([
            'user_id' => $owner->id,
            'outlet_id' => $outlet->id,
            'role' => UserOutlet::ROLE_OWNER,
            'is_active' => true,
        ]);

        // Create employee relationship
        UserOutlet::create([
            'user_id' => $employee->id,
            'outlet_id' => $outlet->id,
            'role' => UserOutlet::ROLE_KARYAWAN,
            'is_active' => true,
        ]);

        Sanctum::actingAs($owner);

        $response = $this->getJson("/api/v1/outlets/{$outlet->id}/staff");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'outlet' => ['id', 'name'],
                    'staff' => [
                        '*' => [
                            'id',
                            'user_id',
                            'name',
                            'email',
                            'phone',
                            'role',
                            'permissions',
                            'is_active',
                            'joined_at',
                            'last_login',
                            'can_edit',
                        ]
                    ],
                    'grouped_staff' => [
                        'owners',
                        'employees',
                    ],
                    'total_count',
                    'owner_count',
                    'employee_count',
                ]
            ])
            ->assertJsonPath('data.total_count', 2)
            ->assertJsonPath('data.owner_count', 1)
            ->assertJsonPath('data.employee_count', 1)
            ->assertJsonPath('data.outlet.name', 'Test Outlet');
    }

    public function test_get_outlet_staff_grouped_correctly(): void
    {
        $owner = User::factory()->create();
        $employee = User::factory()->create();
        $outlet = Outlet::factory()->create();

        UserOutlet::create([
            'user_id' => $owner->id,
            'outlet_id' => $outlet->id,
            'role' => UserOutlet::ROLE_OWNER,
            'is_active' => true,
        ]);

        UserOutlet::create([
            'user_id' => $employee->id,
            'outlet_id' => $outlet->id,
            'role' => UserOutlet::ROLE_KARYAWAN,
            'is_active' => true,
        ]);

        Sanctum::actingAs($owner);

        $response = $this->getJson("/api/v1/outlets/{$outlet->id}/staff");

        $response->assertOk()
            ->assertJsonPath('data.grouped_staff.owners.0.role', 'owner')
            ->assertJsonPath('data.grouped_staff.employees.0.role', 'karyawan')
            ->assertJsonCount(1, 'data.grouped_staff.owners')
            ->assertJsonCount(1, 'data.grouped_staff.employees');
    }

    public function test_get_outlet_staff_only_active_members(): void
    {
        $owner = User::factory()->create();
        $activeEmployee = User::factory()->create();
        $inactiveEmployee = User::factory()->create();
        $outlet = Outlet::factory()->create();

        UserOutlet::create([
            'user_id' => $owner->id,
            'outlet_id' => $outlet->id,
            'role' => UserOutlet::ROLE_OWNER,
            'is_active' => true,
        ]);

        UserOutlet::create([
            'user_id' => $activeEmployee->id,
            'outlet_id' => $outlet->id,
            'role' => UserOutlet::ROLE_KARYAWAN,
            'is_active' => true,
        ]);

        UserOutlet::create([
            'user_id' => $inactiveEmployee->id,
            'outlet_id' => $outlet->id,
            'role' => UserOutlet::ROLE_KARYAWAN,
            'is_active' => false, // Inactive
        ]);

        Sanctum::actingAs($owner);

        $response = $this->getJson("/api/v1/outlets/{$outlet->id}/staff");

        $response->assertOk()
            ->assertJsonPath('data.total_count', 2) // Only active members
            ->assertJsonPath('data.employee_count', 1); // Only active employee
    }

    public function test_get_outlet_staff_can_edit_logic(): void
    {
        $owner1 = User::factory()->create();
        $owner2 = User::factory()->create();
        $employee = User::factory()->create();
        $outlet = Outlet::factory()->create();

        UserOutlet::create([
            'user_id' => $owner1->id,
            'outlet_id' => $outlet->id,
            'role' => UserOutlet::ROLE_OWNER,
            'is_active' => true,
        ]);

        UserOutlet::create([
            'user_id' => $owner2->id,
            'outlet_id' => $outlet->id,
            'role' => UserOutlet::ROLE_OWNER,
            'is_active' => true,
        ]);

        UserOutlet::create([
            'user_id' => $employee->id,
            'outlet_id' => $outlet->id,
            'role' => UserOutlet::ROLE_KARYAWAN,
            'is_active' => true,
        ]);

        Sanctum::actingAs($owner1);

        $response = $this->getJson("/api/v1/outlets/{$outlet->id}/staff");

        $response->assertOk();

        $staffData = $response->json('data.staff');

        // Find each staff member and check can_edit
        $owner1Staff = collect($staffData)->firstWhere('user_id', $owner1->id);
        $owner2Staff = collect($staffData)->firstWhere('user_id', $owner2->id);
        $employeeStaff = collect($staffData)->firstWhere('user_id', $employee->id);

        // Owner1 cannot edit themselves
        $this->assertFalse($owner1Staff['can_edit']);

        // Owner1 can edit owner2 (different person, both owners)
        $this->assertTrue($owner2Staff['can_edit']);

        // Owner1 can edit employee
        $this->assertTrue($employeeStaff['can_edit']);
    }

    public function test_get_outlet_staff_requires_outlet_access(): void
    {
        $user = User::factory()->create();
        $outlet = Outlet::factory()->create();

        // User is not a member of this outlet

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/v1/outlets/{$outlet->id}/staff");

        $response->assertForbidden();
    }

    public function test_get_outlet_staff_requires_authentication(): void
    {
        $outlet = Outlet::factory()->create();

        $response = $this->getJson("/api/v1/outlets/{$outlet->id}/staff");

        $response->assertUnauthorized();
    }

    public function test_get_outlet_staff_nonexistent_outlet(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson("/api/v1/outlets/999/staff");

        $response->assertNotFound();
    }
}
