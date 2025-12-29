<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Backfill orders table
        DB::table('orders')
            ->whereNull('currency')
            ->update(['currency' => 'MKD']);

        // Backfill commission_entries table
        DB::table('commission_entries')
            ->whereNull('currency')
            ->update(['currency' => 'MKD']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Set all MKD back to NULL
        DB::table('orders')
            ->where('currency', 'MKD')
            ->update(['currency' => null]);

        DB::table('commission_entries')
            ->where('currency', 'MKD')
            ->update(['currency' => null]);
    }
};
