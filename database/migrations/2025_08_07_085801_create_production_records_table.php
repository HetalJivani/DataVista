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
        Schema::create('production_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->foreignId('production_line_id')->constrained()->onDelete('cascade');
            $table->foreignId('shift_id')->constrained()->onDelete('cascade');
            $table->date('production_date');
            $table->integer('planned_quantity');
            $table->integer('actual_quantity')->default(0);
            $table->integer('rejected_quantity')->default(0);
            $table->decimal('efficiency_percentage', 5, 2)->default(0);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->enum('status', ['planned', 'in_progress', 'completed', 'paused', 'cancelled'])->default('planned');
            $table->text('quality_notes')->nullable();
            $table->text('production_notes')->nullable();
            $table->string('operator_name')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_records');
    }
};
