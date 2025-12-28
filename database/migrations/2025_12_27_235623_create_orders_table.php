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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('external_id');
            $table->string('status'); // paid|refunded|partially_refunded|cancelled
            $table->boolean('needs_review')->default(false);
            $table->string('promo_code_text')->nullable();
            $table->string('attribution_status')->default('unattributed'); // attributed|unattributed
            $table->integer('subtotal_denars');
            $table->integer('discount_denars');
            $table->integer('tax_denars');
            $table->integer('shipping_denars');
            $table->integer('total_denars');
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->unique(['workspace_id', 'external_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
