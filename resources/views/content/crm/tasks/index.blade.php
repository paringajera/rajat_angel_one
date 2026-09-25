@extends('layouts/layoutMaster')

@section('title', 'CRM - Task Management')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Task Management</h4>
    <p class="text-muted mb-0">My tasks, team tasks, today's focus & operational todo items</p>
  </div>
  <div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTaskModal"><i class="ri-add-line me-1"></i> Add Task</button>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="card mb-4">
  <div class="card-header border-bottom">
    <ul class="nav nav-pills">
      <li class="nav-item"><a class="nav-link {{ $view == 'all' ? 'active' : '' }}" href="{{ route('crm.tasks.index', ['view' => 'all']) }}">All Tasks</a></li>
      <li class="nav-item"><a class="nav-link {{ $view == 'my' ? 'active' : '' }}" href="{{ route('crm.tasks.index', ['view' => 'my']) }}">My Tasks</a></li>
      <li class="nav-item"><a class="nav-link {{ $view == 'today' ? 'active' : '' }}" href="{{ route('crm.tasks.index', ['view' => 'today']) }}">Today's Tasks</a></li>
      <li class="nav-item"><a class="nav-link {{ $view == 'upcoming' ? 'active' : '' }}" href="{{ route('crm.tasks.index', ['view' => 'upcoming']) }}">Upcoming</a></li>
      <li class="nav-item"><a class="nav-link {{ $view == 'overdue' ? 'active' : '' }}" href="{{ route('crm.tasks.index', ['view' => 'overdue']) }}">Overdue</a></li>
      <li class="nav-item"><a class="nav-link {{ $view == 'completed' ? 'active' : '' }}" href="{{ route('crm.tasks.index', ['view' => 'completed']) }}">Completed</a></li>
    </ul>
  </div>

  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Task Title</th>
          <th>Assigned To</th>
          <th>Related Record</th>
          <th>Priority</th>
          <th>Due Date</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($tasks as $tsk)
        <tr>
          <td class="fw-semibold">{{ $tsk->title }}</td>
          <td>{{ $tsk->assignedUser->name ?? 'Unassigned' }}</td>
          <td>
            @if($tsk->client)
            <a href="{{ route('crm.clients.show', $tsk->client_id) }}">Client: {{ $tsk->client->name }}</a>
            @elseif($tsk->lead)
            <a href="{{ route('crm.leads.show', $tsk->lead_id) }}">Lead: {{ $tsk->lead->name }}</a>
            @else
            <span class="text-muted">General</span>
            @endif
          </td>
          <td>
            @if($tsk->priority == 'Urgent' || $tsk->priority == 'High')
            <span class="badge bg-label-danger">{{ $tsk->priority }}</span>
            @else
            <span class="badge bg-label-primary">{{ $tsk->priority }}</span>
            @endif
          </td>
          <td>{{ $tsk->due_date ? \Carbon\Carbon::parse($tsk->due_date)->format('d M, Y') : 'N/A' }}</td>
          <td><span class="badge bg-label-secondary">{{ $tsk->status }}</span></td>
          <td>
            @if($tsk->status != 'Completed')
            <form action="{{ route('crm.tasks.update-status', $tsk->id) }}" method="POST" class="d-inline">
              @csrf
              <input type="hidden" name="status" value="Completed">
              <button type="submit" class="btn btn-sm btn-success"><i class="ri-check-line me-1"></i> Complete</button>
            </form>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center py-4 text-muted">No tasks found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $tasks->links() }}</div>
</div>

<!-- ADD TASK MODAL -->
<div class="modal fade" id="addTaskModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('crm.tasks.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Create New Task</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Task Title *</label>
            <input type="text" name="title" class="form-control" required placeholder="e.g. Send monthly portfolio report">
          </div>
          <div class="mb-3">
            <label class="form-label">Assigned To</label>
            <select name="assigned_to" class="form-select">
              @foreach($users as $usr)
              <option value="{{ $usr->id }}">{{ $usr->name }} ({{ $usr->role }})</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Due Date *</label>
            <input type="date" name="due_date" class="form-control" required value="{{ date('Y-m-d') }}">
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
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Task</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
