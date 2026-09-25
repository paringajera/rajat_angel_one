@extends('layouts/layoutMaster')

@section('title', 'CRM - Marketing Campaigns')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Marketing & Acquisition Campaigns</h4>
    <p class="text-muted mb-0">Track digital marketing, referral drives and social lead generation</p>
  </div>
  <div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCampModal"><i class="ri-add-line me-1"></i> New Campaign</button>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Campaign Name</th>
          <th>Type</th>
          <th>Budget</th>
          <th>Target Leads</th>
          <th>Leads Generated</th>
          <th>Status</th>
          <th>Dates</th>
        </tr>
      </thead>
      <tbody>
        @forelse($campaigns as $cmp)
        <tr>
          <td class="fw-bold text-primary">{{ $cmp->name }}</td>
          <td><span class="badge bg-label-info">{{ $cmp->type }}</span></td>
          <td class="fw-semibold">₹{{ number_format($cmp->budget) }}</td>
          <td>{{ $cmp->target_leads }}</td>
          <td class="fw-bold text-success">{{ $cmp->leads_count }}</td>
          <td><span class="badge bg-label-success">{{ $cmp->status }}</span></td>
          <td>{{ $cmp->start_date ? \Carbon\Carbon::parse($cmp->start_date)->format('d M, Y') : 'N/A' }}</td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center py-4 text-muted">No marketing campaigns configured.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $campaigns->links() }}</div>
</div>

<!-- ADD CAMPAIGN MODAL -->
<div class="modal fade" id="addCampModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('crm.campaigns.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Create Marketing Campaign</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Campaign Name *</label>
            <input type="text" name="name" class="form-control" required placeholder="e.g. Diwali Angel One Drive">
          </div>
          <div class="mb-3">
            <label class="form-label">Campaign Type *</label>
            <select name="type" class="form-select" required>
              @foreach(['Digital', 'Referral', 'Social Media', 'Email', 'WhatsApp', 'Event'] as $ct)
              <option value="{{ $ct }}">{{ $ct }}</option>
              @endforeach
            </select>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">Budget (₹)</label>
              <input type="number" name="budget" class="form-control" placeholder="50000">
            </div>
            <div class="col-md-6">
              <label class="form-label">Target Leads</label>
              <input type="number" name="target_leads" class="form-control" placeholder="200">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Campaign</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
