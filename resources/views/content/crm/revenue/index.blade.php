@extends('layouts/layoutMaster')

@section('title', 'CRM - Revenue Analytics')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Revenue Analytics & Business Sharing</h4>
    <p class="text-muted mb-0">Monitor brokerage sharing, trail commissions, gross revenue & partner contributions</p>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-4">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 text-success">₹{{ number_format($totalRevenue) }}</h4>
      <small class="text-muted">Total Gross Revenue</small>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 text-primary">₹{{ number_format($monthlyRevenue) }}</h4>
      <small class="text-muted">Current Month Revenue</small>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 text-info">₹{{ number_format($dailyRevenue) }}</h4>
      <small class="text-muted">Today's Revenue</small>
    </div>
  </div>
</div>

<!-- REVENUE TABLE -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Txn #</th>
          <th>Client</th>
          <th>Partner</th>
          <th>Product</th>
          <th>Gross Investment</th>
          <th>Revenue Earned</th>
          <th>Revenue Date</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        @forelse($revenues as $rev)
        <tr>
          <td>{{ $rev->transaction->transaction_number ?? 'Direct' }}</td>
          <td>{{ $rev->client->name ?? 'N/A' }}</td>
          <td>{{ $rev->partner->name ?? 'Direct Business' }}</td>
          <td><span class="badge bg-label-info">{{ $rev->product->name ?? 'N/A' }}</span></td>
          <td>₹{{ number_format($rev->gross_amount) }}</td>
          <td class="fw-bold text-success">₹{{ number_format($rev->revenue_amount) }}</td>
          <td>{{ \Carbon\Carbon::parse($rev->revenue_date)->format('d M, Y') }}</td>
          <td><span class="badge bg-label-success">{{ $rev->status }}</span></td>
        </tr>
        @empty
        <tr><td colspan="8" class="text-center py-4 text-muted">No revenue records found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $revenues->links() }}</div>
</div>
@endsection
