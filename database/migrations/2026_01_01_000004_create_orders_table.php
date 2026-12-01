<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 30)->unique();
            // Users with orders cannot be removed: order history is permanent.
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('total_amount', 12, 2);
            $table->string('delivery_address', 500);
            $table->string('contact_phone', 20);
            $table->string('payment_method', 50)->default('Cash on Delivery');
            $table->string('payment_status', 20)->default('Pending');
            $table->string('order_status', 20)->default('Pending')->index();
            $table->dateTime('order_date')->index();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            // Food items are only ever soft deleted, so this reference stays valid.
            $table->foreignId('food_item_id')->constrained('food_items')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            // Price at the time of purchase - never recalculated afterwards.
            $table->decimal('unit_price', 10, 2);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE orders ADD CONSTRAINT chk_orders_total CHECK (total_amount >= 0)');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_quantity CHECK (quantity > 0)');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_price CHECK (unit_price >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
