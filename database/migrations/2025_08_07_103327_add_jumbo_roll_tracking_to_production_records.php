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
        Schema::table('production_records', function (Blueprint $table) {
            // Jumbo roll production tracking
            $table->integer('jumbo_rolls_produced')->default(0)->after('actual_quantity');
            $table->decimal('total_weight_kg', 10, 2)->default(0)->after('jumbo_rolls_produced');
            $table->decimal('average_roll_weight_kg', 8, 2)->default(0)->after('total_weight_kg');
            
            // Quality metrics
            $table->integer('grade_a_rolls')->default(0)->after('average_roll_weight_kg');
            $table->integer('grade_b_rolls')->default(0)->after('grade_a_rolls');
            $table->integer('rejected_rolls')->default(0)->after('grade_b_rolls');
            
            // Material consumption per production record
            $table->decimal('raw_material_consumed_kg', 10, 2)->default(0)->after('rejected_rolls');
            $table->decimal('material_efficiency_percentage', 5, 2)->default(0)->after('raw_material_consumed_kg');
            
            // Downtime tracking
            $table->integer('downtime_minutes')->default(0)->after('material_efficiency_percentage');
            $table->text('downtime_reasons')->nullable()->after('downtime_minutes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('production_records', function (Blueprint $table) {
            $table->dropColumn([
                'jumbo_rolls_produced',
                'total_weight_kg',
                'average_roll_weight_kg',
                'grade_a_rolls',
                'grade_b_rolls',
                'rejected_rolls',
                'raw_material_consumed_kg',
                'material_efficiency_percentage',
                'downtime_minutes',
                'downtime_reasons'
            ]);
        });
    }
};
