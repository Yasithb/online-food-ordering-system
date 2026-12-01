@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'Welcome back, '.auth()->user()->name.' · '.now()->format('l, d M Y'))

@section('content')
    {{-- Headline figures --}}
    <div class="row g-3 mb-4">
        @foreach ([
            ['Total customers', number_format($stats['totalCustomers']), 'bi-people-fill', 'tone-blue', route('admin.customers.index')],
            ['Total food items', number_format($stats['totalFoodItems']), 'bi-egg-fried', 'tone-orange', route('admin.foods.index')],
            ['Total orders', number_format($stats['totalOrders']), 'bi-receipt', 'tone-purple', route('admin.orders.index')],
            ['Total sales', 'LKR '.number_format($stats['totalSales']), 'bi-cash-stack', 'tone-green', route('admin.reports.index')],
        ] as [$label, $value, $icon, $tone, $link])
            <div class="col-sm-6 col-xl-3">
                <a href="{{ $link }}" class="card stat-card h-100 text-body">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="stat-icon {{ $tone }}"><i class="bi {{ $icon }}"></i></div>
                        <div class="min-w-0">
                            <div class="stat-value">{{ $value }}</div>
                            <div class="stat-label">{{ $label }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Today --}}
    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap gap-4 align-items-center">
            <div class="fw-bold"><i class="bi bi-sun text-brand me-1"></i>Today</div>
            <div><span class="fs-5 fw-bold">{{ $stats['todayOrders'] }}</span> <span class="text-muted">{{ Str::plural('order', $stats['todayOrders']) }}</span></div>
            <div><span class="fs-5 fw-bold">{{ money($stats['todaySales']) }}</span> <span class="text-muted">in sales</span></div>
            <div class="ms-md-auto">
                @if ($stats['pendingOrders'] > 0)
                    <a href="{{ route('admin.orders.index', ['status' => 'Pending']) }}" class="btn btn-sm btn-warning">
                        <i class="bi bi-hourglass-split me-1"></i>{{ $stats['pendingOrders'] }} pending {{ Str::plural('order', $stats['pendingOrders']) }} waiting for confirmation
                    </a>
                @else
                    <span class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>No orders waiting for confirmation</span>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header-clean">
                    <h2><i class="bi bi-graph-up-arrow text-brand me-2"></i>Sales - last 7 days</h2>
                    <a href="{{ route('admin.reports.index') }}" class="small fw-semibold">Full report <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="card-body"><div class="chart-box"><canvas id="sales-chart"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header-clean"><h2><i class="bi bi-pie-chart text-brand me-2"></i>Order status summary</h2></div>
                <div class="card-body">
                    @if ($stats['totalOrders'] > 0)
                        <div class="chart-box"><canvas id="status-chart"></canvas></div>
                    @else
                        <div class="empty-state py-5"><span class="emoji">📊</span>No orders yet</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header-clean">
                    <h2><i class="bi bi-clock-history text-brand me-2"></i>Recent orders</h2>
                    <a href="{{ route('admin.orders.index') }}" class="small fw-semibold">View all <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($stats['recentOrders'] as $order)
                                <tr>
                                    <td><a href="{{ route('admin.orders.show', $order['id']) }}" class="order-number fw-semibold">{{ $order['orderNumber'] }}</a></td>
                                    <td>{{ $order['customerName'] }}</td>
                                    <td class="text-muted small text-nowrap">{{ \Carbon\Carbon::parse($order['orderDate'])->diffForHumans() }}</td>
                                    <td class="text-end fw-semibold text-nowrap">{{ money($order['totalAmount']) }}</td>
                                    <td><x-status-badge :status="$order['orderStatus']" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No orders have been placed yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header-clean"><h2><i class="bi bi-fire text-brand me-2"></i>Popular food items</h2></div>
                <div class="card-body d-grid gap-3 align-content-start">
                    @php($topQuantity = max(1, collect($stats['popularFoods'])->max('quantitySold') ?? 1))
                    @forelse ($stats['popularFoods'] as $index => $food)
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="rank">{{ $index + 1 }}</span>
                                <span class="fw-semibold text-truncate flex-grow-1">{{ $food['name'] }}</span>
                                <span class="small text-muted text-nowrap">{{ $food['quantitySold'] }} sold</span>
                            </div>
                            <div class="progress"><div class="progress-bar" style="width: {{ round($food['quantitySold'] / $topQuantity * 100) }}%"></div></div>
                            <div class="small text-muted mt-1">{{ money($food['revenue']) }} revenue</div>
                        </div>
                    @empty
                        <div class="empty-state py-4"><span class="emoji">🍽️</span>Nothing has been sold yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="daily-sales-data">@json($stats['dailySales'])</script>
    <script type="application/json" id="status-summary-data">@json($stats['statusSummary'])</script>
@endsection
