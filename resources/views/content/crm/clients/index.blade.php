@extends('layouts/layoutMaster')

@section('title', 'CRM - Client 360° Management')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Financial Clients (360°)</h4>
    <p class="text-muted mb-0">Complete customer history, Demat/Trading accounts, AUM & Portfolios</p>
  </div>
  <div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addClientModal"><i class="ri-user-add-line me-1"></i> Add New Client</button>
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
    <form method="GET" action="{{ route('crm.clients.index') }}">
      <div class="row g-3">
        <div class="col-md-4">
          <input type="text" name="search" class="form-control" placeholder="Search Client Code, Name, PAN, Mobile..." value="{{ request('search') }}">
        </div>
        <div class="col-md-2">
          <select name="status" class="form-select">
            <option value="">All Statuses</option>
            @foreach(['Active', 'Inactive', 'Dormant', 'Closed'] as $st)
            <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <select name="kyc_status" class="form-select">
            <option value="">All KYC Status</option>
            @foreach(['Pending', 'Submitted', 'Verified', 'Rejected'] as $kyc)
            <option value="{{ $kyc }}" {{ request('kyc_status') == $kyc ? 'selected' : '' }}>{{ $kyc }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <select name="rm_id" class="form-select">
            <option value="">All RMs</option>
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

<!-- CLIENTS TABLE -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Client ID</th>
          <th>Client Name</th>
          <th>Trading / Demat Code</th>
          <th>Mobile & PAN</th>
          <th>Assigned RM</th>
          <th>Total AUM</th>
          <th>KYC Status</th>
          <th>Status</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($clients as $client)
        <tr>
          <td><a href="{{ route('crm.clients.show', $client->id) }}" class="fw-bold text-primary">{{ $client->client_code }}</a></td>
          <td>
            <a href="{{ route('crm.clients.show', $client->id) }}" class="fw-semibold text-body">{{ $client->name }}</a>
            @if($client->city)<div class="small text-muted"><i class="ri-map-pin-line"></i> {{ $client->city }}</div>@endif
          </td>
          <td>
            @if($client->trading_client_code)
            <span class="badge bg-label-info">{{ $client->trading_client_code }}</span>
            @else
            <span class="badge bg-label-secondary">Pending Activation</span>
            @endif
          </td>
          <td>
            <div>{{ $client->mobile }}</div>
            @if($client->pan)<div class="small text-muted">PAN: {{ $client->pan }}</div>@endif
          </td>
          <td>{{ $client->rm->name ?? 'Unassigned' }}</td>
          <td class="fw-bold text-success">₹{{ number_format($client->total_aum) }}</td>
          <td>
            @if($client->kyc_status == 'Verified')
            <span class="badge bg-label-success"><i class="ri-checkbox-circle-line me-1"></i> Verified</span>
            @else
            <span class="badge bg-label-warning">{{ $client->kyc_status }}</span>
            @endif
          </td>
          <td><span class="badge bg-label-primary">{{ $client->status }}</span></td>
          <td class="text-center">
            <a href="{{ route('crm.clients.show', $client->id) }}" class="btn btn-sm btn-outline-primary"><i class="ri-eye-line me-1"></i> 360° View</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="9" class="text-center py-4 text-muted">No client records found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $clients->links() }}</div>
</div>

<!-- ADD CLIENT MODAL -->
<div class="modal fade" id="addClientModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="{{ route('crm.clients.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Create New Financial Client Profile</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Client Name *</label>
              <input type="text" name="name" class="form-control" required placeholder="e.g. Vikram Sharma">
            </div>
            <div class="col-md-6">
              <label class="form-label">Mobile *</label>
              <input type="text" name="mobile" class="form-control" required placeholder="+91 9876543210">
            </div>
            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" placeholder="client@domain.com">
            </div>
            <div class="col-md-6">
              <label class="form-label">PAN Number</label>
              <input type="text" name="pan" class="form-control text-uppercase" placeholder="ABCDE1234F">
            </div>
            <div class="col-md-6">
              <label class="form-label">Angel Broking Trading Code</label>
              <input type="text" name="trading_client_code" class="form-control" placeholder="ANG-RJ88">
            </div>
            <div class="col-md-6">
              <label class="form-label">Demat Account No (DP ID)</label>
              <input type="text" name="demat_account_no" class="form-control" placeholder="1208160012345678">
            </div>
            <div class="col-md-6">
              <label class="form-label">Bank Name</label>
              <input type="text" name="bank_name" class="form-control" placeholder="HDFC Bank">
            </div>
            <div class="col-md-6">
              <label class="form-label">Bank Account No</label>
              <input type="text" name="bank_account_no" class="form-control" placeholder="50100234567890">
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
            <div class="col-md-6">
              <label class="form-label">Assign Sub-broker / Partner</label>
              <select name="partner_id" class="form-select">
                <option value="">Direct Client</option>
                @foreach($partners as $pt)
                <option value="{{ $pt->id }}">{{ $pt->name }} ({{ $pt->partner_code }})</option>
                @endforeach
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Create Client</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
