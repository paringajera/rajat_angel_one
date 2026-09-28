@php
$configData = Helper::appClasses();
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Angel One - Sub-broker Overview')

@section('content')
<div class="row g-6 mb-6">
  <!-- Welcome / Overview Header Banner -->
  <div class="col-12">
    <div class="card bg-primary text-white overflow-hidden shadow-sm">
      <div class="card-body p-6 d-flex flex-column flex-md-row align-items-md-center justify-content-between">
        <div>
          <div class="d-flex align-items-center gap-2 mb-2">
            <span class="badge bg-white text-primary fw-semibold px-3 py-1 text-uppercase">Angel One Partner Desk</span>
            <span class="badge bg-white bg-opacity-25 text-white">Sub-broker Operations</span>
          </div>
          <h3 class="card-title text-white mb-1">Angel One Operations & Revenue Hub</h3>
          <p class="mb-0 text-white-50">Manage sub-broker client accounts, active MTF books, DP & MF holdings, and revenue sharing reports.</p>
        </div>
        <div class="mt-4 mt-md-0 d-flex gap-3">
          <a href="{{ route('angel.import') }}" class="btn btn-white text-primary fw-semibold shadow-sm">
            <i class="ri-upload-cloud-2-line me-1">
            </i> Upload Excel Reports
          </a>
          <a href="{{ route('angel.clients') }}" class="btn btn-outline-white text-white">
            <i class="ri-user-star-line me-1">
            </i> View Clients
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Key Metrics Summary Cards -->
  <div class="col-sm-6 col-xl-3">
    <div class="card card-border-shadow-primary h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <div class="avatar me-2">
            <span class="avatar-initial rounded bg-label-primary">
              <i class="ri-user-heart-line ri-24px"></i>
            </span>
          </div>
          <span class="badge bg-label-primary rounded-pill">Total Master</span>
        </div>
        <h4 class="card-title mb-1">{{ number_format($totalClients) }}</h4>
        <p class="text-body mb-0">Total Registered Clients</p>
        <small class="text-muted">From All Clients Report</small>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card card-border-shadow-warning h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <div class="avatar me-2">
            <span class="avatar-initial rounded bg-label-warning">
              <i class="ri-line-chart-line ri-24px"></i>
            </span>
          </div>
          <span class="badge bg-label-warning rounded-pill">Active MTF</span>
        </div>
        <h4 class="card-title mb-1">₹{{ number_format($activeMtfBookSize, 2) }}</h4>
        <p class="text-body mb-0">Active MTF Book Size</p>
        <small class="text-muted">Comm. Earned: ₹{{ number_format($totalMtfCommission, 2) }}</small>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card card-border-shadow-info h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <div class="avatar me-2">
            <span class="avatar-initial rounded bg-label-info">
              <i class="ri-pie-chart-2-line ri-24px"></i>
            </span>
          </div>
          <span class="badge bg-label-info rounded-pill">Equity + MF</span>
        </div>
        <h4 class="card-title mb-1">₹{{ number_format($totalAum, 2) }}</h4>
        <p class="text-body mb-0">Total Client AUM</p>
        <small class="text-muted">Eq: ₹{{ number_format($equityAum, 2) }} | MF: ₹{{ number_format($mfAum, 2) }}</small>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card card-border-shadow-success h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <div class="avatar me-2">
            <span class="avatar-initial rounded bg-label-success">
              <i class="ri-wallet-3-line ri-24px"></i>
            </span>
          </div>
          <span class="badge bg-label-success rounded-pill">Your Share</span>
        </div>
        <h4 class="card-title mb-1 text-success">₹{{ number_format($totalYourShare, 2) }}</h4>
        <p class="text-body mb-0">Sub-broker Net Earnings</p>
        <small class="text-muted">Gross Rev: ₹{{ number_format($totalGrossRevenue, 2) }}</small>
      </div>
    </div>
  </div>
</div>

<!-- Quick Statistics & Breakdown Section -->
<div class="row g-6 mb-6">
  <!-- Revenue Sharing Summary -->
  <div class="col-md-6 col-lg-7">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="card-title mb-0"><i class="ri-money-dollar-circle-line me-2 text-primary"></i>Revenue Distribution Breakdown</h5>
        <a href="{{ route('angel.revenue') }}" class="btn btn-sm btn-label-primary">View Detailed Drilldowns</a>
      </div>
      <div class="card-body">
        <div class="row g-4 mb-4">
          <div class="col-sm-4">
            <div class="p-3 border rounded text-center bg-body-tertiary">
              <span class="d-block text-muted mb-1 fs-xs text-uppercase fw-semibold">Gross Revenue</span>
              <h5 class="mb-0 text-dark">₹{{ number_format($totalGrossRevenue, 2) }}</h5>
            </div>
          </div>
          <div class="col-sm-4">
            <div class="p-3 border rounded text-center bg-label-success">
              <span class="d-block text-success mb-1 fs-xs text-uppercase fw-semibold">Your Share (Sub-broker)</span>
              <h5 class="mb-0 text-success fw-bold">₹{{ number_format($totalYourShare, 2) }}</h5>
            </div>
          </div>
          <div class="col-sm-4">
            <div class="p-3 border rounded text-center bg-label-secondary">
              <span class="d-block text-secondary mb-1 fs-xs text-uppercase fw-semibold">Angel's Share</span>
              <h5 class="mb-0 text-secondary">₹{{ number_format($totalAngelsShare, 2) }}</h5>
            </div>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-sm align-middle table-hover">
            <thead class="table-light">
              <tr>
                <th>Client Code</th>
                <th>Client Name</th>
                <th>Gross Rev</th>
                <th>Your Share</th>
                <th>Angel Share</th>
              </tr>
            </thead>
            <tbody>
              @forelse($recentRevenues as $rev)
              <tr>
                <td><span class="badge bg-label-dark font-monospace">{{ $rev->client_code }}</span></td>
                <td class="fw-semibold">{{ $rev->client_name ?? 'N/A' }}</td>
                <td>₹{{ number_format($rev->gross_revenue, 2) }}</td>
                <td class="text-success fw-bold">₹{{ number_format($rev->your_share, 2) }}</td>
                <td class="text-muted">₹{{ number_format($rev->angels_share, 2) }}</td>
              </tr>
              @empty
              <tr>
                <td colspan="5" class="text-center text-muted py-4">No revenue drilldown records available yet. Upload a Revenue Report export in Data Import Center.</td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Data Hub Status Card -->
  <div class="col-md-6 col-lg-5">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="card-title mb-0"><i class="ri-database-2-line me-2 text-warning"></i>Data Records Inventory</h5>
        <a href="{{ route('angel.import') }}" class="btn btn-sm btn-warning"><i class="ri-upload-cloud-line me-1"></i>Import</a>
      </div>
      <div class="card-body">
        <ul class="list-group list-group-flush mb-4">
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <div class="d-flex align-items-center gap-3">
              <span class="badge bg-label-primary p-2 rounded"><i class="ri-user-3-line fs-5"></i></span>
              <div>
                <h6 class="mb-0">All Clients Database</h6>
                <small class="text-muted">Master client accounts & demographics</small>
              </div>
            </div>
            <span class="badge bg-primary rounded-pill">{{ number_format($totalClients) }} Records</span>
          </li>
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <div class="d-flex align-items-center gap-3">
              <span class="badge bg-label-warning p-2 rounded"><i class="ri-line-chart-line fs-5"></i></span>
              <div>
                <h6 class="mb-0">Active MTF Clients</h6>
                <small class="text-muted">Margin trading facility accounts</small>
              </div>
            </div>
            <span class="badge bg-warning text-dark rounded-pill">{{ number_format($mtfCount) }} Records</span>
          </li>
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <div class="d-flex align-items-center gap-3">
              <span class="badge bg-label-info p-2 rounded"><i class="ri-stock-line fs-5"></i></span>
              <div>
                <h6 class="mb-0">Client DP Holdings</h6>
                <small class="text-muted">Demat stock & equity holdings</small>
              </div>
            </div>
            <span class="badge bg-info rounded-pill">{{ number_format($dpCount) }} Records</span>
          </li>
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <div class="d-flex align-items-center gap-3">
              <span class="badge bg-label-success p-2 rounded"><i class="ri-funds-line fs-5"></i></span>
              <div>
                <h6 class="mb-0">Scheme MF Holdings</h6>
                <small class="text-muted">Mutual fund investment portfolios</small>
              </div>
            </div>
            <span class="badge bg-success rounded-pill">{{ number_format($mfCount) }} Records</span>
          </li>
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <div class="d-flex align-items-center gap-3">
              <span class="badge bg-label-danger p-2 rounded"><i class="ri-file-chart-line fs-5"></i></span>
              <div>
                <h6 class="mb-0">Revenue Reports</h6>
                <small class="text-muted">Drilldown brokerage breakdown</small>
              </div>
            </div>
            <span class="badge bg-danger rounded-pill">{{ number_format($revenueCount) }} Records</span>
          </li>
        </ul>

        <div class="p-3 bg-label-primary rounded">
          <div class="d-flex align-items-center gap-2">
            <i class="ri-information-line text-primary fs-5"></i>
            <span class="fw-semibold text-primary">Automated Ingestion Ready</span>
          </div>
          <p class="small text-muted mb-0 mt-1">Upload standard Angel One Excel report files (.xlsx / .csv). The system auto-detects column headers and updates existing client records cleanly.</p>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
