@extends('layouts/layoutMaster')

@section('title', 'CRM - Lead Profile: ' . $lead->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Lead Profile: {{ $lead->name }}</h4>
    <p class="text-muted mb-0">Lead #{{ $lead->lead_number }} | Status: <span class="badge bg-label-primary">{{ $lead->status }}</span></p>
  </div>
  <div>
    <a href="{{ route('crm.leads.index') }}" class="btn btn-outline-secondary me-2"><i class="ri-arrow-left-line me-1"></i> Back to Leads</a>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#convertLeadModal"><i class="ri-user-shared-line me-1"></i> Convert Lead</button>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="row g-4">
  <!-- LEFT COLUMN: Lead Information Card -->
  <div class="col-xl-4 col-lg-5">
    <div class="card mb-4">
      <div class="card-body text-center">
        <div class="avatar avatar-xl mx-auto mb-3">
          <span class="avatar-initial rounded-circle bg-label-primary fs-3"><i class="ri-user-line"></i></span>
        </div>
        <h5 class="mb-1">{{ $lead->name }}</h5>
        <span class="badge bg-label-secondary mb-3">{{ $lead->product->name ?? 'Financial Lead' }}</span>

        <div class="d-flex justify-content-around text-center border-top border-bottom py-3 mb-3">
          <div>
            <h6 class="mb-0">₹{{ number_format($lead->investment_capacity) }}</h6>
            <small class="text-muted">Capacity</small>
          </div>
          <div>
            <h6 class="mb-0">{{ $lead->priority }}</h6>
            <small class="text-muted">Priority</small>
          </div>
          <div>
            <h6 class="mb-0">{{ $lead->source }}</h6>
            <small class="text-muted">Source</small>
          </div>
        </div>

        <div class="text-start">
          <p class="mb-2"><i class="ri-phone-line text-primary me-2"></i><strong>Mobile:</strong> {{ $lead->mobile }}</p>
          <p class="mb-2"><i class="ri-mail-line text-primary me-2"></i><strong>Email:</strong> {{ $lead->email ?? 'N/A' }}</p>
          <p class="mb-2"><i class="ri-map-pin-line text-primary me-2"></i><strong>Location:</strong> {{ $lead->city ?? 'N/A' }}, {{ $lead->state ?? 'N/A' }}</p>
          <p class="mb-2"><i class="ri-user-follow-line text-primary me-2"></i><strong>Assigned RM:</strong> {{ $lead->assignedUser->name ?? 'Unassigned' }}</p>
          <p class="mb-0"><i class="ri-building-line text-primary me-2"></i><strong>Partner:</strong> {{ $lead->partner->name ?? 'Direct' }}</p>
        </div>
      </div>
    </div>

    <!-- SCHEDULE FOLLOWUP CARD -->
    <div class="card">
      <div class="card-header"><h5 class="mb-0"><i class="ri-calendar-event-line me-2"></i>Schedule Follow-up</h5></div>
      <div class="card-body">
        <form action="{{ route('crm.activities.store') }}" method="POST">
          @csrf
          <input type="hidden" name="lead_id" value="{{ $lead->id }}">
          <div class="mb-3">
            <label class="form-label">Activity Type</label>
            <select name="activity_type" class="form-select">
              <option value="Call">Call</option>
              <option value="WhatsApp">WhatsApp Message</option>
              <option value="Meeting">Meeting</option>
              <option value="Email">Email</option>
              <option value="Demo">Demo</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Subject</label>
            <input type="text" name="subject" class="form-control" required placeholder="e.g. Discuss Demat F&O segment">
          </div>
          <div class="mb-3">
            <label class="form-label">Due Date & Time</label>
            <input type="date" name="due_date" class="form-control mb-2" required value="{{ date('Y-m-d') }}">
            <input type="time" name="due_time" class="form-control" value="11:00">
          </div>
          <button type="submit" class="btn btn-primary w-100"><i class="ri-time-line me-1"></i> Schedule Activity</button>
        </form>
      </div>
    </div>
  </div>

  <!-- RIGHT COLUMN: Activities & Timeline -->
  <div class="col-xl-8 col-lg-7">
    <!-- EDIT LEAD DETAILS FORM -->
    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Edit Lead Details</h5>
      </div>
      <div class="card-body">
        <form action="{{ route('crm.leads.update', $lead->id) }}" method="POST">
          @csrf
          @method('PUT')
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Name</label>
              <input type="text" name="name" class="form-control" value="{{ $lead->name }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Mobile</label>
              <input type="text" name="mobile" class="form-control" value="{{ $lead->mobile }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                @foreach(['New', 'Contacted', 'Interested', 'Follow-up', 'Meeting', 'Application', 'Converted', 'Not Interested', 'Lost', 'Duplicate'] as $st)
                <option value="{{ $st }}" {{ $lead->status == $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Priority</label>
              <select name="priority" class="form-select">
                @foreach(['Low', 'Medium', 'High', 'Urgent'] as $pr)
                <option value="{{ $pr }}" {{ $lead->priority == $pr ? 'selected' : '' }}>{{ $pr }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Remarks</label>
              <textarea name="remarks" class="form-control" rows="2">{{ $lead->remarks }}</textarea>
            </div>
            <div class="col-12 text-end">
              <button type="submit" class="btn btn-primary">Update Lead Info</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- ACTIVITIES & FOLLOW-UP TIMELINE -->
    <div class="card mb-4">
      <div class="card-header"><h5 class="mb-0">Activities & Follow-ups</h5></div>
      <div class="card-body">
        @forelse($lead->activities as $act)
        <div class="border-start border-2 border-primary ps-3 mb-3">
          <div class="d-flex justify-content-between align-items-center">
            <span class="badge bg-label-info">{{ $act->activity_type }}</span>
            <small class="text-muted">{{ \Carbon\Carbon::parse($act->due_date)->format('d M, Y') }} {{ $act->due_time }}</small>
          </div>
          <h6 class="mb-1 mt-1">{{ $act->subject }}</h6>
          <p class="mb-1 text-muted small">{{ $act->description }}</p>
          <div class="small">Status: <span class="badge bg-label-secondary">{{ $act->status }}</span></div>
        </div>
        @empty
        <div class="text-center py-3 text-muted">No activity history for this lead.</div>
        @endforelse
      </div>
    </div>
  </div>
</div>

<!-- CONVERT MODAL -->
<div class="modal fade" id="convertLeadModal" tabindex="-1" aria-hidden="true">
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
@endsection
