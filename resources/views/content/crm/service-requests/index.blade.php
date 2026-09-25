@extends('layouts/layoutMaster')

@section('title', 'CRM - Service Requests & Support')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Service Requests & Helpdesk Tickets</h4>
    <p class="text-muted mb-0">Manage F&O activation, Bank account updates, nominee changes & client queries</p>
  </div>
  <div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTicketModal"><i class="ri-customer-service-2-line me-1"></i> New Support Ticket</button>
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
          <th>Ticket #</th>
          <th>Client Name</th>
          <th>Category</th>
          <th>Subject</th>
          <th>Priority</th>
          <th>Assigned Agent</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($serviceRequests as $sr)
        <tr>
          <td class="fw-bold">{{ $sr->ticket_number }}</td>
          <td><a href="{{ route('crm.clients.show', $sr->client_id) }}">{{ $sr->client->name ?? 'N/A' }}</a></td>
          <td><span class="badge bg-label-secondary">{{ $sr->category }}</span></td>
          <td class="fw-semibold">{{ $sr->subject }}</td>
          <td><span class="badge bg-label-danger">{{ $sr->priority }}</span></td>
          <td>{{ $sr->assignedUser->name ?? 'Unassigned' }}</td>
          <td><span class="badge bg-label-primary">{{ $sr->status }}</span></td>
          <td>
            @if($sr->status != 'Resolved')
            <form action="{{ route('crm.service-requests.update-status', $sr->id) }}" method="POST" class="d-inline">
              @csrf
              <input type="hidden" name="status" value="Resolved">
              <button type="submit" class="btn btn-sm btn-success"><i class="ri-check-line me-1"></i> Resolve</button>
            </form>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="8" class="text-center py-4 text-muted">No support tickets found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $serviceRequests->links() }}</div>
</div>

<!-- ADD TICKET MODAL -->
<div class="modal fade" id="addTicketModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('crm.service-requests.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Create Support / Service Request</h5>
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
            <label class="form-label">Category *</label>
            <select name="category" class="form-select" required>
              @foreach(['Account Issue', 'KYC Issue', 'Transaction Issue', 'Statement Request', 'Profile Update', 'Bank Update', 'Nominee Update', 'Technical Issue', 'General Query', 'Other'] as $cat)
              <option value="{{ $cat }}">{{ $cat }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Subject *</label>
            <input type="text" name="subject" class="form-control" required placeholder="e.g. F&O Segment Activation Request">
          </div>
          <div class="mb-3">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-select">
              <option value="Low">Low</option>
              <option value="Medium" selected>Medium</option>
              <option value="High">High</option>
              <option value="Urgent">Urgent</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3" placeholder="Issue details..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Create Ticket</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
