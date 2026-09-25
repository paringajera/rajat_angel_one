@extends('layouts/layoutMaster')

@section('title', 'CRM - Matsya Financial Partners')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Financial Services Partners (Sub-Brokers & APs)</h4>
    <p class="text-muted mb-0">Manage partner networks, targets, revenue sharing & commission payouts</p>
  </div>
  <div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPartnerModal"><i class="ri-user-follow-line me-1"></i> Add Partner</button>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- SEARCH & FILTERS -->
<div class="card mb-4">
  <div class="card-body">
    <form method="GET" action="{{ route('crm.partners.index') }}">
      <div class="row g-3">
        <div class="col-md-5">
          <input type="text" name="search" class="form-control" placeholder="Search Partner Code, Firm Name, Contact Person, City..." value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
          <select name="status" class="form-select">
            <option value="">All Statuses</option>
            <option value="Active" {{ request('status') == 'Active' ? 'selected' : '' }}>Active</option>
            <option value="Inactive" {{ request('status') == 'Inactive' ? 'selected' : '' }}>Inactive</option>
          </select>
        </div>
        <div class="col-md-4">
          <button type="submit" class="btn btn-primary w-100"><i class="ri-search-line me-1"></i> Filter Partners</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- PARTNERS TABLE -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Partner Code</th>
          <th>Firm / Partner Name</th>
          <th>Contact Person</th>
          <th>Location</th>
          <th>Assigned RM</th>
          <th>Target</th>
          <th>Total Revenue</th>
          <th>Total Commission</th>
          <th>Status</th>
          <th class="text-center">Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($partners as $pt)
        <tr>
          <td class="fw-bold"><a href="{{ route('crm.partners.show', $pt->id) }}">{{ $pt->partner_code }}</a></td>
          <td><a href="{{ route('crm.partners.show', $pt->id) }}" class="fw-semibold text-body">{{ $pt->name }}</a></td>
          <td>
            <div>{{ $pt->contact_person }}</div>
            <small class="text-muted">{{ $pt->mobile }}</small>
          </td>
          <td>{{ $pt->city ?? 'N/A' }}, {{ $pt->state ?? '' }}</td>
          <td>{{ $pt->rm->name ?? 'Unassigned' }}</td>
          <td class="fw-bold">₹{{ number_format($pt->target_amount) }}</td>
          <td class="text-success fw-bold">₹{{ number_format($pt->total_revenue) }}</td>
          <td class="text-primary fw-bold">₹{{ number_format($pt->total_commission) }}</td>
          <td><span class="badge bg-label-success">{{ $pt->status }}</span></td>
          <td class="text-center">
            <a href="{{ route('crm.partners.show', $pt->id) }}" class="btn btn-sm btn-outline-primary"><i class="ri-eye-line me-1"></i> View</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="10" class="text-center py-4 text-muted">No partners registered.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $partners->links() }}</div>
</div>

<!-- ADD PARTNER MODAL -->
<div class="modal fade" id="addPartnerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="{{ route('crm.partners.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Register New Financial Services Partner</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Firm / Partner Name *</label>
              <input type="text" name="name" class="form-control" required placeholder="Apex Financial Advisory">
            </div>
            <div class="col-md-6">
              <label class="form-label">Contact Person *</label>
              <input type="text" name="contact_person" class="form-control" required placeholder="Sanjay Mehta">
            </div>
            <div class="col-md-6">
              <label class="form-label">Mobile *</label>
              <input type="text" name="mobile" class="form-control" required placeholder="+91 9876543210">
            </div>
            <div class="col-md-6">
              <label class="form-label">Email *</label>
              <input type="email" name="email" class="form-control" required placeholder="partner@domain.com">
            </div>
            <div class="col-md-6">
              <label class="form-label">City</label>
              <input type="text" name="city" class="form-control" placeholder="Mumbai">
            </div>
            <div class="col-md-6">
              <label class="form-label">State</label>
              <input type="text" name="state" class="form-control" placeholder="Maharashtra">
            </div>
            <div class="col-md-6">
              <label class="form-label">Business Target (₹)</label>
              <input type="number" name="target_amount" class="form-control" placeholder="5000000">
            </div>
            <div class="col-md-6">
              <label class="form-label">Assign Relationship Manager</label>
              <select name="rm_id" class="form-select">
                <option value="">Select RM...</option>
                @foreach($rms as $rm)
                <option value="{{ $rm->id }}">{{ $rm->name }}</option>
                @endforeach
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Partner</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
