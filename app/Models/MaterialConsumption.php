<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaterialConsumption extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'production_record_id',
        'raw_material_id',
        'planned_quantity',
        'actual_quantity',
        'wastage_quantity',
        'cost_per_unit',
        'total_cost',
        'consumption_date',
        'notes'
    ];
    
    protected $casts = [
        'planned_quantity' => 'decimal:4',
        'actual_quantity' => 'decimal:4',
        'wastage_quantity' => 'decimal:4',
        'cost_per_unit' => 'decimal:4',
        'total_cost' => 'decimal:4',
        'consumption_date' => 'date'
    ];
    
    // Relationships
    public function productionRecord()
    {
        return $this->belongsTo(ProductionRecord::class);
    }
    
    public function rawMaterial()
    {
        return $this->belongsTo(RawMaterial::class);
    }
    
    // Calculate wastage percentage
    public function getWastagePercentage()
    {
        $totalUsed = $this->actual_quantity + $this->wastage_quantity;
        
        if ($totalUsed <= 0) {
            return 0;
        }
        
        return round(($this->wastage_quantity / $totalUsed) * 100, 2);
    }
    
    // Calculate variance from planned
    public function getVariancePercentage()
    {
        if ($this->planned_quantity <= 0) {
            return 0;
        }
        
        $variance = $this->actual_quantity - $this->planned_quantity;
        return round(($variance / $this->planned_quantity) * 100, 2);
    }
    
    // Check if consumption is over planned
    public function isOverConsumption()
    {
        return $this->actual_quantity > $this->planned_quantity;
    }
}
