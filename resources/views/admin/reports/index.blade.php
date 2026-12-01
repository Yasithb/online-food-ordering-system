@extends('layouts.admin')

@section('title', 'Reports')
@section('heading', 'Sales reports')
@section('subheading', \Carbon\Carbon::parse($report['dateFrom'])->format('d M Y').' - '.\Carbon\Carbon::parse($report['dateTo'])->format('d M Y'))

@section('actions')
    <button type="button" class="btn btn-light no-print" onclick="window.print()"><i class="bi bi-printer me-1"></i><span class="d-none d-sm-inline">Print</span></button>
@endsection

@section('content')
    <div class="card mb-4 no-print">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-auto">
                    <label for="date_from" class="form-label">From</label>
                    <input type="date" id="date_from" name="date_from" value="{{ $report['dateFrom'] }}" class="form-control">
                </div>
                <div class="col-6 col-md-auto">
                    <label for="date_to" class="form-label">To</label>
                    <input type="date" id="date_to" name="date_to" value="{{ $report['dateTo'] }}" class="form-control">
                </div>
                <div class="col-auto"><button class="btn btn-brand"><i class="bi bi-arrow-repeat me-1"></i>Update report</button></div>
                <div class="col-md text-md-end">
                    <span class="small text-muted me-1">Quick range:</span>
                    @foreach ([7 => '7 days', 30 => '30 days', 90 => '90 days'] as $days => $label)
                        <button type="button" class="btn btn-sm btn-light" data-range-days="{{ $days }}">{{ $label }}</button>
                    @endforeach
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        @foreach ([
            ['Total sales', money($report['totalSales']), 'bi-cash-stack', 'tone-green'],
            ['Orders placed', number_format($report['totalOrders']), 'bi-receipt', 'tone-purple'],
            ['Average order value', money($report['averageOrderValue']), 'bi-calculator', 'tone-orange'],
            ['Completed / cancelled', $report['completedOrders'].' / '.$report['cancelledOrders'], 'bi-check2-all', 'tone-blue'],
        ] as [$label, $value, $icon, $tone])
            <div class="col-sm-6 col-xl-3">
                <div class="card stat-card h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="stat-icon {{ $tone }}"><i class="bi {{ $icon }}"></i></div>
                        <div class="min-w-0">
                            <div class="stat-value" style="font-size: 1.3rem">{{ $value }}</div>
                            <div class="stat-label">{{ $label }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header-clean"><h2><i class="bi bi-graph-up-arrow text-brand me-2"></i>Daily sales</h2><span class="small text-muted">Cancelled orders are excluded</span></div>
                <div class="card-body"><div class="chart-box"><canvas id="sales-chart"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header-clean"><h2><i class="bi bi-pie-chart text-brand me-2"></i>Orders by status</h2></div>
                <div class="card-body">
                    @if ($report['totalOrders'] > 0)
                        <div class="chart-box"><canvas id="status-chart"></canvas></div>
                    @else
                        <div class="empty-state py-5"><span class="emoji">📊</span>No orders in this period</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header-clean"><h2><i class="bi bi-trophy text-brand me-2"></i>Best-selling food items</h2></div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>#</th><th>Food item</th><th class="text-center">Units sold</th><th class="text-end">Revenue</th></tr></thead>
                        <tbody>
                            @forelse ($report['popularFoods'] as $index => $food)
                                <tr>
                                    <td><span class="rank">{{ $index + 1 }}</span></td>
                                    <td class="fw-semibold">{{ $food['name'] }}</td>
                                    <td class="text-center">{{ $food['quantitySold'] }}</td>
                                    <td class="text-end text-nowrap">{{ money($food['revenue']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">Nothing was sold in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header-clean"><h2><i class="bi bi-calendar3 text-brand me-2"></i>Daily breakdown</h2></div>
                <div class="table-responsive" style="max-height: 26rem">
                    <table class="table table-sm mb-0">
                        <thead class="sticky-top bg-white"><tr><th>Date</th><th class="text-center">Orders</th><th class="text-end">Sales</th></tr></thead>
                        <tbody>
                            @foreach (array_reverse($report['dailySales']) as $day)
                                <tr class="{{ $day['orderCount'] ? '' : 'text-muted' }}">
                                    <td>{{ \Carbon\Carbon::parse($day['date'])->format('D, d M Y') }}</td>
                                    <td class="text-center">{{ $day['orderCount'] }}</td>
                                    <td class="text-end text-nowrap">{{ money($day['sales']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="daily-sales-data">@json($report['dailySales'])</script>
    <script type="application/json" id="status-summary-data">@json($report['statusSummary'])</script>
@endsection
