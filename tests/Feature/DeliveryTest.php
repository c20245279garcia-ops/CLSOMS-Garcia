<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\LaundryOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_deliveries_page_lists_order_deliveries(): void
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654321',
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
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'unassigned',
        ]);

        $this->get('/deliveries')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('deliveries/Index')
                ->has('deliveries.data', 1)
                ->where('deliveries.data.0.order.customer.name', 'Test Customer')
                ->where('deliveries.data.0.delivery_status', 'unassigned'));
    }

    public function test_deliveries_are_sorted_by_date_oldest_first(): void
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654327',
            'address' => 'N/A',
        ]);
        $olderOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 100,
        ]);
        $newerOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDays(3)->toDateString(),
            'total_amount' => 100,
        ]);

        Delivery::create([
            'laundry_order_id' => $olderOrder->id,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_status' => 'unassigned',
            'created_at' => now()->subDay(),
        ]);
        Delivery::create([
            'laundry_order_id' => $newerOrder->id,
            'delivery_date' => now()->addDays(3)->toDateString(),
            'delivery_status' => 'unassigned',
            'created_at' => now(),
        ]);

        $this->get('/deliveries')
            ->assertInertia(fn ($page) => $page
                ->where('deliveries.data.0.laundry_order_id', $olderOrder->id)
                ->where('deliveries.data.1.laundry_order_id', $newerOrder->id));
    }

    public function test_delivering_an_order_marks_it_paid_and_completed(): void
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

        $delivery = Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'unassigned',
        ]);

        $this->from('/deliveries')
            ->patch("/deliveries/{$delivery->id}", [
                'delivery_status' => 'rescheduled',
            ])
            ->assertRedirect('/deliveries');

        $this->assertDatabaseHas('deliveries', [
            'id' => $delivery->id,
            'delivery_status' => 'rescheduled',
        ]);
        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'processing',
        ]);

        $this->patch("/deliveries/{$delivery->id}", [
            'delivery_status' => 'unassigned',
        ])->assertRedirect('/deliveries');

        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'pending',
        ]);

        $this->from('/deliveries')
            ->patch("/deliveries/{$delivery->id}", [
                'delivery_status' => 'in_transit',
            ])
            ->assertRedirect('/deliveries')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('deliveries', [
            'id' => $delivery->id,
            'delivery_status' => 'in_transit',
        ]);
        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'processing',
            'payment_status' => 'Unpaid',
        ]);

        $this->patch("/deliveries/{$delivery->id}", [
            'delivery_status' => 'delivered',
        ])->assertRedirect('/deliveries')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'completed',
            'payment_status' => 'Paid',
        ]);
        $this->get('/orders-list')
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Index')
                ->where('orders.data.0.delivery.delivery_status', 'delivered')
                ->where('orders.data.0.payment_status', 'Paid')
                ->where('orders.data.0.status', 'completed'));
    }

    public function test_delivering_a_paid_order_marks_it_completed(): void
    {
        $customer = Customer::create([
            'name' => 'Paid Customer',
            'phone' => '9987654324',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'payment_status' => 'Paid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 300,
        ]);
        $delivery = Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'in_transit',
        ]);

        $this->from('/deliveries')->patch("/deliveries/{$delivery->id}", [
            'delivery_status' => 'delivered',
        ])->assertRedirect('/deliveries');

        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'completed',
            'payment_status' => 'Paid',
        ]);
    }

    public function test_cancelling_a_delivery_cancels_and_refunds_its_order(): void
    {
        $customer = Customer::create([
            'name' => 'Refund Customer',
            'phone' => '9987654325',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'payment_status' => 'Paid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 300,
        ]);
        $delivery = Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'in_transit',
        ]);

        $this->from('/deliveries')->patch("/deliveries/{$delivery->id}", [
            'delivery_status' => 'cancelled',
        ])->assertRedirect('/deliveries');

        $this->assertDatabaseHas('deliveries', [
            'id' => $delivery->id,
            'delivery_status' => 'cancelled',
            'delivered_at' => null,
        ]);
        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'payment_status' => 'Refunded',
        ]);
    }
}
