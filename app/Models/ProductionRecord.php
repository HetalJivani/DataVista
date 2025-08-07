<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductionRecord extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'order_id',
        'production_line_id',
        'shift_id',
        'production_date',
        'planned_quantity',
        'actual_quantity',
        'rejected_quantity',
        'efficiency_percentage',
        'start_time',
        'end_time',
        'status',
        'quality_notes',
        'production_notes',
        'operator_name',
        // Jumbo roll tracking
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
    ];
    
    protected $casts = [
        'production_date' => 'date',
        'planned_quantity' => 'integer',
        'actual_quantity' => 'integer',
        'rejected_quantity' => 'integer',
        'efficiency_percentage' => 'decimal:2',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        // Jumbo roll tracking casts
        'jumbo_rolls_produced' => 'integer',
        'total_weight_kg' => 'decimal:2',
        'average_roll_weight_kg' => 'decimal:2',
        'grade_a_rolls' => 'integer',
        'grade_b_rolls' => 'integer',
        'rejected_rolls' => 'integer',
        'raw_material_consumed_kg' => 'decimal:2',
        'material_efficiency_percentage' => 'decimal:2',
        'downtime_minutes' => 'integer'
    ];
    
    // Relationships
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
    
    public function productionLine()
    {
        return $this->belongsTo(ProductionLine::class);
    }
    
    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }
    
    public function materialConsumptions()
    {
        return $this->hasMany(MaterialConsumption::class);
    }
    
    public function jumboRollProductions()
    {
        return $this->hasMany(JumboRollProduction::class);
    }
    
    // Calculate actual efficiency
    public function calculateEfficiency()
    {
        if ($this->planned_quantity <= 0) {
            return 0;
        }
        
        return round(($this->actual_quantity / $this->planned_quantity) * 100, 2);
    }
    
    // Get quality rate (good production vs total)
    public function getQualityRate()
    {
        $totalProduced = $this->actual_quantity + $this->rejected_quantity;
        
        if ($totalProduced <= 0) {
            return 0;
        }
        
        return round(($this->actual_quantity / $totalProduced) * 100, 2);
    }
    
    // Get total production time in hours
    public function getProductionTimeHours()
    {
        if (!$this->start_time || !$this->end_time) {
            return 0;
        }
        
        return $this->start_time->diffInHours($this->end_time);
    }
    
    // Jumbo Roll Production Methods
    
    // Calculate jumbo roll efficiency (rolls produced vs planned)
    public function getJumboRollEfficiency()
    {
        if ($this->actual_quantity <= 0) {
            return 0;
        }
        
        return round(($this->jumbo_rolls_produced / $this->actual_quantity) * 100, 2);
    }
    
    // Get quality roll percentage
    public function getQualityRollPercentage()
    {
        $totalRolls = $this->jumbo_rolls_produced;
        
        if ($totalRolls <= 0) {
            return 0;
        }
        
        $qualityRolls = $this->grade_a_rolls + $this->grade_b_rolls;
        return round(($qualityRolls / $totalRolls) * 100, 2);
    }
    
    // Calculate material efficiency
    public function calculateMaterialEfficiency()
    {
        if ($this->raw_material_consumed_kg <= 0) {
            return 0;
        }
        
        return round(($this->total_weight_kg / $this->raw_material_consumed_kg) * 100, 2);
    }
    
    // Get production rate (rolls per hour)
    public function getProductionRate()
    {
        $productionHours = $this->getProductionTimeHours();
        
        if ($productionHours <= 0) {
            return 0;
        }
        
        return round($this->jumbo_rolls_produced / $productionHours, 2);
    }
    
    // Get weight efficiency (kg per hour)
    public function getWeightProductionRate()
    {
        $productionHours = $this->getProductionTimeHours();
        
        if ($productionHours <= 0) {
            return 0;
        }
        
        return round($this->total_weight_kg / $productionHours, 2);
    }
    
    // Update calculated fields
    public function updateCalculatedFields()
    {
        $this->efficiency_percentage = $this->calculateEfficiency();
        $this->material_efficiency_percentage = $this->calculateMaterialEfficiency();
        
        if ($this->jumbo_rolls_produced > 0) {
            $this->average_roll_weight_kg = round($this->total_weight_kg / $this->jumbo_rolls_produced, 2);
        }
        
        $this->save();
    }
}
