@extends('layouts/layoutMaster')

@section('title', 'CRM - Client Portfolios & AUM')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Client Portfolios & AUM Management</h4>
    <p class="text-muted mb-0">Track client asset allocations, total AUM, invested capital and P&L</p>
  </div>
  <div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPfModal"><i class="ri-add-line me-1"></i> Add Portfolio Holding</button>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- AUM & PORTFOLIO SUMMARY CARDS -->
<div class="row g-4 mb-4">
  <div class="col-md-3">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 text-primary">₹{{ number_format($totalAum) }}</h4>
      <small class="text-muted">Total AUM Contribution</small>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card p-3 text-center border">
      <h4 class="mb-0">₹{{ number_format($totalInvested) }}</h4>
      <small class="text-muted">Total Invested Value</small>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 text-info">₹{{ number_format($totalCurrentValue) }}</h4>
      <small class="text-muted">Total Current Value</small>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 {{ $totalPnl >= 0 ? 'text-success' : 'text-danger' }}">
        {{ $totalPnl >= 0 ? '+' : '' }}₹{{ number_format($totalPnl) }}
      </h4>
      <small class="text-muted">Total Portfolio P&L</small>
    </div>
  </div>
</div>

<!-- PORTFOLIO TABLE -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Client Name</th>
          <th>Asset Holding</th>
          <th>Asset Category</th>
          <th>Invested Value</th>
          <th>Current Value</th>
          <th>Profit / Loss</th>
          <th>AUM Contribution</th>
        </tr>
      </thead>
      <tbody>
        @forelse($portfolios as $pf)
        <tr>
          <td class="fw-bold"><a href="{{ route('crm.clients.show', $pf->client_id) }}">{{ $pf->client->name ?? 'N/A' }}</a></td>
          <td>{{ $pf->asset_name }}</td>
          <td><span class="badge bg-label-info">{{ $pf->asset_category }}</span></td>
          <td>₹{{ number_format($pf->invested_value) }}</td>
          <td class="fw-bold">₹{{ number_format($pf->current_value) }}</td>
          <td class="{{ $pf->profit_loss >= 0 ? 'text-success' : 'text-danger' }} fw-bold">
            {{ $pf->profit_loss >= 0 ? '+' : '' }}₹{{ number_format($pf->profit_loss) }}
          </td>
          <td class="fw-bold text-primary">₹{{ number_format($pf->aum_contribution) }}</td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center py-4 text-muted">No portfolio holdings tracked yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $portfolios->links() }}</div>
</div>

<!-- ADD PORTFOLIO MODAL -->
<div class="modal fade" id="addPfModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('crm.portfolio.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Add Client Portfolio Holding</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Client *</label>
            <select name="client_id" class="form-select" required>
              <option value="">Select Client...</option>
              @foreach($clients as $cl)
              <option value="{{ $cl->id }}">{{ $cl->name }} ({{ $cl->client_code }})</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Asset Name *</label>
            <input type="text" name="asset_name" class="form-control" required placeholder="e.g. Angel One Equity Portfolio">
          </div>
          <div class="mb-3">
            <label class="form-label">Asset Category *</label>
            <select name="asset_category" class="form-select" required>
              @foreach(['Equity', 'Mutual Funds', 'Bonds', 'ETFs', 'IPO', 'Other'] as $ac)
              <option value="{{ $ac }}">{{ $ac }}</option>
              @endforeach
            </select>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">Invested Value (₹) *</label>
              <input type="number" name="invested_value" class="form-control" required placeholder="100000">
            </div>
            <div class="col-md-6">
              <label class="form-label">Current Valuation (₹) *</label>
              <input type="number" name="current_value" class="form-control" required placeholder="125000">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Holding</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
