<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('laundry_orders')
            ->whereNull('deleted_at')
            ->where(function ($query) {
                $query->where('status', 'cancelled')
                    ->orWhereIn('id', DB::table('deliveries')
                        ->where('delivery_status', 'cancelled')
                        ->select('laundry_order_id'));
            })
            ->update([
                'status' => 'cancelled',
                'payment_status' => 'Refunded',
            ]);

        DB::table('deliveries')
            ->whereIn('laundry_order_id', DB::table('laundry_orders')
                ->whereNull('deleted_at')
                ->where('status', 'cancelled')
                ->select('id'))
            ->update([
                'delivery_status' => 'cancelled',
                'delivered_at' => null,
            ]);
    }

    public function down(): void
    {
    }
};
