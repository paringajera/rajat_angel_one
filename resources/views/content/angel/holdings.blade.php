@php
$configData = Helper::appClasses();
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Angel One - Portfolio & Client Holdings')

@section('content')
<div class="row g-6 mb-6">
  <div class="col-12">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="mb-1"><i class="ri-pie-chart-2-line me-2 text-info"></i>Angel One Holdings Portfolio</h4>
        <p class="text-muted mb-0">Track stock equity DP holdings and mutual fund scheme portfolios across sub-broker accounts.</p>
      </div>
      <div>
        <a href="{{ route('angel.import') }}" class="btn btn-info text-white">
          <i class="ri-upload-cloud-2-line me-1"></i> Import Holdings Report
        </a>
      </div>
    </div>

    <div class="card">
      <div class="card-header border-bottom">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link {{ $tab === 'dp' ? 'active' : '' }}" href="{{ route('angel.holdings', ['tab' => 'dp']) }}">
              <i class="ri-stock-line me-1 text-primary"></i> Stock DP Holdings ({{ $dpHoldings->total() }})
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link {{ $tab === 'mf' ? 'active' : '' }}" href="{{ route('angel.holdings', ['tab' => 'mf']) }}">
              <i class="ri-funds-line me-1 text-success"></i> Mutual Fund Holdings ({{ $mfHoldings->total() }})
            </a>
          </li>
        </ul>
      </div>

      <div class="card-body pt-4">
        <!-- Search Bar -->
        <form method="GET" action="{{ route('angel.holdings') }}" class="row g-3 mb-4">
          <input type="hidden" name="tab" value="{{ $tab }}">
          <div class="col-md-6 col-lg-5">
            <div class="input-group">
              <span class="input-group-text"><i class="ri-search-line"></i></span>
              <input type="text" name="search" class="form-control" placeholder="Search by Client Code, Scrip, Fund Name, or ISIN..." value="{{ request('search') }}">
              <button type="submit" class="btn btn-secondary">Search</button>
              @if(request('search'))
                <a href="{{ route('angel.holdings', ['tab' => $tab]) }}" class="btn btn-outline-danger">Clear</a>
              @endif
            </div>
          </div>
        </form>

        @if($tab === 'dp')
        <!-- DP Holdings Table -->
        <div class="table-responsive text-nowrap">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>Client Code</th>
                <th>Client Name</th>
                <th>Scrip Name</th>
                <th>ISIN</th>
                <th>Holding Qty</th>
                <th>Free Qty</th>
                <th>Pledge Qty</th>
                <th>Holding Value</th>
              </tr>
            </thead>
            <tbody>
              @forelse($dpHoldings as $dp)
              <tr>
                <td><span class="badge bg-label-dark font-monospace fw-bold">{{ $dp->client_code }}</span></td>
                <td class="fw-semibold">{{ $dp->client_name ?? 'N/A' }}</td>
                <td><span class="fw-bold text-dark">{{ $dp->scrip_name ?? 'N/A' }}</span></td>
                <td><code class="small">{{ $dp->isin ?? 'N/A' }}</code></td>
                <td class="text-end fw-semibold">{{ number_format($dp->holding_quantity, 2) }}</td>
                <td class="text-end">{{ number_format($dp->free_quantity, 2) }}</td>
                <td class="text-end text-muted">{{ number_format($dp->pledge_quantity, 2) }}</td>
                <td class="text-end text-primary fw-bold">₹{{ number_format($dp->holding_value, 2) }}</td>
              </tr>
              @empty
              <tr>
                <td colspan="8" class="text-center py-5 text-muted">No DP stock holding records found. Upload a "Client DP Holdings" Excel export.</td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="mt-4">
          {{ $dpHoldings->links() }}
        </div>

        @else
        <!-- Mutual Fund Holdings Table -->
        <div class="table-responsive text-nowrap">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>Client Code</th>
                <th>Client Name</th>
                <th>Fund Name</th>
                <th>Scheme Code</th>
                <th>Units</th>
                <th>Avg NAV</th>
                <th>Invested Val</th>
                <th>Current Val</th>
                <th>Unrealized PnL</th>
              </tr>
            </thead>
            <tbody>
              @forelse($mfHoldings as $mf)
              <tr>
                <td><span class="badge bg-label-dark font-monospace fw-bold">{{ $mf->client_code }}</span></td>
                <td class="fw-semibold">{{ $mf->client_name ?? 'N/A' }}</td>
                <td><span class="fw-bold text-dark">{{ $mf->fund_name ?? 'N/A' }}</span></td>
                <td><code class="small">{{ $mf->scheme_code ?? 'N/A' }}</code></td>
                <td class="text-end">{{ number_format($mf->units, 3) }}</td>
                <td class="text-end">₹{{ number_format($mf->average_purchase_price, 2) }}</td>
                <td class="text-end">₹{{ number_format($mf->invested_value, 2) }}</td>
                <td class="text-end fw-bold text-success">₹{{ number_format($mf->current_value, 2) }}</td>
                <td class="text-end">
                  @if($mf->unrealized_pnl >= 0)
                    <span class="badge bg-label-success">+₹{{ number_format($mf->unrealized_pnl, 2) }} ({{ number_format($mf->unrealized_pnl_percentage, 2) }}%)</span>
                  @else
                    <span class="badge bg-label-danger">-₹{{ number_format(abs($mf->unrealized_pnl), 2) }} ({{ number_format($mf->unrealized_pnl_percentage, 2) }}%)</span>
                  @endif
                </td>
              </tr>
              @empty
              <tr>
                <td colspan="9" class="text-center py-5 text-muted">No Mutual Fund holding records found. Upload a "Scheme Holdings Report" Excel export.</td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="mt-4">
          {{ $mfHoldings->links() }}
        </div>
        @endif

      </div>
    </div>
  </div>
</div>
@endsection
