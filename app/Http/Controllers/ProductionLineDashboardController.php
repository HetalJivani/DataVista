<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProductionLine;
use App\Models\ProductionRecord;
use App\Models\JumboRollProduction;
use App\Models\Order;
use App\Models\RawMaterial;
use App\Models\MaterialConsumption;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ProductionLineDashboardController extends Controller
{
    /**
     * Display individual production line dashboard
     */
    public function show(Request $request, ProductionLine $productionLine)
    {
        $dateRange = $request->get('date_range', 7);
        $startDate = Carbon::now()->subDays($dateRange);
        $endDate = Carbon::now();
        
        // Today's production statistics
        $todayStats = $productionLine->getTodayJumboRollStats();
        
        // Shift-wise performance for today
        $shiftPerformance = $productionLine->getTodayShiftPerformance();
        
        // Daily production data for the selected date range
        $dailyProduction = $productionLine->getDailyJumboRollProduction($startDate, $endDate);
        
        // Quality metrics for the date range
        $qualityMetrics = $productionLine->getQualityMetrics($startDate, $endDate);
        
        // Material efficiency for the date range
        $materialEfficiency = $productionLine->getMaterialEfficiency($startDate, $endDate);
        
        // Hourly production rate
        $hourlyRate = $productionLine->getHourlyProductionRate();
        
        // Recent production records with details
        $recentRecords = $productionLine->productionRecords()
            ->with(['shift', 'order'])
            ->where('production_date', '>=', $startDate)
            ->orderBy('production_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
            
        // Current orders in production
        $currentOrders = Order::where('status', 'in_production')
            ->whereHas('productionRecords', function($query) use ($productionLine) {
                $query->where('production_line_id', $productionLine->id);
            })
            ->with('productionRecords')
            ->get();
            
        // Material consumption by material type for this line
        $materialConsumption = MaterialConsumption::join('production_records', 'material_consumptions.production_record_id', '=', 'production_records.id')
            ->join('raw_materials', 'material_consumptions.raw_material_id', '=', 'raw_materials.id')
            ->where('production_records.production_line_id', $productionLine->id)
            ->where('production_records.production_date', '>=', $startDate)
            ->groupBy('raw_materials.id', 'raw_materials.material_name', 'raw_materials.unit_of_measure')
            ->selectRaw('raw_materials.id, raw_materials.material_name, raw_materials.unit_of_measure,
                SUM(material_consumptions.quantity_used) as total_consumed,
                AVG(material_consumptions.cost_per_unit) as avg_cost_per_unit,
                SUM(material_consumptions.quantity_used * material_consumptions.cost_per_unit) as total_cost')
            ->get();
            
        // Recent alerts for this line
        $alerts = $this->getLineAlerts($productionLine, $startDate, $endDate);
        
        // Weekly efficiency trend
        $weeklyEfficiency = $this->getWeeklyEfficiencyTrend($productionLine);
        
        // Key Performance Indicators
        $kpis = [
            'today_rolls' => $todayStats->total_rolls ?? 0,
            'today_weight' => $todayStats->total_weight ?? 0,
            'today_efficiency' => $todayStats->avg_efficiency ?? 0,
            'quality_percentage' => $qualityMetrics['quality_percentage'],
            'material_efficiency' => $materialEfficiency->avg_efficiency ?? 0,
            'hourly_rate' => $hourlyRate,
            'capacity_utilization' => $this->getCapacityUtilization($productionLine, today()),
            'downtime_today' => $this->getTodayDowntime($productionLine)
        ];
        
        return view('production-lines.dashboard', compact(
            'productionLine',
            'todayStats',
            'shiftPerformance',
            'dailyProduction',
            'qualityMetrics',
            'materialEfficiency',
            'recentRecords',
            'currentOrders',
            'materialConsumption',
            'alerts',
            'weeklyEfficiency',
            'kpis',
            'dateRange'
        ));
    }
    
    /**
     * Get API data for jumbo roll production chart
     */
    public function getJumboRollChart(Request $request, ProductionLine $productionLine)
    {
        $days = $request->get('days', 7);
        $startDate = Carbon::now()->subDays($days);
        
        $data = $productionLine->getDailyJumboRollProduction($startDate, Carbon::now());
        
        return response()->json([
            'labels' => $data->pluck('production_date')->map(function($date) {
                return Carbon::parse($date)->format('M d');
            }),
            'datasets' => [
                [
                    'label' => 'Jumbo Rolls Produced',
                    'data' => $data->pluck('total_rolls'),
                    'backgroundColor' => 'rgba(54, 162, 235, 0.2)',
                    'borderColor' => 'rgba(54, 162, 235, 1)',
                    'borderWidth' => 2,
                    'fill' => true
                ],
                [
                    'label' => 'Grade A Rolls',
                    'data' => $data->pluck('grade_a'),
                    'backgroundColor' => 'rgba(75, 192, 192, 0.2)',
                    'borderColor' => 'rgba(75, 192, 192, 1)',
                    'borderWidth' => 2,
                    'fill' => true
                ],
                [
                    'label' => 'Rejected Rolls',
                    'data' => $data->pluck('rejected'),
                    'backgroundColor' => 'rgba(255, 99, 132, 0.2)',
                    'borderColor' => 'rgba(255, 99, 132, 1)',
                    'borderWidth' => 2,
                    'fill' => true
                ]
            ]
        ]);
    }
    
    /**
     * Get weight production chart data
     */
    public function getWeightChart(Request $request, ProductionLine $productionLine)
    {
        $days = $request->get('days', 7);
        $startDate = Carbon::now()->subDays($days);
        
        $data = $productionLine->getDailyJumboRollProduction($startDate, Carbon::now());
        
        return response()->json([
            'labels' => $data->pluck('production_date')->map(function($date) {
                return Carbon::parse($date)->format('M d');
            }),
            'datasets' => [
                [
                    'label' => 'Total Weight (kg)',
                    'data' => $data->pluck('total_weight'),
                    'backgroundColor' => 'rgba(153, 102, 255, 0.2)',
                    'borderColor' => 'rgba(153, 102, 255, 1)',
                    'borderWidth' => 2,
                    'yAxisID' => 'y'
                ],
                [
                    'label' => 'Average Roll Weight (kg)',
                    'data' => $data->pluck('avg_roll_weight'),
                    'backgroundColor' => 'rgba(255, 159, 64, 0.2)',
                    'borderColor' => 'rgba(255, 159, 64, 1)',
                    'borderWidth' => 2,
                    'yAxisID' => 'y1'
                ]
            ]
        ]);
    }
    
    /**
     * Get efficiency and material consumption chart
     */
    public function getEfficiencyChart(Request $request, ProductionLine $productionLine)
    {
        $days = $request->get('days', 7);
        $startDate = Carbon::now()->subDays($days);
        
        $data = $productionLine->getDailyJumboRollProduction($startDate, Carbon::now());
        
        return response()->json([
            'labels' => $data->pluck('production_date')->map(function($date) {
                return Carbon::parse($date)->format('M d');
            }),
            'datasets' => [
                [
                    'label' => 'Production Efficiency (%)',
                    'data' => $data->pluck('avg_efficiency'),
                    'backgroundColor' => 'rgba(75, 192, 192, 0.2)',
                    'borderColor' => 'rgba(75, 192, 192, 1)',
                    'borderWidth' => 2,
                    'yAxisID' => 'y'
                ],
                [
                    'label' => 'Material Efficiency (%)',
                    'data' => $data->pluck('material_efficiency'),
                    'backgroundColor' => 'rgba(54, 162, 235, 0.2)',
                    'borderColor' => 'rgba(54, 162, 235, 1)',
                    'borderWidth' => 2,
                    'yAxisID' => 'y'
                ],
                [
                    'label' => 'Material Consumed (kg)',
                    'data' => $data->pluck('material_consumed'),
                    'backgroundColor' => 'rgba(255, 206, 86, 0.2)',
                    'borderColor' => 'rgba(255, 206, 86, 1)',
                    'borderWidth' => 2,
                    'yAxisID' => 'y1'
                ]
            ]
        ]);
    }
    
    /**
     * Get real-time production status
     */
    public function getRealTimeStatus(ProductionLine $productionLine)
    {
        $currentShift = Shift::where('start_time', '<=', now()->format('H:i'))
            ->where('end_time', '>=', now()->format('H:i'))
            ->first();
            
        $todayStats = $productionLine->getTodayJumboRollStats();
        
        // Current production record (if any)
        $currentRecord = $productionLine->productionRecords()
            ->where('production_date', today())
            ->where('status', 'in_progress')
            ->first();
            
        return response()->json([
            'current_shift' => $currentShift ? $currentShift->shift_name : 'No Active Shift',
            'today_rolls' => $todayStats->total_rolls ?? 0,
            'today_weight' => $todayStats->total_weight ?? 0,
            'current_efficiency' => $todayStats->avg_efficiency ?? 0,
            'is_running' => $currentRecord ? true : false,
            'current_order' => $currentRecord ? $currentRecord->order->order_number : null,
            'last_updated' => now()->format('H:i:s')
        ]);
    }
    
    /**
     * Private helper methods
     */
    private function getLineAlerts($productionLine, $startDate, $endDate)
    {
        $alerts = [];
        
        // Low efficiency alert
        $avgEfficiency = $productionLine->productionRecords()
            ->whereBetween('production_date', [$startDate, $endDate])
            ->avg('efficiency_percentage');
            
        if ($avgEfficiency < 80) {
            $alerts[] = [
                'type' => 'warning',
                'message' => "Low efficiency: {$avgEfficiency}% (last {$endDate->diffInDays($startDate)} days)",
                'time' => Carbon::now()->diffForHumans()
            ];
        }
        
        // High rejection rate
        $rejectRate = $productionLine->getQualityMetrics($startDate, $endDate)['rejected_percentage'];
        if ($rejectRate > 5) {
            $alerts[] = [
                'type' => 'danger',
                'message' => "High rejection rate: {$rejectRate}%",
                'time' => Carbon::now()->diffForHumans()
            ];
        }
        
        // Material efficiency warning
        $materialEff = $productionLine->getMaterialEfficiency($startDate, $endDate);
        if ($materialEff && $materialEff->avg_efficiency < 90) {
            $alerts[] = [
                'type' => 'warning',
                'message' => "Material efficiency below target: {$materialEff->avg_efficiency}%",
                'time' => Carbon::now()->diffForHumans()
            ];
        }
        
        return $alerts;
    }
    
    private function getWeeklyEfficiencyTrend($productionLine)
    {
        return $productionLine->productionRecords()
            ->where('production_date', '>=', Carbon::now()->subWeeks(4))
            ->selectRaw('WEEK(production_date) as week, AVG(efficiency_percentage) as avg_efficiency')
            ->groupBy('week')
            ->orderBy('week')
            ->get();
    }
    
    private function getCapacityUtilization($productionLine, $date)
    {
        $plannedProduction = $productionLine->productionRecords()
            ->where('production_date', $date)
            ->sum('planned_quantity');
            
        return $productionLine->capacity_per_day > 0 
            ? round(($plannedProduction / $productionLine->capacity_per_day) * 100, 2)
            : 0;
    }
    
    private function getTodayDowntime($productionLine)
    {
        return $productionLine->productionRecords()
            ->where('production_date', today())
            ->sum('downtime_minutes');
    }
}