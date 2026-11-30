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
                ->where('delivery_status', 'unassigned')
                ->select('laundry_order_id'))
            ->update(['status' => 'pending']);
    }

    public function down(): void
    {
    }
};
