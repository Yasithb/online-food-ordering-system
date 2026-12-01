@extends('layouts.admin')

@section('title', 'Customer Management')
@section('heading', 'Customer Management')
@section('subheading', $customers->total().' registered '.Str::plural('customer', $customers->total()))

@section('content')
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.customers.index') }}" class="row g-2">
                <div class="col">
                    <input type="search" name="q" value="{{ $keyword }}" class="form-control" placeholder="Search by name, email or phone…" aria-label="Search customers">
                </div>
                <div class="col-auto">
                    <button class="btn btn-brand"><i class="bi bi-search me-1"></i>Search</button>
                    @if ($keyword !== '')<a href="{{ route('admin.customers.index') }}" class="btn btn-light">Reset</a>@endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Customer</th><th>Phone</th><th>Registered</th><th class="text-center">Orders</th><th class="text-end">Total spent</th><th></th></tr></thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="avatar">{{ strtoupper(mb_substr($customer['name'], 0, 1)) }}</span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold">{{ $customer['name'] }}</div>
                                        <a href="mailto:{{ $customer['email'] }}" class="small text-muted">{{ $customer['email'] }}</a>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap">{{ $customer['phone'] ?? '—' }}</td>
                            <td class="text-nowrap">
                                {{ \Carbon\Carbon::parse($customer['registeredAt'])->format('d M Y') }}
                                <div class="small text-muted">{{ \Carbon\Carbon::parse($customer['registeredAt'])->diffForHumans() }}</div>
                            </td>
                            <td class="text-center"><span class="badge rounded-pill text-bg-light border">{{ $customer['orderCount'] }}</span></td>
                            <td class="text-end fw-semibold text-nowrap">{{ money($customer['totalSpent']) }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.orders.index', ['q' => $customer['name']]) }}" class="btn btn-sm btn-light" title="View this customer's orders"><i class="bi bi-receipt me-1"></i>Orders</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state py-5"><span class="emoji">👥</span>No customers found.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($customers->hasPages())
            <div class="card-body border-top d-flex justify-content-center pb-1">{{ $customers->links() }}</div>
        @endif
    </div>
    <p class="small text-muted mt-2"><i class="bi bi-shield-lock me-1"></i>Passwords are stored as one-way hashes and are never sent by the web service or shown here.</p>
@endsection
