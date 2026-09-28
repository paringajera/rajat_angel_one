@php
$configData = Helper::appClasses();
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Angel One - Revenue Reports & Sub-Broker Share')

@section('content')
<div class="row g-6 mb-6">
  <div class="col-12">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="mb-1"><i class="ri-money-dollar-circle-line me-2 text-success"></i>Angel One Revenue & Brokerage Drilldowns</h4>
        <p class="text-muted mb-0">Detailed breakdown of gross revenues, normal/iTrade brokerages, sub-broker share (`Your Share`), and Angel One share.</p>
      </div>
      <div>
        <a href="{{ route('angel.import') }}" class="btn btn-success">
          <i class="ri-upload-cloud-2-line me-1"></i> Import Revenue Drilldown Excel
        </a>
      </div>
    </div>

    <!-- Revenue Summary Metric Cards -->
    <div class="row g-4 mb-6">
      <div class="col-md-3">
        <div class="card bg-label-primary border-0">
          <div class="card-body">
            <span class="d-block text-muted mb-1 fs-xs text-uppercase fw-semibold">Gross Revenue</span>
            <h4 class="mb-0 text-primary fw-bold">₹{{ number_format($totals['gross_revenue'], 2) }}</h4>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card bg-label-success border-0">
          <div class="card-body">
            <span class="d-block text-success mb-1 fs-xs text-uppercase fw-semibold">Your Share (Sub-broker)</span>
            <h4 class="mb-0 text-success fw-bold">₹{{ number_format($totals['your_share'], 2) }}</h4>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card bg-label-secondary border-0">
          <div class="card-body">
            <span class="d-block text-muted mb-1 fs-xs text-uppercase fw-semibold">Angel's Share</span>
            <h4 class="mb-0 text-secondary fw-bold">₹{{ number_format($totals['angels_share'], 2) }}</h4>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card bg-label-warning border-0">
          <div class="card-body">
            <span class="d-block text-warning mb-1 fs-xs text-uppercase fw-semibold">iTrade Brokerage</span>
            <h4 class="mb-0 text-warning fw-bold">₹{{ number_format($totals['itrade_brokerage'], 2) }}</h4>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body pt-4">
        <!-- Search Filter -->
        <form method="GET" action="{{ route('angel.revenue') }}" class="row g-3 mb-4">
          <div class="col-md-5 col-lg-4">
            <div class="input-group">
              <span class="input-group-text"><i class="ri-search-line"></i></span>
              <input type="text" name="search" class="form-control" placeholder="Search Client Code or Name..." value="{{ request('search') }}">
              <button type="submit" class="btn btn-secondary">Search</button>
              @if(request('search'))
                <a href="{{ route('angel.revenue') }}" class="btn btn-outline-danger">Clear</a>
              @endif
            </div>
          </div>
        </form>

        <!-- Revenue Drilldowns Table -->
        <div class="table-responsive text-nowrap">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>Client Code</th>
                <th>Client Name</th>
                <th>Normal Brokerage</th>
                <th>Additional Brokerage</th>
                <th>iTrade Brokerage</th>
                <th>iTrade Charges</th>
                <th>Gross Revenue</th>
                <th class="table-success text-success">Your Share</th>
                <th class="table-secondary text-secondary">Angel's Share</th>
                <th>Report Date</th>
              </tr>
            </thead>
            <tbody>
              @forelse($revenues as $r)
              <tr>
                <td><span class="badge bg-label-dark font-monospace fw-bold">{{ $r->client_code }}</span></td>
                <td class="fw-semibold">{{ $r->client_name ?? 'N/A' }}</td>
                <td class="text-end">₹{{ number_format($r->normal_brokerage, 2) }}</td>
                <td class="text-end">₹{{ number_format($r->additional_brokerage, 2) }}</td>
                <td class="text-end">₹{{ number_format($r->itrade_brokerage, 2) }}</td>
                <td class="text-end">₹{{ number_format($r->itrade_charges, 2) }}</td>
                <td class="text-end fw-bold">₹{{ number_format($r->gross_revenue, 2) }}</td>
                <td class="text-end text-success fw-bold table-success">₹{{ number_format($r->your_share, 2) }}</td>
                <td class="text-end text-secondary fw-semibold table-secondary">₹{{ number_format($r->angels_share, 2) }}</td>
                <td>{{ $r->report_date ? $r->report_date->format('d M Y') : 'N/A' }}</td>
              </tr>
              @empty
              <tr>
                <td colspan="10" class="text-center py-5 text-muted">No revenue drilldown records available. Upload a "Revenue Report Drilldown" Excel export.</td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="mt-4">
          {{ $revenues->links() }}
        </div>

      </div>
    </div>
  </div>
</div>
@endsection
