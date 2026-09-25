@extends('layouts/layoutMaster')

@section('title', 'CRM - Activities & Follow-ups')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Activities & Follow-up Scheduler</h4>
    <p class="text-muted mb-0">Calls, meetings, WhatsApp reminders and client follow-up tasks</p>
  </div>
  <div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addActivityModal"><i class="ri-calendar-event-line me-1"></i> Schedule Activity</button>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- NAV TABS FOR ACTIVITY STATUS -->
<div class="card mb-4">
  <div class="card-header border-bottom">
    <ul class="nav nav-pills">
      <li class="nav-item">
        <a class="nav-link {{ $tab == 'today' ? 'active' : '' }}" href="{{ route('crm.activities.index', ['tab' => 'today']) }}"><i class="ri-today-line me-1"></i> Today's Follow-ups</a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ $tab == 'upcoming' ? 'active' : '' }}" href="{{ route('crm.activities.index', ['tab' => 'upcoming']) }}"><i class="ri-calendar-todo-line me-1"></i> Upcoming</a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ $tab == 'overdue' ? 'active' : '' }}" href="{{ route('crm.activities.index', ['tab' => 'overdue']) }}"><i class="ri-error-warning-line me-1"></i> Overdue</a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ $tab == 'completed' ? 'active' : '' }}" href="{{ route('crm.activities.index', ['tab' => 'completed']) }}"><i class="ri-checkbox-circle-line me-1"></i> Completed</a>
      </li>
    </ul>
  </div>

  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Type</th>
          <th>Subject</th>
          <th>Related Record</th>
          <th>Assigned RM</th>
          <th>Due Date & Time</th>
          <th>Priority</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($activities as $act)
        <tr>
          <td><span class="badge bg-label-info">{{ $act->activity_type }}</span></td>
          <td class="fw-semibold">{{ $act->subject }}</td>
          <td>
            @if($act->lead)
            <a href="{{ route('crm.leads.show', $act->lead_id) }}">Lead: {{ $act->lead->name }}</a>
            @elseif($act->client)
            <a href="{{ route('crm.clients.show', $act->client_id) }}">Client: {{ $act->client->name }}</a>
            @else
            <span class="text-muted">General</span>
            @endif
          </td>
          <td>{{ $act->assignedUser->name ?? 'Unassigned' }}</td>
          <td>{{ \Carbon\Carbon::parse($act->due_date)->format('d M, Y') }} {{ $act->due_time }}</td>
          <td>
            @if($act->priority == 'Urgent' || $act->priority == 'High')
            <span class="badge bg-label-danger">{{ $act->priority }}</span>
            @else
            <span class="badge bg-label-primary">{{ $act->priority }}</span>
            @endif
          </td>
          <td><span class="badge bg-label-secondary">{{ $act->status }}</span></td>
          <td>
            @if($act->status != 'Completed')
            <form action="{{ route('crm.activities.update-status', $act->id) }}" method="POST" class="d-inline">
              @csrf
              <input type="hidden" name="status" value="Completed">
              <button type="submit" class="btn btn-sm btn-success"><i class="ri-check-line me-1"></i> Mark Done</button>
            </form>
            @else
            <span class="text-success"><i class="ri-checkbox-circle-fill me-1"></i> Completed</span>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="8" class="text-center py-4 text-muted">No activities in this view.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $activities->links() }}</div>
</div>

<!-- ADD ACTIVITY MODAL -->
<div class="modal fade" id="addActivityModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('crm.activities.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Schedule Follow-up Activity</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Activity Type *</label>
            <select name="activity_type" class="form-select" required>
              <option value="Call">Call</option>
              <option value="WhatsApp">WhatsApp Message</option>
              <option value="Meeting">Meeting</option>
              <option value="Email">Email</option>
              <option value="Demo">Demo</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Subject *</label>
            <input type="text" name="subject" class="form-control" required placeholder="e.g. Discuss Mutual Fund SIP">
          </div>
          <div class="mb-3">
            <label class="form-label">Related Lead</label>
            <select name="lead_id" class="form-select">
              <option value="">None / Direct</option>
              @foreach($leads as $ld)
              <option value="{{ $ld->id }}">{{ $ld->name }} ({{ $ld->mobile }})</option>
              @endforeach
            </select>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">Due Date *</label>
              <input type="date" name="due_date" class="form-control" required value="{{ date('Y-m-d') }}">
            </div>
            <div class="col-md-6">
              <label class="form-label">Due Time</label>
              <input type="time" name="due_time" class="form-control" value="11:00">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Assign To</label>
            <select name="assigned_to" class="form-select">
              @foreach($users as $usr)
              <option value="{{ $usr->id }}">{{ $usr->name }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Schedule Activity</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
