<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\LaundryOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_delivery_status_can_be_updated(): void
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
                'delivery_status' => 'in_transit',
            ])
            ->assertRedirect('/deliveries')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('deliveries', [
            'id' => $delivery->id,
            'delivery_status' => 'in_transit',
        ]);
    }
}
