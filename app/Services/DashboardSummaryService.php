<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\LaundryOrder;

class DashboardSummaryService
{
    public function get(): array
    {
        return [
            'totalActiveOrders' => LaundryOrder::query()
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->count(),
            'pendingOrders' => LaundryOrder::query()
                ->where('status', 'pending')
                ->count(),
            'revenueCollected' => (float) LaundryOrder::query()
                ->where('payment_status', 'Paid')
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount'),
            'inTransitDeliveries' => Delivery::query()
                ->where('delivery_status', 'in_transit')
                ->whereHas('order', fn ($query) => $query->where('status', '!=', 'cancelled'))
                ->count(),
        ];
    }
}
