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
        'operator_name'
    ];
    
    protected $casts = [
        'production_date' => 'date',
        'planned_quantity' => 'integer',
        'actual_quantity' => 'integer',
        'rejected_quantity' => 'integer',
        'efficiency_percentage' => 'decimal:2',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i'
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
}
