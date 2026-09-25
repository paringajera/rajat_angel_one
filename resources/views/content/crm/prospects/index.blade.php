@extends('layouts/layoutMaster')

@section('title', 'CRM - Prospect Management')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Qualified Prospects</h4>
    <p class="text-muted mb-0">Manage high-probability investment prospects and deal pipelines</p>
  </div>
  <div>
    <a href="{{ route('crm.pipeline.index') }}" class="btn btn-outline-primary me-2"><i class="ri-git-commit-line me-1"></i> Pipeline View</a>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProspectModal"><i class="ri-add-line me-1"></i> Add Prospect</button>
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
    <form method="GET" action="{{ route('crm.prospects.index') }}">
      <div class="row g-3">
        <div class="col-md-4">
          <input type="text" name="search" class="form-control" placeholder="Search Prospect Name, Mobile, ID..." value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
          <select name="pipeline_stage" class="form-select">
            <option value="">All Pipeline Stages</option>
            @foreach(['New', 'Contacted', 'Interested', 'Meeting', 'Product Discussion', 'Proposal', 'Application', 'KYC', 'Converted', 'Lost'] as $st)
            <option value="{{ $st }}" {{ request('pipeline_stage') == $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <select name="rm_id" class="form-select">
            <option value="">All Relationship Managers</option>
            @foreach($rms as $rm)
            <option value="{{ $rm->id }}" {{ request('rm_id') == $rm->id ? 'selected' : '' }}>{{ $rm->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-primary w-100"><i class="ri-search-line me-1"></i> Filter</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- PROSPECTS TABLE -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Prospect #</th>
          <th>Name</th>
          <th>Mobile & Email</th>
          <th>Product</th>
          <th>Expected Investment</th>
          <th>Pipeline Stage</th>
          <th>Risk Profile</th>
          <th>Assigned RM</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($prospects as $pr)
        <tr>
          <td class="fw-bold">{{ $pr->prospect_number }}</td>
          <td class="fw-semibold">{{ $pr->name }}</td>
          <td>
            <div>{{ $pr->mobile }}</div>
            <div class="small text-muted">{{ $pr->email ?? 'N/A' }}</div>
          </td>
          <td><span class="badge bg-label-info">{{ $pr->product->name ?? 'General' }}</span></td>
          <td class="fw-bold text-success">₹{{ number_format($pr->expected_investment) }}</td>
          <td><span class="badge bg-label-primary">{{ $pr->pipeline_stage }}</span></td>
          <td><span class="badge bg-label-secondary">{{ $pr->risk_profile }}</span></td>
          <td>{{ $pr->rm->name ?? 'Unassigned' }}</td>
          <td>
            <button class="btn btn-sm btn-icon btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editProspectModal{{ $pr->id }}"><i class="ri-edit-line"></i></button>
          </td>
        </tr>

        <!-- EDIT PROSPECT MODAL -->
        <div class="modal fade" id="editProspectModal{{ $pr->id }}" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-lg">
            <div class="modal-content">
              <form action="{{ route('crm.prospects.update', $pr->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                  <h5 class="modal-title">Edit Prospect: {{ $pr->name }}</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label">Name</label>
                      <input type="text" name="name" class="form-control" value="{{ $pr->name }}" required>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">Mobile</label>
                      <input type="text" name="mobile" class="form-control" value="{{ $pr->mobile }}" required>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">Pipeline Stage</label>
                      <select name="pipeline_stage" class="form-select">
                        @foreach(['New', 'Contacted', 'Interested', 'Meeting', 'Product Discussion', 'Proposal', 'Application', 'KYC', 'Converted', 'Lost'] as $st)
                        <option value="{{ $st }}" {{ $pr->pipeline_stage == $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">Expected Investment (₹)</label>
                      <input type="number" name="expected_investment" class="form-control" value="{{ $pr->expected_investment }}">
                    </div>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                  <button type="submit" class="btn btn-primary">Update Prospect</button>
                </div>
              </form>
            </div>
          </div>
        </div>
        @empty
        <tr><td colspan="9" class="text-center py-4 text-muted">No prospects found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $prospects->links() }}</div>
</div>

<!-- ADD PROSPECT MODAL -->
<div class="modal fade" id="addProspectModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="{{ route('crm.prospects.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Add New Qualified Prospect</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Prospect Name *</label>
              <input type="text" name="name" class="form-control" required placeholder="Full Name">
            </div>
            <div class="col-md-6">
              <label class="form-label">Mobile *</label>
              <input type="text" name="mobile" class="form-control" required placeholder="+91 9876543210">
            </div>
            <div class="col-md-6">
              <label class="form-label">Product Interest</label>
              <select name="product_id" class="form-select">
                <option value="">Select Product...</option>
                @foreach($products as $prod)
                <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Expected Investment (₹)</label>
              <input type="number" name="expected_investment" class="form-control" placeholder="500000">
            </div>
            <div class="col-md-6">
              <label class="form-label">Pipeline Stage</label>
              <select name="pipeline_stage" class="form-select">
                @foreach(['New', 'Contacted', 'Interested', 'Meeting', 'Product Discussion', 'Proposal', 'Application', 'KYC', 'Converted', 'Lost'] as $st)
                <option value="{{ $st }}">{{ $st }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Assign RM</label>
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
          <button type="submit" class="btn btn-primary">Save Prospect</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
