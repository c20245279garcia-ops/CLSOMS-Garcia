<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('laundry_orders')
            ->whereNull('deleted_at')
            ->where('status', 'pending')
            ->whereIn('id', DB::table('deliveries')
                ->where('delivery_status', 'in_transit')
                ->select('laundry_order_id'))
            ->update(['status' => 'processing']);

        DB::table('laundry_orders')
            ->whereNull('deleted_at')
            ->where('status', 'pending')
            ->whereIn('id', DB::table('deliveries')
                ->where('delivery_status', 'delivered')
                ->select('laundry_order_id'))
            ->update([
                'status' => DB::raw("CASE WHEN payment_status = 'Paid' THEN 'completed' ELSE 'processing' END"),
            ]);
    }

    public function down(): void
    {
    }
};
