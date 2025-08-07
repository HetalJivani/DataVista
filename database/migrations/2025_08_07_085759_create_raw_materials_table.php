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
        Schema::create('raw_materials', function (Blueprint $table) {
            $table->id();
            $table->string('material_code')->unique();
            $table->string('material_name');
            $table->string('supplier');
            $table->string('category');
            $table->string('unit_of_measure'); // kg, meters, pieces, etc
            $table->decimal('cost_per_unit', 10, 4);
            $table->decimal('current_stock', 12, 4)->default(0);
            $table->decimal('minimum_stock', 12, 4)->default(0);
            $table->decimal('maximum_stock', 12, 4)->nullable();
            $table->text('specifications')->nullable();
            $table->enum('status', ['active', 'inactive', 'discontinued'])->default('active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raw_materials');
    }
};
