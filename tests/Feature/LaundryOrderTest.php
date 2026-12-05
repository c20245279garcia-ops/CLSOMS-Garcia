<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\ServiceType;
use App\Models\LaundryOrder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaundryOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_order_form_loads_available_service_types(): void
    {
        ServiceType::create([
            'name' => 'Dry Clean',
            'price_per_kg' => 120,
        ]);

        $this->get('/create-order')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Create')
                ->has('serviceTypes', 1)
                ->where('serviceTypes.0.name', 'Dry Clean'));
    }

    public function test_order_can_be_viewed_and_edited(): void
    {
        $serviceType = ServiceType::create([
            'name' => 'Wash & Fold',
            'price_per_kg' => 50,
        ]);
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654321',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 150,
        ]);
        $order->orderDetails()->create([
            'service_type_id' => $serviceType->id,
            'weight' => 3,
            'subtotal' => 150,
        ]);
        Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(3)->toDateString(),
            'delivery_status' => 'unassigned',
        ]);

        $this->get("/orders/{$order->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Edit')
                ->where('order.customer.name', 'Test Customer'));

        $pickupDate = now()->addDays(5)->toDateString();
        $this->patch("/orders/{$order->id}", [
            'customer_name' => 'Updated Customer',
            'contact_number' => '09987654321',
            'pickup_date' => $pickupDate,
            'status' => 'processing',
            'payment_status' => 'Unpaid',
            'items' => [
                [
                    'service_type_id' => (string) $serviceType->id,
                    'weight_kg' => '4',
                ],
            ],
        ])->assertRedirect('/orders-list')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Updated Customer',
            'phone' => '9987654321',
        ]);
        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'pending',
            'pickup_date' => Carbon::parse($pickupDate)->startOfDay()->toDateTimeString(),
            'total_amount' => 200,
        ]);
        $this->assertDatabaseHas('order_details', [
            'laundry_order_id' => $order->id,
            'service_type_id' => $serviceType->id,
            'weight' => 4,
            'subtotal' => 200,
        ]);
        $this->assertDatabaseHas('deliveries', [
            'laundry_order_id' => $order->id,
            'delivery_date' => Carbon::parse($pickupDate)->startOfDay()->toDateTimeString(),
            'delivery_status' => 'unassigned',
        ]);
    }

    public function test_editing_a_delivered_order_keeps_it_paid_and_completed(): void
    {
        $serviceType = ServiceType::create([
            'name' => 'Wash & Fold',
            'price_per_kg' => 50,
        ]);
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654323',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'payment_status' => 'Unpaid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 100,
        ]);
        $order->orderDetails()->create([
            'service_type_id' => $serviceType->id,
            'weight' => 2,
            'subtotal' => 100,
        ]);
        Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(3)->toDateString(),
            'delivery_status' => 'delivered',
        ]);

        $this->patch("/orders/{$order->id}", [
            'customer_name' => 'Test Customer',
            'contact_number' => '9987654323',
            'pickup_date' => now()->addDay()->toDateString(),
            'status' => 'processing',
            'payment_status' => 'Unpaid',
            'items' => [
                [
                    'service_type_id' => (string) $serviceType->id,
                    'weight_kg' => '2',
                ],
            ],
        ])->assertRedirect('/orders-list');

        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'completed',
            'payment_status' => 'Paid',
        ]);
    }

    public function test_cancelling_an_order_cancels_its_delivery_and_refunds_payment(): void
    {
        $serviceType = ServiceType::create([
            'name' => 'Wash & Fold',
            'price_per_kg' => 50,
        ]);
        $customer = Customer::create([
            'name' => 'Cancel Customer',
            'phone' => '9987654326',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'payment_status' => 'Paid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 100,
        ]);
        $order->orderDetails()->create([
            'service_type_id' => $serviceType->id,
            'weight' => 2,
            'subtotal' => 100,
        ]);
        $delivery = Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'in_transit',
        ]);

        $this->patch("/orders/{$order->id}", [
            'customer_name' => 'Cancel Customer',
            'contact_number' => '9987654326',
            'pickup_date' => now()->addDay()->toDateString(),
            'status' => 'cancelled',
            'payment_status' => 'Paid',
            'items' => [
                [
                    'service_type_id' => (string) $serviceType->id,
                    'weight_kg' => '2',
                ],
            ],
        ])->assertRedirect('/orders-list');

        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'payment_status' => 'Refunded',
        ]);
        $this->assertDatabaseHas('deliveries', [
            'id' => $delivery->id,
            'delivery_status' => 'cancelled',
            'delivered_at' => null,
        ]);
    }

    public function test_order_can_be_archived_without_permanently_deleting_it(): void
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654322',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 300,
        ]);
        Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(3)->toDateString(),
            'delivery_status' => 'unassigned',
        ]);

        $this->delete("/orders/{$order->id}")
            ->assertRedirect('/orders-list')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('laundry_orders', ['id' => $order->id]);
        $this->get('/orders-list')
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Index')
                ->where('orders.total', 0));
        $this->get('/deliveries')
            ->assertInertia(fn ($page) => $page
                ->component('deliveries/Index')
                ->where('deliveries.total', 0));
    }

    public function test_order_submission_saves_customer_order_and_selected_service(): void
    {
        $service = ServiceType::create([
            'name' => '  Dry Clean  ',
            'price_per_kg' => 120,
        ]);

        $pickupDate = now()->addDay()->toDateString();

        $this->from('/create-order')->post('/orders', [
            'customer_name' => 'Test Customer',
            'contact_number' => '+63 (993) 606-3268',
            'pickup_date' => $pickupDate,
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '5',
                ],
            ],
        ])->assertRedirect('/create-order')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'name' => 'Test Customer',
            'phone' => '9936063268',
        ]);

        $this->assertDatabaseHas('service_types', [
            'id' => $service->id,
            'name' => 'Dry Clean',
        ]);

        $this->assertDatabaseHas('laundry_orders', [
            'status' => 'pending',
            'payment_status' => 'Unpaid',
            'pickup_date' => Carbon::parse($pickupDate)->startOfDay()->toDateTimeString(),
            'express_service' => false,
            'express_fee' => 0,
            'total_amount' => 600,
        ]);
        $this->assertSame('600.00', LaundryOrder::firstOrFail()->grand_total);

        $this->assertDatabaseHas('order_details', [
            'service_type_id' => $service->id,
            'weight' => 5,
            'subtotal' => 600,
        ]);

        $this->assertDatabaseHas('deliveries', [
            'delivery_date' => Carbon::parse($pickupDate)->startOfDay()->toDateTimeString(),
            'delivery_status' => 'unassigned',
        ]);
    }

    public function test_new_order_updates_the_name_shown_for_all_orders_with_the_same_phone(): void
    {
        $service = ServiceType::create([
            'name' => 'Wash & Fold',
            'price_per_kg' => 50,
        ]);
        $order = [
            'contact_number' => '09936063268',
            'pickup_date' => now()->addDay()->toDateString(),
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '2',
                ],
            ],
        ];

        $this->post('/orders', ['customer_name' => 'First Name'] + $order)->assertRedirect();
        $this->travel(1)->seconds();
        $this->post('/orders', ['customer_name' => '  uPDATEd   nAME  '] + $order)->assertRedirect();

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('customers', [
            'phone' => '9936063268',
            'name' => 'Updated Name',
        ]);

        $this->get('/orders-list')
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Index')
                ->has('orders.data', 2)
                ->where('orders.total', 2)
                ->where('orders.data.0.customer.name', 'Updated Name')
                ->where('orders.data.1.customer.name', 'Updated Name'));
    }

    public function test_order_amount_above_database_limit_is_rejected_with_a_validation_message(): void
    {
        $service = ServiceType::create([
            'name' => 'Dry Clean',
            'price_per_kg' => 120,
        ]);

        $this->from('/create-order')->post('/orders', [
            'customer_name' => 'Test Customer',
            'contact_number' => '09936063268',
            'pickup_date' => now()->addDay()->toDateString(),
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '900000',
                ],
            ],
        ])->assertRedirect('/create-order')
            ->assertSessionHasErrors([
                'items.0.weight_kg' => 'This order amount is too high to be valid. Please enter a realistic laundry weight.',
            ]);

        $this->assertDatabaseCount('laundry_orders', 0);
    }

    public function test_impossibly_large_weight_is_rejected_before_order_creation(): void
    {
        $service = ServiceType::create([
            'name' => 'Dry Clean',
            'price_per_kg' => 120,
        ]);

        $this->from('/create-order')->post('/orders', [
            'customer_name' => 'Test Customer',
            'contact_number' => '09936063268',
            'pickup_date' => now()->addDay()->toDateString(),
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '3.6e47',
                ],
            ],
        ])->assertRedirect('/create-order')
            ->assertSessionHasErrors([
                'items.0.weight_kg' => 'That weight is too large to be a valid laundry order.',
            ]);

        $this->assertDatabaseCount('laundry_orders', 0);
    }

    public function test_express_orders_add_the_fee_and_use_the_pickup_date_for_delivery(): void
    {
        $service = ServiceType::create([
            'name' => 'Wash & Fold',
            'price_per_kg' => 50,
        ]);
        $pickupDate = now()->addDay()->toDateString();

        $this->from('/create-order')->post('/orders', [
            'customer_name' => 'Express Customer',
            'contact_number' => '09936063268',
            'pickup_date' => $pickupDate,
            'express_service' => true,
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '2',
                ],
            ],
        ])->assertRedirect('/create-order')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laundry_orders', [
            'express_service' => true,
            'express_fee' => 150,
            'total_amount' => 250,
        ]);

        $this->assertDatabaseHas('deliveries', [
            'delivery_date' => Carbon::parse($pickupDate)->startOfDay()->toDateTimeString(),
        ]);
    }

    public function test_guests_can_open_login_and_registration_pages(): void
    {
        $this->post('/logout')->assertRedirect('/');

        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }
}
