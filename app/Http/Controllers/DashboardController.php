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
        
        // Production Lines Summary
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
        
        // Overall KPIs
        $kpis = [
            'total_capacity' => $productionLines->sum('capacity_per_day'),
            'avg_efficiency' => $productionLines->avg('recent_efficiency'),
            'total_production_today' => ProductionRecord::where('production_date', Carbon::today())
                                                        ->sum('actual_quantity'),
            'revenue_this_month' => Order::where('status', 'completed')
                                        ->whereMonth('created_at', Carbon::now()->month)
                                        ->sum('total_amount')
        ];
        
        return view('dashboard', compact(
            'productionLines',
            'ordersStats', 
            'dailyProduction',
            'todayShiftPerformance',
            'materialsStatus',
            'alerts',
            'kpis',
            'dateRange'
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
