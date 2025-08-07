@extends('layouts.app')

@section('title', $productionLine->name . ' Dashboard - Non-Woven ERP')

@section('content')
<div class="row">
    <!-- Header -->
    <div class="col-12 mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 text-dark mb-0">{{ $productionLine->name }} Dashboard</h1>
                <p class="text-muted">{{ $productionLine->description ?: 'Jumbo roll production tracking and analytics' }}</p>
                <span class="badge bg-{{ $productionLine->status == 'active' ? 'success' : 'warning' }} me-2">
                    {{ ucfirst($productionLine->status) }}
                </span>
                <span class="badge bg-info">Capacity: {{ number_format($productionLine->capacity_per_day) }} units/day</span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <select class="form-select" id="dateRangeFilter" onchange="updateDashboard()">
                    <option value="7" {{ $dateRange == 7 ? 'selected' : '' }}>Last 7 days</option>
                    <option value="30" {{ $dateRange == 30 ? 'selected' : '' }}>Last 30 days</option>
                    <option value="90" {{ $dateRange == 90 ? 'selected' : '' }}>Last 90 days</option>
                </select>
                <button class="btn btn-outline-primary" onclick="refreshRealTimeData()">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Real-time KPI Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card card-stats">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title text-white">Today's Rolls</h5>
                        <h2 class="text-white mb-0" id="today-rolls">{{ number_format($kpis['today_rolls']) }}</h2>
                        <small class="text-white-50">jumbo rolls produced</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-industry fa-2x text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card card-success">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title text-white">Today's Weight</h5>
                        <h2 class="text-white mb-0" id="today-weight">{{ number_format($kpis['today_weight'], 1) }}</h2>
                        <small class="text-white-50">kg produced</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-weight fa-2x text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card card-info">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title text-white">Efficiency</h5>
                        <h2 class="text-white mb-0" id="efficiency">{{ number_format($kpis['today_efficiency'], 1) }}%</h2>
                        <small class="text-white-50">production efficiency</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-chart-line fa-2x text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card card-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title text-white">Quality Rate</h5>
                        <h2 class="text-white mb-0">{{ number_format($qualityMetrics['quality_percentage'], 1) }}%</h2>
                        <small class="text-white-50">grade A & B rolls</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-medal fa-2x text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row mb-4">
    <!-- Jumbo Roll Production Chart -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-area me-2"></i>Jumbo Roll Production Trend</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="jumboRollChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Real-time Status -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Real-time Status</h5>
            </div>
            <div class="card-body" id="real-time-status">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Weight & Efficiency Charts -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-weight-hanging me-2"></i>Weight Production Analysis</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="weightChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-cogs me-2"></i>Efficiency & Material Usage</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="efficiencyChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Metrics Row -->
<div class="row mb-4">
    <!-- Today's Shift Performance -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-users me-2"></i>Today's Shift Performance</h5>
            </div>
            <div class="card-body">
                @if($shiftPerformance->isNotEmpty())
                    @foreach($shiftPerformance as $shift)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold mb-0">{{ $shift['shift_name'] }}</h6>
                            <span class="badge bg-{{ $shift['efficiency'] >= 90 ? 'success' : ($shift['efficiency'] >= 70 ? 'warning' : 'danger') }}">
                                {{ number_format($shift['efficiency'], 1) }}%
                            </span>
                        </div>
                        <div class="row text-center">
                            <div class="col-3">
                                <small class="text-muted">Rolls</small>
                                <div class="fw-bold text-primary">{{ number_format($shift['total_rolls']) }}</div>
                            </div>
                            <div class="col-3">
                                <small class="text-muted">Weight</small>
                                <div class="fw-bold text-success">{{ number_format($shift['total_weight'], 1) }} kg</div>
                            </div>
                            <div class="col-3">
                                <small class="text-muted">Grade A</small>
                                <div class="fw-bold text-info">{{ number_format($shift['grade_a']) }}</div>
                            </div>
                            <div class="col-3">
                                <small class="text-muted">Rejected</small>
                                <div class="fw-bold text-danger">{{ number_format($shift['rejected']) }}</div>
                            </div>
                        </div>
                        @if($shift['downtime_minutes'] > 0)
                        <div class="mt-2">
                            <small class="text-warning">
                                <i class="fas fa-exclamation-triangle me-1"></i>
                                Downtime: {{ $shift['downtime_minutes'] }} minutes
                            </small>
                        </div>
                        @endif
                        <hr>
                    </div>
                    @endforeach
                @else
                    <p class="text-muted text-center">No production data for today</p>
                @endif
            </div>
        </div>
    </div>
    
    <!-- Quality Breakdown -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-check-circle me-2"></i>Quality Breakdown</h5>
            </div>
            <div class="card-body">
                <div class="row text-center mb-3">
                    <div class="col-3">
                        <h4 class="text-success mb-0">{{ number_format($qualityMetrics['total_rolls']) }}</h4>
                        <small class="text-muted">Total Rolls</small>
                    </div>
                    <div class="col-3">
                        <h4 class="text-primary mb-0">{{ number_format($qualityMetrics['grade_a_percentage'], 1) }}%</h4>
                        <small class="text-muted">Grade A</small>
                    </div>
                    <div class="col-3">
                        <h4 class="text-info mb-0">{{ number_format($qualityMetrics['grade_b_percentage'], 1) }}%</h4>
                        <small class="text-muted">Grade B</small>
                    </div>
                    <div class="col-3">
                        <h4 class="text-danger mb-0">{{ number_format($qualityMetrics['rejected_percentage'], 1) }}%</h4>
                        <small class="text-muted">Rejected</small>
                    </div>
                </div>
                
                <!-- Quality Progress Bars -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between">
                        <small>Grade A</small>
                        <small>{{ number_format($qualityMetrics['grade_a_percentage'], 1) }}%</small>
                    </div>
                    <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar bg-success" style="width: {{ $qualityMetrics['grade_a_percentage'] }}%"></div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="d-flex justify-content-between">
                        <small>Grade B</small>
                        <small>{{ number_format($qualityMetrics['grade_b_percentage'], 1) }}%</small>
                    </div>
                    <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar bg-info" style="width: {{ $qualityMetrics['grade_b_percentage'] }}%"></div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="d-flex justify-content-between">
                        <small>Rejected</small>
                        <small>{{ number_format($qualityMetrics['rejected_percentage'], 1) }}%</small>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar bg-danger" style="width: {{ $qualityMetrics['rejected_percentage'] }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Material Consumption & Recent Records -->
<div class="row mb-4">
    <!-- Material Consumption -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-cubes me-2"></i>Material Consumption</h5>
            </div>
            <div class="card-body">
                @if($materialConsumption->isNotEmpty())
                    @foreach($materialConsumption as $material)
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="mb-0">{{ $material->material_name }}</h6>
                            <small class="text-muted">{{ number_format($material->total_consumed, 2) }} {{ $material->unit_of_measure }}</small>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold">${{ number_format($material->total_cost, 2) }}</div>
                            <small class="text-muted">${{ number_format($material->avg_cost_per_unit, 2) }}/{{ $material->unit_of_measure }}</small>
                        </div>
                    </div>
                    @endforeach
                    
                    <hr>
                    <div class="d-flex justify-content-between">
                        <strong>Material Efficiency:</strong>
                        <strong class="text-{{ $materialEfficiency->avg_efficiency >= 90 ? 'success' : ($materialEfficiency->avg_efficiency >= 80 ? 'warning' : 'danger') }}">
                            {{ number_format($materialEfficiency->avg_efficiency ?? 0, 1) }}%
                        </strong>
                    </div>
                @else
                    <p class="text-muted text-center">No material consumption data available</p>
                @endif
            </div>
        </div>
    </div>
    
    <!-- Current Orders -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>Current Orders</h5>
            </div>
            <div class="card-body">
                @if($currentOrders->isNotEmpty())
                    @foreach($currentOrders as $order)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0">{{ $order->order_number }}</h6>
                                <small class="text-muted">Due: {{ $order->delivery_date->format('M d, Y') }}</small>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold">{{ number_format($order->quantity) }} units</div>
                                <small class="text-muted">${{ number_format($order->total_amount, 2) }}</small>
                            </div>
                        </div>
                        
                        @php
                            $produced = $order->productionRecords->where('production_line_id', $productionLine->id)->sum('actual_quantity');
                            $progress = $order->quantity > 0 ? ($produced / $order->quantity) * 100 : 0;
                        @endphp
                        
                        <div class="progress mt-2" style="height: 6px;">
                            <div class="progress-bar bg-primary" style="width: {{ $progress }}%"></div>
                        </div>
                        <small class="text-muted">{{ number_format($progress, 1) }}% completed</small>
                    </div>
                    @endforeach
                @else
                    <p class="text-muted text-center">No active orders for this line</p>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Alerts Section -->
@if(count($alerts) > 0)
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Line Alerts</h5>
            </div>
            <div class="card-body">
                @foreach($alerts as $alert)
                <div class="alert-item alert-{{ $alert['type'] }}">
                    <div class="d-flex justify-content-between">
                        <span>{{ $alert['message'] }}</span>
                        <small class="text-muted">{{ $alert['time'] }}</small>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
// Chart configurations
let jumboRollChart, weightChart, efficiencyChart;

// Initialize charts on page load
document.addEventListener('DOMContentLoaded', function() {
    initializeCharts();
    loadRealTimeStatus();
    
    // Auto-refresh every 30 seconds
    setInterval(function() {
        loadRealTimeStatus();
    }, 30000);
});

function initializeCharts() {
    // Jumbo Roll Production Chart
    const jumboCtx = document.getElementById('jumboRollChart').getContext('2d');
    fetch(`{{ route('production-line.jumbo-roll-chart', $productionLine->id) }}?days={{ $dateRange }}`)
        .then(response => response.json())
        .then(data => {
            jumboRollChart = new Chart(jumboCtx, {
                type: 'line',
                data: data,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Rolls'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                        }
                    }
                }
            });
        });

    // Weight Chart
    const weightCtx = document.getElementById('weightChart').getContext('2d');
    fetch(`{{ route('production-line.weight-chart', $productionLine->id) }}?days={{ $dateRange }}`)
        .then(response => response.json())
        .then(data => {
            weightChart = new Chart(weightCtx, {
                type: 'line',
                data: data,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Total Weight (kg)'
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Average Roll Weight (kg)'
                            },
                            grid: {
                                drawOnChartArea: false,
                            },
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                        }
                    }
                }
            });
        });

    // Efficiency Chart
    const effCtx = document.getElementById('efficiencyChart').getContext('2d');
    fetch(`{{ route('production-line.efficiency-chart', $productionLine->id) }}?days={{ $dateRange }}`)
        .then(response => response.json())
        .then(data => {
            efficiencyChart = new Chart(effCtx, {
                type: 'line',
                data: data,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Efficiency (%)'
                            },
                            max: 100
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Material Consumed (kg)'
                            },
                            grid: {
                                drawOnChartArea: false,
                            },
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                        }
                    }
                }
            });
        });
}

function loadRealTimeStatus() {
    fetch(`{{ route('production-line.real-time-status', $productionLine->id) }}`)
        .then(response => response.json())
        .then(data => {
            const statusHtml = `
                <div class="row text-center">
                    <div class="col-12 mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong>Current Shift:</strong>
                            <span class="badge bg-primary">${data.current_shift}</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-center">
                            <h4 class="text-primary mb-0">${data.today_rolls}</h4>
                            <small class="text-muted">Rolls Today</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-center">
                            <h4 class="text-success mb-0">${data.today_weight.toFixed(1)}</h4>
                            <small class="text-muted">kg Today</small>
                        </div>
                    </div>
                    <div class="col-12 mt-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong>Status:</strong>
                            <span class="badge bg-${data.is_running ? 'success' : 'secondary'}">
                                ${data.is_running ? 'Running' : 'Idle'}
                            </span>
                        </div>
                        ${data.current_order ? `<small class="text-muted">Order: ${data.current_order}</small>` : ''}
                    </div>
                    <div class="col-12 mt-2">
                        <small class="text-muted">Last updated: ${data.last_updated}</small>
                    </div>
                </div>
            `;
            document.getElementById('real-time-status').innerHTML = statusHtml;
            
            // Update KPI cards
            document.getElementById('today-rolls').textContent = data.today_rolls.toLocaleString();
            document.getElementById('today-weight').textContent = data.today_weight.toFixed(1);
            document.getElementById('efficiency').textContent = data.current_efficiency.toFixed(1) + '%';
        })
        .catch(error => {
            console.error('Error loading real-time status:', error);
        });
}

function refreshRealTimeData() {
    loadRealTimeStatus();
    // Refresh charts
    if (jumboRollChart) {
        jumboRollChart.destroy();
    }
    if (weightChart) {
        weightChart.destroy();
    }
    if (efficiencyChart) {
        efficiencyChart.destroy();
    }
    initializeCharts();
}

function updateDashboard() {
    const dateRange = document.getElementById('dateRangeFilter').value;
    window.location.href = `{{ route('production-line.dashboard', $productionLine->id) }}?date_range=${dateRange}`;
}
</script>
@endpush