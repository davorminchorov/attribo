<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Rename all *_denars columns to *_amount
            $table->renameColumn('subtotal_denars', 'subtotal_amount');
            $table->renameColumn('discount_denars', 'discount_amount');
            $table->renameColumn('tax_denars', 'tax_amount');
            $table->renameColumn('shipping_denars', 'shipping_amount');
            $table->renameColumn('total_denars', 'total_amount');

            // Make currency NOT NULL
            $table->string('currency', 3)->nullable(false)->change();
        });

        Schema::table('commission_entries', function (Blueprint $table) {
            $table->renameColumn('amount_denars', 'amount');
            $table->string('currency', 3)->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('subtotal_amount', 'subtotal_denars');
            $table->renameColumn('discount_amount', 'discount_denars');
            $table->renameColumn('tax_amount', 'tax_denars');
            $table->renameColumn('shipping_amount', 'shipping_denars');
            $table->renameColumn('total_amount', 'total_denars');
            $table->string('currency', 3)->nullable()->change();
        });

        Schema::table('commission_entries', function (Blueprint $table) {
            $table->renameColumn('amount', 'amount_denars');
            $table->string('currency', 3)->nullable()->change();
        });
    }
};
