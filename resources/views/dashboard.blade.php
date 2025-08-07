@extends('layouts.app')

@section('title', 'Manufacturing Dashboard - Non-Woven ERP')

@section('content')
<div class="row">
    <!-- Header -->
    <div class="col-12 mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 text-dark mb-0">Manufacturing Dashboard</h1>
                <p class="text-muted">Overview of non-woven fabric production operations</p>
            </div>
            <div>
                <select class="form-select" id="dateRangeFilter" onchange="updateDashboard()">
                    <option value="7" {{ $dateRange == 7 ? 'selected' : '' }}>Last 7 days</option>
                    <option value="30" {{ $dateRange == 30 ? 'selected' : '' }}>Last 30 days</option>
                    <option value="90" {{ $dateRange == 90 ? 'selected' : '' }}>Last 90 days</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced KPI Cards with Jumbo Roll Tracking -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card card-stats">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title text-white">Today's Jumbo Rolls</h5>
                        <h2 class="text-white mb-0">{{ number_format($kpis['total_jumbo_rolls_today']) }}</h2>
                        <small class="text-white-50">rolls produced</small>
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
                        <h2 class="text-white mb-0">{{ number_format($kpis['total_weight_today'], 1) }}</h2>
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
                        <h5 class="card-title text-white">Quality Rate</h5>
                        <h2 class="text-white mb-0">{{ number_format($kpis['quality_percentage'], 1) }}%</h2>
                        <small class="text-white-50">grade A & B rolls</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-medal fa-2x text-white-50"></i>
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
                        <h5 class="card-title text-white">Material Efficiency</h5>
                        <h2 class="text-white mb-0">{{ number_format($kpis['avg_material_efficiency'], 1) }}%</h2>
                        <small class="text-white-50">material usage</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-recycle fa-2x text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Production Lines Status with Jumbo Roll Tracking -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-cogs me-2"></i>Production Lines - Jumbo Roll Generation</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    @foreach($productionLines as $line)
                    <div class="col-md-4 mb-3">
                        <div class="card production-line-card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="card-title mb-0">
                                        <a href="{{ route('production-line.dashboard', $line->id) }}" class="text-decoration-none">
                                            {{ $line->name }}
                                        </a>
                                    </h6>
                                    <span class="badge efficiency-badge 
                                        @if($line->recent_efficiency >= 90) bg-success
                                        @elseif($line->recent_efficiency >= 70) bg-warning
                                        @else bg-danger @endif">
                                        {{ number_format($line->recent_efficiency, 1) }}%
                                    </span>
                                </div>
                                
                                <!-- Jumbo Roll Production Metrics -->
                                <div class="row text-center mb-3">
                                    <div class="col-6">
                                        <div class="border-end">
                                            <h6 class="text-primary mb-0">{{ number_format($line->today_jumbo_rolls) }}</h6>
                                            <small class="text-muted">Today's Rolls</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <h6 class="text-success mb-0">{{ number_format($line->today_weight, 1) }}</h6>
                                        <small class="text-muted">Weight (kg)</small>
                                    </div>
                                </div>
                                
                                <!-- Weight Progress Bar -->
                                @php
                                    $weightCapacity = $line->capacity_per_day * ($line->avg_roll_weight ?: 50); // Assume 50kg avg if no data
                                    $weightProgress = $weightCapacity > 0 ? ($line->today_weight / $weightCapacity) * 100 : 0;
                                @endphp
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between">
                                        <small class="text-muted">Weight Progress</small>
                                        <small class="text-muted">{{ number_format($weightProgress, 1) }}%</small>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar bg-success" style="width: {{ min(100, $weightProgress) }}%"></div>
                                    </div>
                                </div>
                                
                                <!-- Quality & Material Efficiency -->
                                <div class="row text-center">
                                    <div class="col-6">
                                        @php
                                            $totalRolls = $line->quality_rolls + $line->rejected_rolls;
                                            $qualityPercentage = $totalRolls > 0 ? ($line->quality_rolls / $totalRolls) * 100 : 0;
                                        @endphp
                                        <small class="text-muted">Quality</small>
                                        <div class="fw-bold text-{{ $qualityPercentage >= 95 ? 'success' : ($qualityPercentage >= 90 ? 'warning' : 'danger') }}">
                                            {{ number_format($qualityPercentage, 1) }}%
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">Material Eff.</small>
                                        <div class="fw-bold text-{{ $line->material_efficiency >= 90 ? 'success' : ($line->material_efficiency >= 80 ? 'warning' : 'danger') }}">
                                            {{ number_format($line->material_efficiency, 1) }}%
                                        </div>
                                    </div>
                                </div>
                                
                                @if($line->downtime_minutes > 0)
                                <div class="mt-2">
                                    <small class="text-warning">
                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                        Downtime: {{ $line->downtime_minutes }} min
                                    </small>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Charts Row with Line-wise Jumbo Roll Summary -->
<div class="row mb-4">
    <!-- Daily Production Chart -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-area me-2"></i>Daily Jumbo Roll & Weight Production</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="productionChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Line-wise Daily Summary -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Line-wise Daily Summary</h5>
            </div>
            <div class="card-body">
                @if($lineWiseJumboRolls->isNotEmpty())
                    @foreach($lineWiseJumboRolls as $lineData)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <a href="{{ route('production-line.dashboard', $lineData['line_id']) }}" class="fw-bold text-decoration-none">
                                {{ $lineData['line_name'] }}
                            </a>
                            <span class="badge bg-{{ $lineData['status'] == 'active' ? 'success' : 'secondary' }}">
                                {{ ucfirst($lineData['status']) }}
                            </span>
                        </div>
                        <div class="row text-center">
                            <div class="col-4">
                                <small class="text-muted">Rolls</small>
                                <div class="fw-bold text-primary">{{ number_format($lineData['today_rolls']) }}</div>
                            </div>
                            <div class="col-4">
                                <small class="text-muted">Weight</small>
                                <div class="fw-bold text-success">{{ number_format($lineData['today_weight'], 1) }} kg</div>
                            </div>
                            <div class="col-4">
                                <small class="text-muted">Efficiency</small>
                                <div class="fw-bold text-{{ $lineData['efficiency'] >= 90 ? 'success' : ($lineData['efficiency'] >= 70 ? 'warning' : 'danger') }}">
                                    {{ number_format($lineData['efficiency'], 1) }}%
                                </div>
                            </div>
                        </div>
                        <div class="progress mt-2" style="height: 4px;">
                            <div class="progress-bar bg-primary" style="width: {{ $lineData['efficiency'] }}%"></div>
                        </div>
                        <hr>
                    </div>
                    @endforeach
                @else
                    <p class="text-muted text-center">No production lines available</p>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Bottom Row - Orders & Materials Status -->
<div class="row mb-4">
    <!-- Orders Status -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Orders Overview</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-3">
                        <div class="border-end">
                            <h4 class="text-secondary mb-0">{{ $ordersStats['total_orders'] }}</h4>
                            <small class="text-muted">Total</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="border-end">
                            <h4 class="text-warning mb-0">{{ $ordersStats['pending_orders'] }}</h4>
                            <small class="text-muted">Pending</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="border-end">
                            <h4 class="text-primary mb-0">{{ $ordersStats['in_production'] }}</h4>
                            <small class="text-muted">In Production</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <h4 class="text-success mb-0">{{ $ordersStats['completed_orders'] }}</h4>
                        <small class="text-muted">Completed</small>
                    </div>
                </div>
                
                @if($ordersStats['delayed_orders'] > 0)
                <div class="alert alert-warning mt-3 mb-0">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    {{ $ordersStats['delayed_orders'] }} orders are delayed
                </div>
                @endif
            </div>
        </div>
    </div>
    
    <!-- Materials Status -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-cubes me-2"></i>Raw Materials Status</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-4">
                        <div class="border-end">
                            <h4 class="text-info mb-0">{{ $materialsStatus->total }}</h4>
                            <small class="text-muted">Total Materials</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border-end">
                            <h4 class="text-warning mb-0">{{ $materialsStatus->low_stock }}</h4>
                            <small class="text-muted">Low Stock</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <h4 class="text-danger mb-0">{{ $materialsStatus->out_of_stock }}</h4>
                        <small class="text-muted">Out of Stock</small>
                    </div>
                </div>
                
                @if($materialsStatus->low_stock > 0 || $materialsStatus->out_of_stock > 0)
                <div class="alert alert-danger mt-3 mb-0">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    Action needed: Check material inventory levels
                </div>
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
                <h5 class="mb-0"><i class="fas fa-bell me-2"></i>Recent Alerts</h5>
            </div>
            <div class="card-body">
                @foreach(array_slice($alerts, 0, 5) as $alert)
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
// Daily Production Chart
const ctx = document.getElementById('productionChart').getContext('2d');
const productionChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: @json($dailyProduction->pluck('date')),
        datasets: [{
            label: 'Planned Production',
            data: @json($dailyProduction->pluck('planned')),
            borderColor: '#3498db',
            backgroundColor: 'rgba(52, 152, 219, 0.1)',
            fill: true
        }, {
            label: 'Actual Production',
            data: @json($dailyProduction->pluck('actual')),
            borderColor: '#2ecc71',
            backgroundColor: 'rgba(46, 204, 113, 0.1)',
            fill: true
        }, {
            label: 'Rejected',
            data: @json($dailyProduction->pluck('rejected')),
            borderColor: '#e74c3c',
            backgroundColor: 'rgba(231, 76, 60, 0.1)',
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true
            }
        },
        plugins: {
            legend: {
                position: 'top',
            }
        }
    }
});

// Auto-refresh every 30 seconds
setInterval(function() {
    window.location.reload();
}, 30000);

// Update dashboard based on date range
function updateDashboard() {
    const dateRange = document.getElementById('dateRangeFilter').value;
    window.location.href = `{{ route('dashboard') }}?date_range=${dateRange}`;
}
</script>
@endpush