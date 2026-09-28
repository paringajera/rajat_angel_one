@php
$configData = Helper::appClasses();
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Angel One - Clients & MTF Management')

@section('content')
<div class="row g-6 mb-6">
  <div class="col-12">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="mb-1"><i class="ri-user-star-line me-2 text-primary"></i>Angel One Clients & MTF Directory</h4>
        <p class="text-muted mb-0">Browse master client profiles and active Margin Trading Facility (MTF) accounts.</p>
      </div>
      <div>
        <a href="{{ route('angel.import') }}" class="btn btn-primary">
          <i class="ri-upload-cloud-2-line me-1"></i> Import Clients Excel
        </a>
      </div>
    </div>

    <div class="card">
      <div class="card-header border-bottom">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link {{ $tab === 'all' ? 'active' : '' }}" href="{{ route('angel.clients', ['tab' => 'all']) }}">
              <i class="ri-user-3-line me-1"></i> All Clients ({{ $clients->total() }})
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link {{ $tab === 'mtf' ? 'active' : '' }}" href="{{ route('angel.clients', ['tab' => 'mtf']) }}">
              <i class="ri-line-chart-line me-1 text-warning"></i> Active MTF Clients ({{ $mtfClients->total() }})
            </a>
          </li>
        </ul>
      </div>

      <div class="card-body pt-4">
        <!-- Search & Filter Form -->
        <form method="GET" action="{{ route('angel.clients') }}" class="row g-3 mb-4">
          <input type="hidden" name="tab" value="{{ $tab }}">
          <div class="col-md-5 col-lg-4">
            <div class="input-group">
              <span class="input-group-text"><i class="ri-search-line"></i></span>
              <input type="text" name="search" class="form-control" placeholder="Search Client Code or Name..." value="{{ request('search') }}">
            </div>
          </div>
          @if($tab === 'all' && count($statusList) > 0)
          <div class="col-md-4 col-lg-3">
            <select name="status" class="form-select" onchange="this.form.submit()">
              <option value="">-- Filter by Status --</option>
              @foreach($statusList as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
              @endforeach
            </select>
          </div>
          @endif
          <div class="col-md-3">
            <button type="submit" class="btn btn-secondary">Filter</button>
            @if(request('search') || request('status'))
              <a href="{{ route('angel.clients', ['tab' => $tab]) }}" class="btn btn-outline-danger">Reset</a>
            @endif
          </div>
        </form>

        @if($tab === 'all')
        <!-- All Clients Table -->
        <div class="table-responsive text-nowrap">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>Client Code</th>
                <th>Client Name</th>
                <th>Status</th>
                <th>Equity AUM</th>
                <th>MF AUM</th>
                <th>Ledger Balance</th>
                <th>Exchange</th>
                <th>Segment</th>
                <th>Account Type</th>
                <th>PAN/Aadhaar</th>
              </tr>
            </thead>
            <tbody>
              @forelse($clients as $c)
              <tr>
                <td><span class="badge bg-label-dark font-monospace fw-bold">{{ $c->client_code }}</span></td>
                <td class="fw-semibold">{{ $c->client_name ?? 'N/A' }}</td>
                <td>
                  @if(strtolower($c->status) === 'active' || strtolower($c->status) === 'a')
                    <span class="badge bg-label-success">Active</span>
                  @elseif(strtolower($c->status) === 'deactive' || strtolower($c->status) === 'inactive')
                    <span class="badge bg-label-danger">Inactive</span>
                  @else
                    <span class="badge bg-label-info">{{ $c->status ?? 'Active' }}</span>
                  @endif
                </td>
                <td class="text-end fw-semibold">₹{{ number_format($c->equity_aum, 2) }}</td>
                <td class="text-end fw-semibold">₹{{ number_format($c->mf_aum, 2) }}</td>
                <td class="text-end">₹{{ number_format($c->ledger_balance, 2) }}</td>
                <td><span class="badge bg-label-secondary">{{ $c->exchange ?? 'NSE/BSE' }}</span></td>
                <td>{{ $c->segment ?? 'NSE_FO' }}</td>
                <td>{{ $c->account_type ?? 'Individual' }}</td>
                <td>
                  @if(strtolower($c->pan_aadhaar_seeded) === 'yes' || strtolower($c->pan_aadhaar_seeded) === 'y')
                    <span class="badge bg-label-success"><i class="ri-checkbox-circle-line me-1"></i>Seeded</span>
                  @else
                    <span class="badge bg-label-secondary">{{ $c->pan_aadhaar_seeded ?? 'N/A' }}</span>
                  @endif
                </td>
              </tr>
              @empty
              <tr>
                <td colspan="10" class="text-center py-5 text-muted">No client records found. Use the Data Import Center to upload an "All Clients" Excel report.</td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="mt-4">
          {{ $clients->links() }}
        </div>

        @else
        <!-- Active MTF Clients Table -->
        <div class="table-responsive text-nowrap">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>Client Code</th>
                <th>Client Name</th>
                <th>MTF Book Size</th>
                <th>Commission Earned</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse($mtfClients as $m)
              <tr>
                <td><span class="badge bg-label-warning text-dark font-monospace fw-bold">{{ $m->client_code }}</span></td>
                <td class="fw-semibold">{{ $m->client_name ?? 'N/A' }}</td>
                <td class="text-end text-warning fw-bold">₹{{ number_format($m->mtf_book_size, 2) }}</td>
                <td class="text-end text-success fw-semibold">₹{{ number_format($m->commission_earned, 2) }}</td>
                <td><span class="badge bg-label-success">MTF Active</span></td>
              </tr>
              @empty
              <tr>
                <td colspan="5" class="text-center py-5 text-muted">No active MTF clients found. Upload an "Active MTF Clients" Excel report.</td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="mt-4">
          {{ $mtfClients->links() }}
        </div>
        @endif

      </div>
    </div>
  </div>
</div>
@endsection
