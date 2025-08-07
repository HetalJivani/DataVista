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
        Schema::create('jumbo_roll_productions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_record_id')->constrained()->onDelete('cascade');
            $table->foreignId('production_line_id')->constrained()->onDelete('cascade');
            $table->string('roll_number')->unique();
            $table->decimal('weight_kg', 8, 2);
            $table->decimal('width_cm', 6, 2);
            $table->decimal('thickness_mm', 5, 2);
            $table->decimal('length_meters', 8, 2)->nullable();
            $table->enum('grade', ['A', 'B', 'C', 'Rejected'])->default('A');
            $table->enum('status', ['in_production', 'completed', 'quality_check', 'shipped'])->default('in_production');
            $table->timestamp('production_start')->nullable();
            $table->timestamp('production_end')->nullable();
            $table->string('operator_name')->nullable();
            $table->text('quality_notes')->nullable();
            $table->timestamps();
            
            $table->index(['production_line_id', 'created_at']);
            $table->index(['grade', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jumbo_roll_productions');
    }
};
