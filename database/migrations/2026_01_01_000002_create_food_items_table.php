<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_items', function (Blueprint $table) {
            $table->id();
            // A category can only be deleted once it has no active food items
            // (enforced in CategoryService). Soft-deleted items keep existing
            // with a NULL category so order history is never broken.
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name', 150)->index();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->string('image')->nullable();
            $table->boolean('availability')->default(true)->index();
            $table->timestamps();
            // Food items are soft deleted so historical orders keep their details.
            $table->softDeletes();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE food_items ADD CONSTRAINT chk_food_items_price CHECK (price >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('food_items');
    }
};
