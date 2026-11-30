<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('laundry_orders')
            ->whereNull('deleted_at')
            ->whereIn('id', DB::table('deliveries')
                ->where('delivery_status', 'delivered')
                ->select('laundry_order_id'))
            ->update([
                'status' => 'completed',
                'payment_status' => 'Paid',
            ]);
    }

    public function down(): void
    {
    }
};
