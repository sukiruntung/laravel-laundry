<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Models\Outlet;
use App\Models\UserOutlet;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderResponseModificationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Outlet $outlet;
    private Customer $customer;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->outlet = Outlet::factory()->create();
        $this->customer = Customer::factory()->create([
            'outlet_id' => $this->outlet->id,
            'name' => 'John Doe',
            'phone' => '081234567890',
            'email' => 'john.doe@example.com',
            'address' => 'Jl. Contoh No. 123, Jakarta',
        ]);

        // Assign user to outlet
        UserOutlet::create([
            'user_id' => $this->user->id,
            'outlet_id' => $this->outlet->id,
            'role' => UserOutlet::ROLE_OWNER,
            'is_active' => true,
        ]);

        $this->order = Order::factory()->create([
            'outlet_id' => $this->outlet->id,
            'customer_id' => $this->customer->id,
            'status' => Order::STATUS_PROSES,
        ]);

        Sanctum::actingAs($this->user);
    }

    public function test_order_response_includes_customer_info(): void
    {
        $response = $this->getJson("/api/v1/outlets/{$this->outlet->id}/orders/{$this->order->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'customer_id',
                    'customer' => [
                        'id',
                        'name',
                        'phone',
                        'email',
                        'address',
                    ],
                    'invoice_no',
                    'status',
                    'payment_status',
                    // ... other order fields
                ]
            ])
            ->assertJsonPath('data.customer.id', $this->customer->id)
            ->assertJsonPath('data.customer.name', 'John Doe')
            ->assertJsonPath('data.customer.phone', '081234567890')
            ->assertJsonPath('data.customer.email', 'john.doe@example.com')
            ->assertJsonPath('data.customer.address', 'Jl. Contoh No. 123, Jakarta');
    }

    public function test_order_list_includes_customer_info(): void
    {
        $response = $this->getJson("/api/v1/outlets/{$this->outlet->id}/orders");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'customer' => [
                                'id',
                                'name',
                                'phone',
                                'email',
                                'address',
                            ],
                        ]
                    ]
                ]
            ]);

        // Check first order has customer info
        $orders = $response->json('data.data');
        $this->assertNotEmpty($orders);

        $firstOrder = $orders[0];
        $this->assertArrayHasKey('customer', $firstOrder);
        $this->assertEquals('John Doe', $firstOrder['customer']['name']);
        $this->assertEquals('081234567890', $firstOrder['customer']['phone']);
    }

    public function test_order_status_history_includes_customer_info(): void
    {
        // Create status history
        OrderStatusHistory::create([
            'order_id' => $this->order->id,
            'from_status' => Order::STATUS_ANTRIAN,
            'to_status' => Order::STATUS_PROSES,
            'by_user_id' => $this->user->id,
            'notes' => 'Pesanan mulai diproses',
            'changed_at' => now(),
        ]);

        $response = $this->getJson("/api/v1/outlets/{$this->outlet->id}/orders/{$this->order->id}/history");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'order_id',
                        'from_status',
                        'to_status',
                        'by_user_id',
                        'notes',
                        'changed_at',
                        'order' => [
                            'id',
                            'invoice_no',
                            'status',
                            'payment_status',
                            'total',
                            'customer' => [
                                'id',
                                'name',
                                'phone',
                                'email',
                                'address',
                            ],
                        ],
                        'by_user' => [
                            'id',
                            'name',
                            'email',
                        ],
                    ]
                ]
            ]);

        // Check customer info is included
        $historyData = $response->json('data.0');
        $this->assertEquals($this->customer->id, $historyData['order']['customer']['id']);
        $this->assertEquals('John Doe', $historyData['order']['customer']['name']);
        $this->assertEquals('081234567890', $historyData['order']['customer']['phone']);
    }

    public function test_order_history_endpoint_requires_authentication(): void
    {
        // Test without authentication by creating new test case
        $this->refreshApplication();

        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->getJson("/api/v1/outlets/{$this->outlet->id}/orders/{$this->order->id}/history");

        $response->assertUnauthorized();
    }

    public function test_order_history_endpoint_requires_outlet_membership(): void
    {
        // Create user without outlet membership
        $unauthorizedUser = User::factory()->create();
        Sanctum::actingAs($unauthorizedUser);

        $response = $this->getJson("/api/v1/outlets/{$this->outlet->id}/orders/{$this->order->id}/history");

        $response->assertForbidden();
    }

    public function test_customer_phone_format_for_whatsapp(): void
    {
        $response = $this->getJson("/api/v1/outlets/{$this->outlet->id}/orders/{$this->order->id}");

        $response->assertOk();

        $customerPhone = $response->json('data.customer.phone');

        // Ensure phone number is present and suitable for WhatsApp
        $this->assertNotEmpty($customerPhone);
        $this->assertEquals('081234567890', $customerPhone);

        // Verify phone format can be used for WhatsApp (starts with 08 or +62)
        $this->assertTrue(
            str_starts_with($customerPhone, '08') || str_starts_with($customerPhone, '+62'),
            'Phone number should be in Indonesian format for WhatsApp'
        );
    }
}
