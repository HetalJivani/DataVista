<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductionLine extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'name',
        'code',
        'capacity_per_day',
        'description',
        'status',
        'efficiency_rate'
    ];
    
    protected $casts = [
        'efficiency_rate' => 'decimal:2',
        'capacity_per_day' => 'integer'
    ];
    
    // Relationships
    public function productionRecords()
    {
        return $this->hasMany(ProductionRecord::class);
    }
    
    // Get current efficiency based on recent production
    public function getCurrentEfficiency()
    {
        $recentRecords = $this->productionRecords()
            ->where('production_date', '>=', now()->subDays(7))
            ->get();
            
        if ($recentRecords->isEmpty()) {
            return $this->efficiency_rate;
        }
        
        $totalPlanned = $recentRecords->sum('planned_quantity');
        $totalActual = $recentRecords->sum('actual_quantity');
        
        return $totalPlanned > 0 ? round(($totalActual / $totalPlanned) * 100, 2) : 0;
    }
    
    // Get available capacity for a date
    public function getAvailableCapacity($date)
    {
        $plannedProduction = $this->productionRecords()
            ->where('production_date', $date)
            ->sum('planned_quantity');
            
        return max(0, $this->capacity_per_day - $plannedProduction);
    }
}
