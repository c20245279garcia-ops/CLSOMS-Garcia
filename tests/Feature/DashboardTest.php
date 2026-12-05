<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\LaundryOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_guests_can_view_the_homepage_but_need_login_for_business_pages(): void
    {
        $this->get('/')->assertInertia(fn ($page) => $page->component('welcome'));
        $this->get('/orders-list')->assertRedirect('/login');
        $this->get('/create-order')->assertRedirect('/login');
        $this->get('/deliveries')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_view_the_homepage(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/')->assertInertia(fn ($page) => $page->component('welcome'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs($user = User::factory()->create());

        $this->get('/dashboard')->assertOk();
    }

    public function test_dashboard_displays_live_order_and_delivery_summary_counts(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::create([
            'name' => 'Dashboard Customer',
            'phone' => '9987654328',
            'address' => 'N/A',
        ]);
        $pendingOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'payment_status' => 'Unpaid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 120,
        ]);
        $inTransitOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'payment_status' => 'Unpaid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 80,
        ]);
        $completedOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'completed',
            'payment_status' => 'Paid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 300,
        ]);
        $cancelledOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'cancelled',
            'payment_status' => 'Refunded',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 500,
        ]);
        $archivedOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'payment_status' => 'Unpaid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 900,
        ]);
        $archivedOrder->delete();

        Delivery::create([
            'laundry_order_id' => $inTransitOrder->id,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_status' => 'in_transit',
        ]);
        Delivery::create([
            'laundry_order_id' => $completedOrder->id,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_status' => 'delivered',
        ]);
        Delivery::create([
            'laundry_order_id' => $cancelledOrder->id,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_status' => 'in_transit',
        ]);
        Delivery::create([
            'laundry_order_id' => $archivedOrder->id,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_status' => 'in_transit',
        ]);

        $this->get('/dashboard')
            ->assertInertia(fn ($page) => $page
                ->component('dashboard')
                ->where('summary.totalActiveOrders', 2)
                ->where('summary.pendingOrders', 1)
                ->where('summary.revenueCollected', 300)
                ->where('summary.inTransitDeliveries', 1));

        $this->get('/orders-list')
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Index')
                ->where('summary.totalActiveOrders', 2)
                ->where('summary.pendingOrders', 1)
                ->where('summary.revenueCollected', 300)
                ->where('summary.inTransitDeliveries', 1));
    }
}
