@extends('layouts/layoutMaster')

@section('title', 'CRM - Product Applications')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Product Applications Lifecycle</h4>
    <p class="text-muted mb-0">Track Demat opening, Mutual Funds SIP, PMS & Insurance applications</p>
  </div>
  <div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAppModal"><i class="ri-file-add-line me-1"></i> New Application</button>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- APPLICATIONS TABLE -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Application #</th>
          <th>Client Name</th>
          <th>Product</th>
          <th>Investment Amount</th>
          <th>Assigned RM</th>
          <th>Status</th>
          <th>Application Date</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($applications as $app)
        <tr>
          <td class="fw-bold"><a href="{{ route('crm.applications.show', $app->id) }}">{{ $app->application_number }}</a></td>
          <td><a href="{{ route('crm.clients.show', $app->client_id) }}" class="fw-semibold text-body">{{ $app->client->name ?? 'N/A' }}</a></td>
          <td><span class="badge bg-label-info">{{ $app->product->name ?? 'N/A' }}</span></td>
          <td class="fw-bold text-success">₹{{ number_format($app->amount) }}</td>
          <td>{{ $app->rm->name ?? 'Unassigned' }}</td>
          <td>
            @if($app->status == 'Completed' || $app->status == 'Approved')
            <span class="badge bg-label-success">{{ $app->status }}</span>
            @else
            <span class="badge bg-label-warning">{{ $app->status }}</span>
            @endif
          </td>
          <td>{{ \Carbon\Carbon::parse($app->application_date)->format('d M, Y') }}</td>
          <td>
            <a href="{{ route('crm.applications.show', $app->id) }}" class="btn btn-sm btn-outline-primary"><i class="ri-eye-line me-1"></i> Details</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="8" class="text-center py-4 text-muted">No applications submitted.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $applications->links() }}</div>
</div>

<!-- ADD APPLICATION MODAL -->
<div class="modal fade" id="addAppModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="{{ route('crm.applications.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Submit New Product Application</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Select Client *</label>
              <select name="client_id" class="form-select" required>
                <option value="">Select Client...</option>
                @foreach($clients as $cl)
                <option value="{{ $cl->id }}">{{ $cl->name }} ({{ $cl->client_code }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Select Financial Product *</label>
              <select name="product_id" class="form-select" required>
                <option value="">Select Product...</option>
                @foreach($products as $prod)
                <option value="{{ $prod->id }}">{{ $prod->name }} ({{ $prod->category }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Investment / Premium Amount (₹) *</label>
              <input type="number" name="amount" class="form-control" required placeholder="50000">
            </div>
            <div class="col-md-6">
              <label class="form-label">External Reference Number</label>
              <input type="text" name="reference_number" class="form-control" placeholder="ANG-REF-998811">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Submit Application</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
