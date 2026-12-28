@extends('layouts/layoutMaster')

@section('title', 'User Management & Client Assignment')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h4 class="fw-bold mb-1"><i class="icon-base ri ri-shield-user-line me-2 text-primary"></i>User Management & Angel Client Assignment</h4>
    <p class="text-muted mb-0">Create users, assign roles, assign Angel One Clients & MTF accounts, manage passwords, status & login history.</p>
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#globalLoginHistoryModal">
      <i class="icon-base ri ri-history-line me-1"></i> Login History
    </button>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
      <i class="icon-base ri ri-user-add-line me-1"></i> Add User
    </button>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
  <i class="icon-base ri ri-checkbox-circle-fill me-2"></i>{{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
  <i class="icon-base ri ri-error-warning-fill me-2"></i>{{ session('error') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
  <ul class="mb-0 ps-3">
    @foreach($errors->all() as $err)
      <li>{{ $err }}</li>
    @endforeach
  </ul>
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- Summary KPIs -->
<div class="row g-4 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <span class="text-muted small">Total Users</span>
          <h3 class="mb-0 fw-bold">{{ $totalUsers }}</h3>
        </div>
        <div class="avatar"><span class="avatar-initial rounded bg-label-primary"><i class="icon-base ri ri-group-line fs-4"></i></span></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <span class="text-muted small">Active (Enabled)</span>
          <h3 class="mb-0 fw-bold text-success">{{ $activeUsers }}</h3>
        </div>
        <div class="avatar"><span class="avatar-initial rounded bg-label-success"><i class="icon-base ri ri-user-follow-line fs-4"></i></span></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <span class="text-muted small">Disabled</span>
          <h3 class="mb-0 fw-bold text-danger">{{ $disabledUsers }}</h3>
        </div>
        <div class="avatar"><span class="avatar-initial rounded bg-label-danger"><i class="icon-base ri ri-user-forbid-line fs-4"></i></span></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <span class="text-muted small">Assigned Angel Clients</span>
          <h3 class="mb-0 fw-bold text-info">{{ $totalAssignedClients }} <small class="text-muted fs-6 fw-normal">/ {{ $totalAngelClients }}</small></h3>
        </div>
        <div class="avatar"><span class="avatar-initial rounded bg-label-info"><i class="icon-base ri ri-user-star-line fs-4"></i></span></div>
      </div>
    </div>
  </div>
</div>

<!-- Filters & Users Table -->
<div class="card">
  <div class="card-header border-bottom">
    <form method="GET" action="{{ route('crm.team.index') }}" class="row g-3 align-items-center">
      <div class="col-md-4">
        <div class="input-group">
          <span class="input-group-text"><i class="icon-base ri ri-search-line"></i></span>
          <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Search name, email, mobile, code...">
        </div>
      </div>
      <div class="col-md-3">
        <select name="role" class="form-select" onchange="this.form.submit()">
          <option value="">-- All Roles --</option>
          @foreach($roles as $rl)
            <option value="{{ $rl }}" {{ request('role') === $rl ? 'selected' : '' }}>{{ $rl }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <select name="status" class="form-select" onchange="this.form.submit()">
          <option value="">-- All Status --</option>
          <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active (Enabled)</option>
          <option value="Disabled" {{ request('status') === 'Disabled' ? 'selected' : '' }}>Disabled</option>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-secondary w-100">Filter</button>
        @if(request('search') || request('role') || request('status'))
          <a href="{{ route('crm.team.index') }}" class="btn btn-outline-danger"><i class="icon-base ri ri-close-line"></i></a>
        @endif
      </div>
    </form>
  </div>

  <div class="table-responsive text-nowrap">
    <table class="table table-hover align-middle">
      <thead class="table-light">
        <tr>
          <th>User / Code</th>
          <th>Email & Mobile</th>
          <th>Role</th>
          <th>Status</th>
          <th>Assigned Clients</th>
          <th>Last Login</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($users as $usr)
        @php
          $isEnabled = $usr->isEnabled();
          $isAdminUser = $usr->isAdmin();
        @endphp
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="avatar avatar-sm">
                <span class="avatar-initial rounded-circle {{ $isAdminUser ? 'bg-label-danger' : 'bg-label-primary' }} fw-bold">
                  {{ strtoupper(mb_substr($usr->name, 0, 2, 'UTF-8')) }}
                </span>
              </div>
              <div>
                <div class="fw-semibold">{{ $usr->name }}</div>
                <small class="text-muted font-monospace">{{ $usr->employee_code ?? ('EMP-' . (1000 + $usr->id)) }}</small>
              </div>
            </div>
          </td>
          <td>
            <div>{{ $usr->email }}</div>
            <small class="text-muted">{{ $usr->mobile ?? 'N/A' }}</small>
          </td>
          <td>
            <span class="badge {{ $isAdminUser ? 'bg-label-danger' : 'bg-label-info' }}">{{ $usr->role ?? 'Relationship Manager' }}</span>
            @if($usr->designation && $usr->designation !== $usr->role)
              <div class="small text-muted">{{ $usr->designation }}</div>
            @endif
          </td>
          <td>
            @if($isEnabled)
              <span class="badge bg-label-success"><i class="icon-base ri ri-checkbox-circle-line me-1"></i>Active</span>
            @else
              <span class="badge bg-label-danger"><i class="icon-base ri ri-forbid-2-line me-1"></i>Disabled</span>
            @endif
          </td>
          <td>
            @if($isAdminUser)
              <span class="badge bg-label-dark"><i class="icon-base ri ri-shield-check-line me-1"></i>All Clients (Admin)</span>
            @else
              <button type="button"
                class="btn btn-sm btn-outline-primary"
                onclick="openAssignClientsModal({{ $usr->id }})">
                <i class="icon-base ri ri-user-star-line me-1"></i>
                <span id="user-client-count-{{ $usr->id }}">{{ $usr->assigned_angel_clients_count }}</span>&nbsp;Clients
              </button>
            @endif
          </td>
          <td>
            @if($usr->last_login_at)
              <div class="small fw-semibold">{{ $usr->last_login_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</div>
              <small class="text-muted">{{ $usr->last_login_ip ?? '' }}</small>
            @else
              <span class="text-muted small">Never logged in</span>
            @endif
          </td>
          <td class="text-center">
            <div class="d-inline-flex align-items-center gap-1">
              @if(!$isAdminUser)
              <button type="button" class="btn btn-sm btn-icon btn-label-primary" title="Assign Angel One Clients & MTF"
                onclick="openAssignClientsModal({{ $usr->id }})">
                <i class="icon-base ri ri-user-add-line"></i>
              </button>
              @endif
              @php
                $editUserPayload = [
                  'id' => $usr->id,
                  'name' => $usr->name,
                  'email' => $usr->email,
                  'mobile' => $usr->mobile,
                  'designation' => $usr->designation,
                  'role' => $usr->role,
                  'status' => $isEnabled ? 'Active' : 'Disabled',
                ];
              @endphp
              <button type="button" class="btn btn-sm btn-icon btn-label-info" title="Edit User & Role"
                data-user="{{ json_encode($editUserPayload) }}"
                onclick="openEditUserModal(JSON.parse(this.dataset.user))">
                <i class="icon-base ri ri-edit-line"></i>
              </button>
              <button type="button" class="btn btn-sm btn-icon btn-label-warning" title="Set / Change Password"
                onclick="openPasswordModal({{ $usr->id }}, @js($usr->name))">
                <i class="icon-base ri ri-key-2-line"></i>
              </button>
              <button type="button" class="btn btn-sm btn-icon btn-label-secondary" title="View Login History"
                onclick="openUserLoginHistoryModal({{ $usr->id }})">
                <i class="icon-base ri ri-history-line"></i>
              </button>
              @if($usr->id !== auth()->id())
              <form action="{{ route('crm.team.toggle-status', $usr->id) }}" method="POST" class="d-inline"
                onsubmit="return confirm('Are you sure you want to {{ $isEnabled ? 'disable' : 'enable' }} {{ addslashes($usr->name) }}?');">
                @csrf
                @method('PATCH')
                <button type="submit"
                  class="btn btn-sm btn-icon {{ $isEnabled ? 'btn-label-danger' : 'btn-label-success' }}"
                  title="{{ $isEnabled ? 'Disable User' : 'Enable User' }}">
                  <i class="icon-base ri {{ $isEnabled ? 'ri-user-unfollow-line' : 'ri-user-follow-line' }}"></i>
                </button>
              </form>
              @endif
            </div>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="7" class="text-center py-5 text-muted">No users found matching your filters.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $users->links() }}</div>
</div>

<!-- ADD USER MODAL -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form action="{{ route('crm.team.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title"><i class="icon-base ri ri-user-add-line me-2 text-primary"></i>Create New User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" required placeholder="e.g. Ankit Sharma">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
              <input type="email" name="email" class="form-control" required placeholder="ankit@matsyafinancial.com">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
              <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min 6 characters">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Mobile</label>
              <input type="text" name="mobile" class="form-control" placeholder="+91 9876543210">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
              <select name="role" class="form-select" required>
                @foreach($roles as $rl)
                <option value="{{ $rl }}" {{ $rl === 'Relationship Manager' ? 'selected' : '' }}>{{ $rl }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Status</label>
              <select name="status" class="form-select">
                <option value="Active" selected>Active (Enabled)</option>
                <option value="Disabled">Disabled</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Designation</label>
              <input type="text" name="designation" class="form-control" placeholder="e.g. Senior Relationship Manager">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="icon-base ri ri-save-line me-1"></i> Create User</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- EDIT USER MODAL -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="editUserForm" method="POST">
        @csrf
        @method('PUT')
        <div class="modal-header">
          <h5 class="modal-title"><i class="icon-base ri ri-edit-line me-2 text-info"></i>Edit User & Role</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
              <input type="text" name="name" id="editUserName" class="form-control" required>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
              <input type="email" name="email" id="editUserEmail" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Mobile</label>
              <input type="text" name="mobile" id="editUserMobile" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Designation</label>
              <input type="text" name="designation" id="editUserDesignation" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
              <select name="role" id="editUserRole" class="form-select" required>
                @foreach($roles as $rl)
                <option value="{{ $rl }}">{{ $rl }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
              <select name="status" id="editUserStatus" class="form-select" required>
                <option value="Active">Active (Enabled)</option>
                <option value="Disabled">Disabled</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="icon-base ri ri-save-line me-1"></i> Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- CHANGE PASSWORD MODAL -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="changePasswordForm" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title"><i class="icon-base ri ri-key-2-line me-2 text-warning"></i>Set / Change Password</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p class="text-muted mb-3">Setting a new password for <strong id="pwdUserName"></strong>.</p>
          <div class="mb-3">
            <label class="form-label fw-semibold">New Password <span class="text-danger">*</span></label>
            <input type="password" name="password" class="form-control" required minlength="6" placeholder="Minimum 6 characters">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
            <input type="password" name="password_confirmation" class="form-control" required minlength="6" placeholder="Re-enter password">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-warning"><i class="icon-base ri ri-lock-password-line me-1"></i> Update Password</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ASSIGN ANGEL ONE CLIENTS MODAL -->
<div class="modal fade" id="assignClientsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <div>
          <h5 class="modal-title mb-0"><i class="icon-base ri ri-user-star-line me-2 text-primary"></i>Assign Angel One Clients & MTF</h5>
          <small class="text-muted">User: <strong id="assignModalUserName"></strong> (<span id="assignModalUserRole"></span>)</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 align-items-center mb-3">
          <div class="col-md-5">
            <div class="input-group">
              <span class="input-group-text"><i class="icon-base ri ri-search-line"></i></span>
              <input type="text" id="assignClientSearch" class="form-control" placeholder="Search Client Code, Name or Mobile...">
            </div>
          </div>
          <div class="col-md-3">
            <select id="assignClientFilter" class="form-select">
              <option value="all">All Clients & MTF</option>
              <option value="mtf">Active MTF Only</option>
              <option value="assigned">Currently Assigned Only</option>
            </select>
          </div>
          <div class="col-md-4 d-flex justify-content-md-end align-items-center gap-2 flex-wrap">
            <span class="badge bg-label-primary fs-6">Selected: <span id="assignSelectedCount">0</span></span>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAllVisibleClients(true)">Select Page</button>
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearAllSelectedClients()">Clear All</button>
          </div>
        </div>

        <div class="table-responsive border rounded" style="max-height: 400px; overflow-y: auto;">
          <table class="table table-hover table-sm align-middle mb-0">
            <thead class="table-light sticky-top">
              <tr>
                <th style="width: 40px;">
                  <input type="checkbox" class="form-check-input" id="assignCheckAllPage" onchange="selectAllVisibleClients(this.checked)">
                </th>
                <th>Client Code</th>
                <th>Client Name</th>
                <th>Mobile</th>
                <th>Status</th>
                <th class="text-end">Equity AUM</th>
                <th class="text-end">MF AUM</th>
                <th>MTF</th>
              </tr>
            </thead>
            <tbody id="assignClientsTableBody">
              <tr><td colspan="8" class="text-center py-4 text-muted">Loading clients...</td></tr>
            </tbody>
          </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
          <small class="text-muted" id="assignPaginationInfo"></small>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="assignPrevPageBtn" onclick="changeAssignPage(-1)">Previous</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="assignNextPageBtn" onclick="changeAssignPage(1)">Next</button>
          </div>
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" id="btnSaveAssignedClients" class="btn btn-primary px-4" onclick="saveAssignedClients()">
          <i class="icon-base ri ri-save-line me-1"></i> Save Assigned Clients
        </button>
      </div>
    </div>
  </div>
</div>

<!-- PER-USER LOGIN HISTORY MODAL -->
<div class="modal fade" id="userLoginHistoryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <div>
          <h5 class="modal-title mb-0"><i class="icon-base ri ri-history-line me-2 text-primary"></i>User Login History</h5>
          <small class="text-muted" id="loginHistoryUserSubtitle"></small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
          <table class="table table-sm table-hover align-middle">
            <thead class="table-light sticky-top">
              <tr>
                <th>Status</th>
                <th>Login Time</th>
                <th>Logout Time</th>
                <th>IP Address</th>
                <th>Browser / Device</th>
              </tr>
            </thead>
            <tbody id="userLoginHistoryBody">
              <tr><td colspan="5" class="text-center py-4 text-muted">Loading...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- GLOBAL LOGIN HISTORY MODAL -->
<div class="modal fade" id="globalLoginHistoryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title mb-0"><i class="icon-base ri ri-history-line me-2 text-primary"></i>Recent Login History (All Users)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="table-responsive" style="max-height: 460px; overflow-y: auto;">
          <table class="table table-sm table-hover align-middle">
            <thead class="table-light sticky-top">
              <tr>
                <th>User</th>
                <th>Email Attempted</th>
                <th>Status</th>
                <th>Login Time</th>
                <th>Logout Time</th>
                <th>IP Address</th>
              </tr>
            </thead>
            <tbody>
              @forelse($recentLoginHistories as $lh)
              <tr>
                <td class="fw-semibold">{{ $lh->user->name ?? 'Unknown' }}</td>
                <td>{{ $lh->email_attempted }}</td>
                <td>
                  @if($lh->status === 'success')
                    <span class="badge bg-label-success">Success</span>
                  @elseif($lh->status === 'blocked')
                    <span class="badge bg-label-warning">Blocked (Disabled)</span>
                  @else
                    <span class="badge bg-label-danger">Failed</span>
                  @endif
                </td>
                <td class="small">{{ $lh->logged_in_at ? $lh->logged_in_at->timezone('Asia/Kolkata')->format('d M Y, h:i:s A') : 'N/A' }}</td>
                <td class="small">{{ $lh->logged_out_at ? $lh->logged_out_at->timezone('Asia/Kolkata')->format('d M Y, h:i:s A') : '—' }}</td>
                <td class="font-monospace small">{{ $lh->ip_address ?? 'N/A' }}</td>
              </tr>
              @empty
              <tr><td colspan="6" class="text-center py-4 text-muted">No login history recorded yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const teamBaseUrl = "{{ url('/dashboard/crm/team') }}";
const csrfToken = "{{ csrf_token() }}";

function openEditUserModal(user) {
  document.getElementById('editUserForm').action = `${teamBaseUrl}/${user.id}`;
  document.getElementById('editUserName').value = user.name || '';
  document.getElementById('editUserEmail').value = user.email || '';
  document.getElementById('editUserMobile').value = user.mobile || '';
  document.getElementById('editUserDesignation').value = user.designation || '';
  document.getElementById('editUserRole').value = user.role || 'Relationship Manager';
  document.getElementById('editUserStatus').value = user.status || 'Active';
  new bootstrap.Modal(document.getElementById('editUserModal')).show();
}

function openPasswordModal(userId, userName) {
  document.getElementById('changePasswordForm').action = `${teamBaseUrl}/${userId}/password`;
  document.getElementById('pwdUserName').textContent = userName;
  document.getElementById('changePasswordForm').reset();
  new bootstrap.Modal(document.getElementById('changePasswordModal')).show();
}

let assignState = {
  userId: null,
  page: 1,
  lastPage: 1,
  selectedCodes: new Set(),
  visibleClients: []
};
let assignSearchTimer = null;

function openAssignClientsModal(userId) {
  assignState.userId = userId;
  assignState.page = 1;
  assignState.selectedCodes = new Set();
  document.getElementById('assignClientSearch').value = '';
  document.getElementById('assignClientFilter').value = 'all';
  document.getElementById('assignClientsTableBody').innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Loading clients...</td></tr>';

  new bootstrap.Modal(document.getElementById('assignClientsModal')).show();
  fetchAssignClients(true);
}

function fetchAssignClients(syncInitialAssigned = false) {
  const search = document.getElementById('assignClientSearch').value.trim();
  const filter = document.getElementById('assignClientFilter').value;
  const url = `${teamBaseUrl}/${assignState.userId}/angel-clients?page=${assignState.page}&search=${encodeURIComponent(search)}&filter=${encodeURIComponent(filter)}`;

  fetch(url, { headers: { 'Accept': 'application/json' } })
    .then(r => r.json())
    .then(data => {
      document.getElementById('assignModalUserName').textContent = data.user.name;
      document.getElementById('assignModalUserRole').textContent = data.user.role;

      if (syncInitialAssigned) {
        assignState.selectedCodes = new Set(data.assigned_codes || []);
      }

      assignState.visibleClients = data.clients || [];
      assignState.lastPage = data.pagination.last_page || 1;

      renderAssignClientsTable();
      document.getElementById('assignPaginationInfo').textContent =
        `Page ${data.pagination.current_page} of ${data.pagination.last_page} (${data.pagination.total} clients)`;
      document.getElementById('assignPrevPageBtn').disabled = data.pagination.current_page <= 1;
      document.getElementById('assignNextPageBtn').disabled = data.pagination.current_page >= data.pagination.last_page;
    })
    .catch(() => {
      document.getElementById('assignClientsTableBody').innerHTML =
        '<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load Angel One clients.</td></tr>';
    });
}

function renderAssignClientsTable() {
  const tbody = document.getElementById('assignClientsTableBody');
  document.getElementById('assignSelectedCount').textContent = assignState.selectedCodes.size;

  if (!assignState.visibleClients.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No Angel One clients found.</td></tr>';
    document.getElementById('assignCheckAllPage').checked = false;
    return;
  }

  let allChecked = true;
  tbody.innerHTML = assignState.visibleClients.map(c => {
    const checked = assignState.selectedCodes.has(c.client_code);
    if (!checked) allChecked = false;
    const escCode = String(c.client_code).replace(/"/g, '&quot;');
    return `
      <tr>
        <td>
          <input type="checkbox" class="form-check-input assign-client-checkbox" value="${escCode}"
            ${checked ? 'checked' : ''} onchange="toggleAssignCode('${escCode}', this.checked)">
        </td>
        <td><span class="badge bg-label-dark font-monospace">${escCode}</span></td>
        <td class="fw-semibold">${escapeHtml(c.client_name)}</td>
        <td class="small">${escapeHtml(c.mobile)}</td>
        <td><span class="badge ${String(c.status).toLowerCase() === 'active' ? 'bg-label-success' : 'bg-label-secondary'}">${escapeHtml(c.status)}</span></td>
        <td class="text-end">₹${Number(c.equity_aum || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 })}</td>
        <td class="text-end">₹${Number(c.mf_aum || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 })}</td>
        <td>${c.is_mtf ? '<span class="badge bg-label-warning">MTF</span>' : '<span class="text-muted small">—</span>'}</td>
      </tr>
    `;
  }).join('');

  document.getElementById('assignCheckAllPage').checked = allChecked;
}

function toggleAssignCode(code, isChecked) {
  if (isChecked) {
    assignState.selectedCodes.add(code);
  } else {
    assignState.selectedCodes.delete(code);
  }
  document.getElementById('assignSelectedCount').textContent = assignState.selectedCodes.size;
}

function selectAllVisibleClients(checked) {
  assignState.visibleClients.forEach(c => {
    if (checked) assignState.selectedCodes.add(c.client_code);
    else assignState.selectedCodes.delete(c.client_code);
  });
  renderAssignClientsTable();
}

function clearAllSelectedClients() {
  assignState.selectedCodes.clear();
  renderAssignClientsTable();
}

function changeAssignPage(delta) {
  const next = assignState.page + delta;
  if (next < 1 || next > assignState.lastPage) return;
  assignState.page = next;
  fetchAssignClients(false);
}

function saveAssignedClients() {
  const btn = document.getElementById('btnSaveAssignedClients');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

  fetch(`${teamBaseUrl}/${assignState.userId}/assign-clients`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken,
      'Accept': 'application/json'
    },
    body: JSON.stringify({ client_codes: Array.from(assignState.selectedCodes) })
  })
    .then(r => r.json())
    .then(data => {
      btn.disabled = false;
      btn.innerHTML = '<i class="icon-base ri ri-save-line me-1"></i> Save Assigned Clients';
      if (data.status === 'success') {
        const badgeEl = document.getElementById(`user-client-count-${assignState.userId}`);
        if (badgeEl) badgeEl.textContent = data.assigned_count;
        bootstrap.Modal.getInstance(document.getElementById('assignClientsModal')).hide();
      } else {
        alert(data.message || 'Failed to assign clients.');
      }
    })
    .catch(() => {
      btn.disabled = false;
      btn.innerHTML = '<i class="icon-base ri ri-save-line me-1"></i> Save Assigned Clients';
      alert('Failed to save assigned clients.');
    });
}

function openUserLoginHistoryModal(userId) {
  document.getElementById('userLoginHistoryBody').innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">Loading...</td></tr>';
  new bootstrap.Modal(document.getElementById('userLoginHistoryModal')).show();

  fetch(`${teamBaseUrl}/${userId}/login-history`, { headers: { 'Accept': 'application/json' } })
    .then(r => r.json())
    .then(data => {
      document.getElementById('loginHistoryUserSubtitle').textContent = `${data.user.name} (${data.user.email}) — ${data.user.role}`;
      const rows = data.histories || [];
      if (!rows.length) {
        document.getElementById('userLoginHistoryBody').innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No login history recorded for this user yet.</td></tr>';
        return;
      }
      document.getElementById('userLoginHistoryBody').innerHTML = rows.map(h => {
        const badge = h.status === 'success'
          ? '<span class="badge bg-label-success">Success</span>'
          : (h.status === 'blocked' ? '<span class="badge bg-label-warning">Blocked</span>' : '<span class="badge bg-label-danger">Failed</span>');
        return `
          <tr>
            <td>${badge}</td>
            <td class="small">${escapeHtml(h.logged_in_at)}</td>
            <td class="small">${escapeHtml(h.logged_out_at)}</td>
            <td class="font-monospace small">${escapeHtml(h.ip_address)}</td>
            <td class="small text-truncate" style="max-width: 240px;" title="${escapeHtml(h.user_agent)}">${escapeHtml(h.user_agent)}</td>
          </tr>
        `;
      }).join('');
    });
}

function escapeHtml(str) {
  return String(str ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

document.getElementById('assignClientSearch').addEventListener('input', function () {
  clearTimeout(assignSearchTimer);
  assignSearchTimer = setTimeout(() => {
    assignState.page = 1;
    fetchAssignClients(false);
  }, 300);
});

document.getElementById('assignClientFilter').addEventListener('change', function () {
  assignState.page = 1;
  fetchAssignClients(false);
});
</script>
@endsection
