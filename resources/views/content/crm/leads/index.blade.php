@extends('layouts/layoutMaster')

@section('title', 'CRM - Lead Management')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Lead Management</h4>
    <p class="text-muted mb-0">Track, manage, and convert leads into financial clients</p>
  </div>
  <div>
    <button class="btn btn-outline-secondary me-2" data-bs-toggle="modal" data-bs-target="#bulkAssignModal"><i class="ri-user-shared-line me-1"></i> Bulk Assign</button>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLeadModal"><i class="ri-add-line me-1"></i> Add New Lead</button>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible mb-4" role="alert">
  {{ session('error') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- SEARCH & FILTERS -->
<div class="card mb-4">
  <div class="card-body">
    <form method="GET" action="{{ route('crm.leads.index') }}">
      <div class="row g-3">
        <div class="col-md-3">
          <input type="text" name="search" class="form-control" placeholder="Search Name, Mobile, Email, ID..." value="{{ request('search') }}">
        </div>
        <div class="col-md-2">
          <select name="status" class="form-select">
            <option value="">All Statuses</option>
            @foreach(['New', 'Contacted', 'Interested', 'Follow-up', 'Meeting', 'Application', 'Converted', 'Not Interested', 'Lost', 'Duplicate'] as $st)
            <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <select name="source" class="form-select">
            <option value="">All Sources</option>
            @foreach(['Website', 'WhatsApp', 'Facebook', 'Instagram', 'Google', 'Referral', 'Existing Client', 'Partner', 'Campaign', 'Walk-in', 'Calling', 'Other'] as $src)
            <option value="{{ $src }}" {{ request('source') == $src ? 'selected' : '' }}>{{ $src }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <select name="priority" class="form-select">
            <option value="">All Priorities</option>
            @foreach(['Low', 'Medium', 'High', 'Urgent'] as $pr)
            <option value="{{ $pr }}" {{ request('priority') == $pr ? 'selected' : '' }}>{{ $pr }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-primary w-100"><i class="ri-search-line me-1"></i> Filter</button>
          <a href="{{ route('crm.leads.index') }}" class="btn btn-outline-secondary"><i class="ri-refresh-line"></i></a>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- LEADS TABLE -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Lead ID</th>
          <th>Lead Name</th>
          <th>Mobile & Email</th>
          <th>Product</th>
          <th>Source</th>
          <th>Assigned RM</th>
          <th>Priority</th>
          <th>Status</th>
          <th>Next Followup</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($leads as $lead)
        <tr>
          <td><a href="{{ route('crm.leads.show', $lead->id) }}" class="fw-bold">{{ $lead->lead_number }}</a></td>
          <td>
            <a href="{{ route('crm.leads.show', $lead->id) }}" class="fw-semibold text-body">{{ $lead->name }}</a>
            @if($lead->city)<div class="small text-muted"><i class="ri-map-pin-line"></i> {{ $lead->city }}</div>@endif
          </td>
          <td>
            <div>{{ $lead->mobile }}</div>
            @if($lead->email)<div class="small text-muted">{{ $lead->email }}</div>@endif
          </td>
          <td><span class="badge bg-label-info">{{ $lead->product->name ?? 'General' }}</span></td>
          <td><span class="badge bg-label-secondary">{{ $lead->source }}</span></td>
          <td>{{ $lead->assignedUser->name ?? 'Unassigned' }}</td>
          <td>
            @if($lead->priority == 'Urgent' || $lead->priority == 'High')
            <span class="badge bg-label-danger">{{ $lead->priority }}</span>
            @else
            <span class="badge bg-label-primary">{{ $lead->priority }}</span>
            @endif
          </td>
          <td><span class="badge bg-label-primary">{{ $lead->status }}</span></td>
          <td>
            @if($lead->next_followup_date)
            <small class="text-dark">{{ \Carbon\Carbon::parse($lead->next_followup_date)->format('d M, Y g:i A') }}</small>
            @else
            <small class="text-muted">Not Set</small>
            @endif
          </td>
          <td class="text-center">
            <div class="dropdown">
              <button class="btn btn-sm btn-icon btn-outline-secondary dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ri-more-2-fill"></i></button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-menu-item dropdown-item" href="{{ route('crm.leads.show', $lead->id) }}"><i class="ri-eye-line me-2"></i> View Profile</a></li>
                <li><a class="dropdown-menu-item dropdown-item" href="javascript:;" data-bs-toggle="modal" data-bs-target="#convertModal{{ $lead->id }}"><i class="ri-user-shared-line me-2 text-success"></i> Convert Lead</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                  <form action="{{ route('crm.leads.destroy', $lead->id) }}" method="POST" onsubmit="return confirm('Delete this lead?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="dropdown-item text-danger"><i class="ri-delete-bin-line me-2"></i> Delete</button>
                  </form>
                </li>
              </ul>
            </div>
          </td>
        </tr>

        <!-- CONVERT MODAL -->
        <div class="modal fade" id="convertModal{{ $lead->id }}" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog">
            <div class="modal-content">
              <form action="{{ route('crm.leads.convert', $lead->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                  <h5 class="modal-title">Convert Lead: {{ $lead->name }}</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                  <p>Convert <strong>#{{ $lead->lead_number }}</strong> into a Qualified Prospect or Active Client.</p>
                  <div class="mb-3">
                    <label class="form-label">Conversion Target</label>
                    <select name="convert_type" class="form-select">
                      <option value="prospect">Convert to Qualified Prospect</option>
                      <option value="client">Convert directly to Client (Create Demat / Client Account)</option>
                    </select>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                  <button type="submit" class="btn btn-success">Confirm Conversion</button>
                </div>
              </form>
            </div>
          </div>
        </div>
        @empty
        <tr>
          <td colspan="10" class="text-center py-4 text-muted">No leads found matching criteria.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">
    {{ $leads->links() }}
  </div>
</div>

<!-- ADD LEAD MODAL -->
<div class="modal fade" id="addLeadModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="{{ route('crm.leads.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Add New Financial Lead</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Full Name <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" required placeholder="e.g. Ramesh Kumar">
            </div>
            <div class="col-md-6">
              <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
              <input type="text" name="mobile" class="form-control" required placeholder="+91 9876543210">
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address</label>
              <input type="email" name="email" class="form-control" placeholder="client@example.com">
            </div>
            <div class="col-md-6">
              <label class="form-label">City / Location</label>
              <input type="text" name="city" class="form-control" placeholder="e.g. Mumbai">
            </div>
            <div class="col-md-6">
              <label class="form-label">Interested Product</label>
              <select name="product_id" class="form-select">
                <option value="">Select Product...</option>
                @foreach($products as $prod)
                <option value="{{ $prod->id }}">{{ $prod->name }} ({{ $prod->category }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Lead Source</label>
              <select name="source" class="form-select">
                @foreach(['Website', 'WhatsApp', 'Facebook', 'Instagram', 'Google', 'Referral', 'Existing Client', 'Partner', 'Campaign', 'Walk-in', 'Calling', 'Other'] as $src)
                <option value="{{ $src }}">{{ $src }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Investment Capacity (₹)</label>
              <input type="number" name="investment_capacity" class="form-control" placeholder="100000">
            </div>
            <div class="col-md-6">
              <label class="form-label">Assign Relationship Manager</label>
              <select name="assigned_to" class="form-select">
                <option value="">Unassigned</option>
                @foreach($users as $usr)
                <option value="{{ $usr->id }}">{{ $usr->name }} ({{ $usr->role }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Partner / Sub-broker</label>
              <select name="partner_id" class="form-select">
                <option value="">Direct Lead (No Partner)</option>
                @foreach($partners as $pt)
                <option value="{{ $pt->id }}">{{ $pt->name }} ({{ $pt->partner_code }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Priority</label>
              <select name="priority" class="form-select">
                <option value="Low">Low</option>
                <option value="Medium" selected>Medium</option>
                <option value="High">High</option>
                <option value="Urgent">Urgent</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Remarks / Requirement</label>
              <textarea name="remarks" class="form-control" rows="2" placeholder="Details about client requirements..."></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Lead</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
