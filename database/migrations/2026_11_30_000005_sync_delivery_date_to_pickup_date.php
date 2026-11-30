<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('deliveries')
            ->whereIn('laundry_order_id', DB::table('laundry_orders')
                ->whereNull('deleted_at')
                ->whereNotNull('pickup_date')
                ->select('id'))
            ->update([
                'delivery_date' => DB::raw('(SELECT pickup_date FROM laundry_orders WHERE laundry_orders.id = deliveries.laundry_order_id)'),
            ]);
    }

    public function down(): void
    {
    }
};
