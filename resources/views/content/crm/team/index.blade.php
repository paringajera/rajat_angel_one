@extends('layouts/layoutMaster')

@section('title', 'CRM - Team & Relationship Managers')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Relationship Managers & Team Hierarchy</h4>
    <p class="text-muted mb-0">RMs, Sales Executives, Telecallers & Operations staff</p>
  </div>
  <div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTeamModal"><i class="ri-user-add-line me-1"></i> Add Team Member</button>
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
          <th>Employee Code</th>
          <th>Name</th>
          <th>Email & Mobile</th>
          <th>Role / Designation</th>
          <th>Status</th>
          <th>Joined Date</th>
        </tr>
      </thead>
      <tbody>
        @forelse($users as $usr)
        <tr>
          <td class="fw-bold">{{ $usr->employee_code ?? 'EMP-100' . $usr->id }}</td>
          <td class="fw-semibold">{{ $usr->name }}</td>
          <td>
            <div>{{ $usr->email }}</div>
            <small class="text-muted">{{ $usr->mobile ?? 'N/A' }}</small>
          </td>
          <td><span class="badge bg-label-info">{{ $usr->role ?? 'Relationship Manager' }}</span></td>
          <td><span class="badge bg-label-success">{{ $usr->status ?? 'Active' }}</span></td>
          <td>{{ $usr->created_at->format('d M, Y') }}</td>
        </tr>
        @empty
        <tr><td colspan="6" class="text-center py-4 text-muted">No team members found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $users->links() }}</div>
</div>

<!-- ADD TEAM MODAL -->
<div class="modal fade" id="addTeamModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('crm.team.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Register Team Member / RM</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Full Name *</label>
            <input type="text" name="name" class="form-control" required placeholder="e.g. Ankit Sharma">
          </div>
          <div class="mb-3">
            <label class="form-label">Email *</label>
            <input type="email" name="email" class="form-control" required placeholder="ankit@domain.com">
          </div>
          <div class="mb-3">
            <label class="form-label">Password *</label>
            <input type="password" name="password" class="form-control" required placeholder="******">
          </div>
          <div class="mb-3">
            <label class="form-label">Mobile</label>
            <input type="text" name="mobile" class="form-control" placeholder="+91 9876543210">
          </div>
          <div class="mb-3">
            <label class="form-label">Role *</label>
            <select name="role" class="form-select" required>
              @foreach($roles as $rl)
              <option value="{{ $rl }}">{{ $rl }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Member</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
