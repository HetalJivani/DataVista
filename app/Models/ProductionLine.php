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
    
    public function jumboRollProductions()
    {
        return $this->hasMany(JumboRollProduction::class);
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
    
    // Jumbo Roll Production Analytics
    
    // Get daily jumbo roll production for date range
    public function getDailyJumboRollProduction($startDate, $endDate)
    {
        return $this->productionRecords()
            ->whereBetween('production_date', [$startDate, $endDate])
            ->selectRaw('production_date, 
                SUM(jumbo_rolls_produced) as total_rolls,
                SUM(total_weight_kg) as total_weight,
                AVG(average_roll_weight_kg) as avg_roll_weight,
                SUM(grade_a_rolls) as grade_a,
                SUM(grade_b_rolls) as grade_b,
                SUM(rejected_rolls) as rejected,
                AVG(efficiency_percentage) as avg_efficiency,
                SUM(raw_material_consumed_kg) as material_consumed,
                AVG(material_efficiency_percentage) as material_efficiency')
            ->groupBy('production_date')
            ->orderBy('production_date')
            ->get();
    }
    
    // Get current day jumbo roll statistics
    public function getTodayJumboRollStats()
    {
        $today = today();
        
        return $this->productionRecords()
            ->where('production_date', $today)
            ->selectRaw('SUM(jumbo_rolls_produced) as total_rolls,
                SUM(total_weight_kg) as total_weight,
                AVG(average_roll_weight_kg) as avg_roll_weight,
                SUM(grade_a_rolls) as grade_a,
                SUM(grade_b_rolls) as grade_b,
                SUM(rejected_rolls) as rejected,
                AVG(efficiency_percentage) as avg_efficiency,
                SUM(raw_material_consumed_kg) as material_consumed,
                AVG(material_efficiency_percentage) as material_efficiency')
            ->first();
    }
    
    // Get shift-wise performance for today
    public function getTodayShiftPerformance()
    {
        return $this->productionRecords()
            ->where('production_date', today())
            ->with('shift')
            ->get()
            ->groupBy('shift.shift_name')
            ->map(function ($records, $shiftName) {
                return [
                    'shift_name' => $shiftName,
                    'total_rolls' => $records->sum('jumbo_rolls_produced'),
                    'total_weight' => $records->sum('total_weight_kg'),
                    'grade_a' => $records->sum('grade_a_rolls'),
                    'grade_b' => $records->sum('grade_b_rolls'),
                    'rejected' => $records->sum('rejected_rolls'),
                    'efficiency' => $records->avg('efficiency_percentage'),
                    'material_consumed' => $records->sum('raw_material_consumed_kg'),
                    'downtime_minutes' => $records->sum('downtime_minutes')
                ];
            });
    }
    
    // Get quality metrics for date range
    public function getQualityMetrics($startDate, $endDate)
    {
        $stats = $this->productionRecords()
            ->whereBetween('production_date', [$startDate, $endDate])
            ->selectRaw('SUM(jumbo_rolls_produced) as total_rolls,
                SUM(grade_a_rolls) as grade_a,
                SUM(grade_b_rolls) as grade_b,
                SUM(rejected_rolls) as rejected')
            ->first();
            
        if (!$stats || $stats->total_rolls == 0) {
            return [
                'total_rolls' => 0,
                'grade_a_percentage' => 0,
                'grade_b_percentage' => 0,
                'rejected_percentage' => 0,
                'quality_percentage' => 0
            ];
        }
        
        return [
            'total_rolls' => $stats->total_rolls,
            'grade_a_percentage' => round(($stats->grade_a / $stats->total_rolls) * 100, 2),
            'grade_b_percentage' => round(($stats->grade_b / $stats->total_rolls) * 100, 2),
            'rejected_percentage' => round(($stats->rejected / $stats->total_rolls) * 100, 2),
            'quality_percentage' => round((($stats->grade_a + $stats->grade_b) / $stats->total_rolls) * 100, 2)
        ];
    }
    
    // Get material efficiency for date range
    public function getMaterialEfficiency($startDate, $endDate)
    {
        return $this->productionRecords()
            ->whereBetween('production_date', [$startDate, $endDate])
            ->selectRaw('SUM(total_weight_kg) as output_weight,
                SUM(raw_material_consumed_kg) as input_weight,
                AVG(material_efficiency_percentage) as avg_efficiency')
            ->first();
    }
    
    // Get hourly production rate
    public function getHourlyProductionRate($date = null)
    {
        $date = $date ?? today();
        
        $records = $this->productionRecords()
            ->where('production_date', $date)
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->get();
            
        if ($records->isEmpty()) {
            return 0;
        }
        
        $totalRolls = $records->sum('jumbo_rolls_produced');
        $totalHours = $records->sum(function($record) {
            return $record->getProductionTimeHours();
        });
        
        return $totalHours > 0 ? round($totalRolls / $totalHours, 2) : 0;
    }
}
