<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'shift_name',
        'start_time',
        'end_time',
        'duration_hours',
        'is_active',
        'description'
    ];
    
    protected $casts = [
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'duration_hours' => 'decimal:2',
        'is_active' => 'boolean'
    ];
    
    // Relationships
    public function productionRecords()
    {
        return $this->hasMany(ProductionRecord::class);
    }
    
    // Get current shift based on time
    public static function getCurrentShift()
    {
        $currentTime = now()->format('H:i:s');
        
        return static::where('is_active', true)
            ->where('start_time', '<=', $currentTime)
            ->where('end_time', '>=', $currentTime)
            ->first();
    }
    
    // Get production for specific date
    public function getProductionForDate($date)
    {
        return $this->productionRecords()
            ->where('production_date', $date)
            ->get();
    }
    
    // Calculate shift efficiency for a date
    public function getShiftEfficiency($date)
    {
        $records = $this->getProductionForDate($date);
        
        if ($records->isEmpty()) {
            return 0;
        }
        
        $totalPlanned = $records->sum('planned_quantity');
        $totalActual = $records->sum('actual_quantity');
        
        return $totalPlanned > 0 ? round(($totalActual / $totalPlanned) * 100, 2) : 0;
    }
}
