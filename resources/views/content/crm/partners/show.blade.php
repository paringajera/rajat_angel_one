@extends('layouts/layoutMaster')

@section('title', 'Partner Profile: ' . $partner->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Partner Profile: {{ $partner->name }}</h4>
    <p class="text-muted mb-0">Code: <strong>{{ $partner->partner_code }}</strong> | Contact: {{ $partner->contact_person }} ({{ $partner->mobile }})</p>
  </div>
  <div>
    <a href="{{ route('crm.partners.index') }}" class="btn btn-outline-secondary me-2"><i class="ri-arrow-left-line me-1"></i> Back to Partners</a>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-3">
    <div class="card text-center p-3">
      <h5 class="mb-0">{{ $partner->leads->count() }}</h5>
      <small class="text-muted">Leads Referred</small>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card text-center p-3">
      <h5 class="mb-0">{{ $partner->clients->count() }}</h5>
      <small class="text-muted">Total Clients</small>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card text-center p-3">
      <h5 class="mb-0 text-success">₹{{ number_format($partner->total_revenue) }}</h5>
      <small class="text-muted">Total Business Revenue</small>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card text-center p-3">
      <h5 class="mb-0 text-primary">₹{{ number_format($partner->total_commission) }}</h5>
      <small class="text-muted">Commission Earned</small>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Clients Referred -->
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header"><h5 class="mb-0">Referred Clients</h5></div>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr><th>Client ID</th><th>Name</th><th>Mobile</th><th>Status</th></tr>
          </thead>
          <tbody>
            @forelse($partner->clients as $cl)
            <tr>
              <td><a href="{{ route('crm.clients.show', $cl->id) }}">{{ $cl->client_code }}</a></td>
              <td>{{ $cl->name }}</td>
              <td>{{ $cl->mobile }}</td>
              <td><span class="badge bg-label-success">{{ $cl->status }}</span></td>
            </tr>
            @empty
            <tr><td colspan="4" class="text-center py-3 text-muted">No clients referred yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Commission History -->
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header"><h5 class="mb-0">Commission Settlement History</h5></div>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr><th>Client</th><th>Commission Amount</th><th>Status</th></tr>
          </thead>
          <tbody>
            @forelse($partner->commissions as $cm)
            <tr>
              <td>{{ $cm->client->name ?? 'N/A' }}</td>
              <td class="fw-bold text-success">₹{{ number_format($cm->commission_amount) }}</td>
              <td><span class="badge bg-label-primary">{{ $cm->status }}</span></td>
            </tr>
            @empty
            <tr><td colspan="3" class="text-center py-3 text-muted">No commission records.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
