<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProductionLine;
use App\Models\Order;
use App\Models\ProductionRecord;
use App\Models\RawMaterial;
use App\Models\MaterialConsumption;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $dateRange = $request->get('date_range', 7); // Default to last 7 days
        $startDate = Carbon::now()->subDays($dateRange);
        $endDate = Carbon::now();
        
        // Production Lines Summary with Jumbo Roll Tracking
        $productionLines = ProductionLine::withCount(['productionRecords as total_records'])
            ->get()
            ->map(function ($line) use ($startDate, $endDate) {
                $recentProduction = $line->productionRecords()
                    ->where('production_date', '>=', $startDate)
                    ->where('production_date', '<=', $endDate)
                    ->get();
                    
                $line->recent_planned = $recentProduction->sum('planned_quantity');
                $line->recent_actual = $recentProduction->sum('actual_quantity');
                $line->recent_efficiency = $line->getCurrentEfficiency();
                $line->available_capacity = $line->getAvailableCapacity(Carbon::today());
                
                // Jumbo roll production metrics
                $line->total_jumbo_rolls = $recentProduction->sum('jumbo_rolls_produced');
                $line->total_weight_kg = $recentProduction->sum('total_weight_kg');
                $line->avg_roll_weight = $recentProduction->avg('average_roll_weight_kg') ?: 0;
                $line->quality_rolls = $recentProduction->sum('grade_a_rolls') + $recentProduction->sum('grade_b_rolls');
                $line->rejected_rolls = $recentProduction->sum('rejected_rolls');
                $line->material_consumed = $recentProduction->sum('raw_material_consumed_kg');
                $line->material_efficiency = $recentProduction->avg('material_efficiency_percentage') ?: 0;
                $line->downtime_minutes = $recentProduction->sum('downtime_minutes');
                
                // Today's specific metrics
                $todayProduction = $line->productionRecords()
                    ->where('production_date', Carbon::today())
                    ->get();
                $line->today_jumbo_rolls = $todayProduction->sum('jumbo_rolls_produced');
                $line->today_weight = $todayProduction->sum('total_weight_kg');
                
                return $line;
            });
            
        // Orders Summary
        $ordersStats = [
            'total_orders' => Order::count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'in_production' => Order::where('status', 'in_production')->count(),
            'completed_orders' => Order::where('status', 'completed')->count(),
            'delayed_orders' => Order::where('delivery_date', '<', Carbon::now())
                                    ->whereNotIn('status', ['completed', 'cancelled'])
                                    ->count(),
        ];
        
        // Daily Production Trends (Last 7 days)
        $dailyProduction = ProductionRecord::select(
            DB::raw('DATE(production_date) as date'),
            DB::raw('SUM(planned_quantity) as planned'),
            DB::raw('SUM(actual_quantity) as actual'),
            DB::raw('SUM(rejected_quantity) as rejected')
        )
        ->where('production_date', '>=', $startDate)
        ->groupBy('date')
        ->orderBy('date')
        ->get();
        
        // Shift Performance Today
        $todayShiftPerformance = Shift::with(['productionRecords' => function($query) {
            $query->where('production_date', Carbon::today());
        }])
        ->get()
        ->map(function ($shift) {
            $records = $shift->productionRecords;
            return [
                'shift_name' => $shift->shift_name,
                'planned' => $records->sum('planned_quantity'),
                'actual' => $records->sum('actual_quantity'),
                'efficiency' => $shift->getShiftEfficiency(Carbon::today())
            ];
        });
        
        // Raw Materials Status
        $materialsStatus = RawMaterial::select(
            DB::raw('COUNT(*) as total'),
            DB::raw('SUM(CASE WHEN current_stock <= 0 THEN 1 ELSE 0 END) as out_of_stock'),
            DB::raw('SUM(CASE WHEN current_stock <= minimum_stock THEN 1 ELSE 0 END) as low_stock')
        )->first();
        
        // Recent Alerts
        $alerts = [];
        
        // Low stock alerts
        $lowStockMaterials = RawMaterial::where('current_stock', '<=', DB::raw('minimum_stock'))
            ->limit(5)->get();
        foreach ($lowStockMaterials as $material) {
            $alerts[] = [
                'type' => 'warning',
                'message' => "Low stock alert: {$material->material_name} ({$material->current_stock} {$material->unit_of_measure} remaining)",
                'time' => Carbon::now()->diffForHumans()
            ];
        }
        
        // Delayed orders alerts
        $delayedOrders = Order::where('delivery_date', '<', Carbon::now())
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->limit(3)->get();
        foreach ($delayedOrders as $order) {
            $alerts[] = [
                'type' => 'danger',
                'message' => "Order {$order->order_number} is delayed (due: {$order->delivery_date->format('M d, Y')})",
                'time' => $order->delivery_date->diffForHumans()
            ];
        }
        
        // Production line efficiency alerts
        foreach ($productionLines as $line) {
            if ($line->recent_efficiency < 80) {
                $alerts[] = [
                    'type' => 'warning',
                    'message' => "{$line->name} efficiency is low: {$line->recent_efficiency}%",
                    'time' => Carbon::now()->diffForHumans()
                ];
            }
        }
        
        // Overall KPIs including Jumbo Roll metrics
        $kpis = [
            'total_capacity' => $productionLines->sum('capacity_per_day'),
            'avg_efficiency' => $productionLines->avg('recent_efficiency'),
            'total_production_today' => ProductionRecord::where('production_date', Carbon::today())
                                                        ->sum('actual_quantity'),
            'revenue_this_month' => Order::where('status', 'completed')
                                        ->whereMonth('created_at', Carbon::now()->month)
                                        ->sum('total_amount'),
            // Jumbo Roll KPIs
            'total_jumbo_rolls_today' => ProductionRecord::where('production_date', Carbon::today())
                                                        ->sum('jumbo_rolls_produced'),
            'total_weight_today' => ProductionRecord::where('production_date', Carbon::today())
                                                    ->sum('total_weight_kg'),
            'avg_material_efficiency' => ProductionRecord::where('production_date', '>=', $startDate)
                                                        ->avg('material_efficiency_percentage') ?: 0,
            'total_quality_rolls' => ProductionRecord::where('production_date', '>=', $startDate)
                                                    ->sum(DB::raw('grade_a_rolls + grade_b_rolls')),
            'total_rejected_rolls' => ProductionRecord::where('production_date', '>=', $startDate)
                                                    ->sum('rejected_rolls')
        ];
        
        // Calculate quality percentage
        $totalRolls = $kpis['total_quality_rolls'] + $kpis['total_rejected_rolls'];
        $kpis['quality_percentage'] = $totalRolls > 0 ? round(($kpis['total_quality_rolls'] / $totalRolls) * 100, 2) : 0;
        
        // Line-wise daily jumbo roll summary
        $lineWiseJumboRolls = $productionLines->map(function($line) {
            return [
                'line_name' => $line->name,
                'line_id' => $line->id,
                'today_rolls' => $line->today_jumbo_rolls,
                'today_weight' => $line->today_weight,
                'efficiency' => $line->recent_efficiency,
                'material_efficiency' => $line->material_efficiency,
                'status' => $line->status
            ];
        });
        
        return view('dashboard', compact(
            'productionLines',
            'ordersStats', 
            'dailyProduction',
            'todayShiftPerformance',
            'materialsStatus',
            'alerts',
            'kpis',
            'dateRange',
            'lineWiseJumboRolls'
        ));
    }
    
    public function getProductionChart(Request $request)
    {
        $days = $request->get('days', 7);
        $startDate = Carbon::now()->subDays($days);
        
        $data = ProductionRecord::select(
            DB::raw('DATE(production_date) as date'),
            'production_line_id',
            DB::raw('SUM(actual_quantity) as total_produced')
        )
        ->with('productionLine:id,name')
        ->where('production_date', '>=', $startDate)
        ->groupBy('date', 'production_line_id')
        ->orderBy('date')
        ->get()
        ->groupBy('date');
        
        return response()->json($data);
    }
    
    public function getShiftComparison(Request $request)
    {
        $date = $request->get('date', Carbon::today()->format('Y-m-d'));
        
        $data = Shift::with(['productionRecords' => function($query) use ($date) {
            $query->where('production_date', $date);
        }])
        ->get()
        ->map(function ($shift) {
            $records = $shift->productionRecords;
            return [
                'shift_name' => $shift->shift_name,
                'planned' => $records->sum('planned_quantity'),
                'actual' => $records->sum('actual_quantity'),
                'rejected' => $records->sum('rejected_quantity'),
                'efficiency' => $shift->getShiftEfficiency(Carbon::parse($date))
            ];
        });
        
        return response()->json($data);
    }
}
