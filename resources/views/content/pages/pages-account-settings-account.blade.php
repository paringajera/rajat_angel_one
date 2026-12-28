@extends('layouts/layoutMaster')

@section('title', 'Account Settings - ' . $user->name)

@section('content')
  <div class="row">
    <div class="col-md-12">
      <div class="nav-align-top">
        <ul class="nav nav-pills flex-column flex-md-row mb-6 gap-2 gap-lg-0">
          <li class="nav-item">
            <a class="nav-link" href="{{ route('pages-profile-user') }}">
              <i class="icon-base ri ri-user-3-line icon-sm me-2"></i>My Profile
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link active" href="javascript:void(0);">
              <i class="icon-base ri ri-settings-3-line icon-sm me-2"></i>Account & Password
            </a>
          </li>
        </ul>
      </div>

      @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="icon-base ri ri-checkbox-circle-fill me-2"></i>{{ session('success') }}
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

      <!-- Profile Details Card -->
      <div class="card mb-6">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <div>
            <h5 class="card-title mb-0">Profile Information</h5>
            <small class="text-muted">Role: <strong>{{ $user->role ?? 'User' }}</strong> &bull; Employee Code: <span class="font-monospace">{{ $user->employee_code ?? ('EMP-' . (1000 + $user->id)) }}</span></small>
          </div>
          <span class="badge {{ $user->isEnabled() ? 'bg-label-success' : 'bg-label-danger' }}">
            {{ $user->isEnabled() ? 'Active' : 'Disabled' }}
          </span>
        </div>
        <div class="card-body pt-4">
          <form action="{{ route('pages-account-settings-account.update') }}" method="POST">
            @csrf
            <div class="row g-4">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                <input class="form-control" type="text" name="name" value="{{ old('name', $user->name) }}" required />
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                <input class="form-control" type="email" name="email" value="{{ old('email', $user->email) }}" required />
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Mobile Number</label>
                <input type="text" name="mobile" class="form-control" value="{{ old('mobile', $user->mobile) }}" placeholder="+91 9876543210" />
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Designation</label>
                <input type="text" name="designation" class="form-control" value="{{ old('designation', $user->designation) }}" placeholder="e.g. Relationship Manager" />
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Assigned Role</label>
                <input type="text" class="form-control" value="{{ $user->role ?? 'User' }}" readonly disabled />
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Joined On</label>
                <input type="text" class="form-control" value="{{ $user->created_at ? $user->created_at->format('d M Y, h:i A') : 'N/A' }}" readonly disabled />
              </div>
            </div>
            <div class="mt-4 d-flex justify-content-end gap-2">
              <button type="reset" class="btn btn-outline-secondary">Reset</button>
              <button type="submit" class="btn btn-primary"><i class="icon-base ri ri-save-line me-1"></i> Save Changes</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Change Password Card -->
      <div class="card">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0"><i class="icon-base ri ri-lock-password-line me-2 text-warning"></i>Change Password</h5>
        </div>
        <div class="card-body pt-4">
          <form action="{{ route('pages-account-settings-account.password') }}" method="POST">
            @csrf
            <div class="row g-4">
              <div class="col-md-4">
                <label class="form-label fw-semibold">Current Password <span class="text-danger">*</span></label>
                <input type="password" name="current_password" class="form-control" required />
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">New Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control" required minlength="6" />
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                <input type="password" name="password_confirmation" class="form-control" required minlength="6" />
              </div>
            </div>
            <div class="mt-4 d-flex justify-content-end">
              <button type="submit" class="btn btn-warning"><i class="icon-base ri ri-key-2-line me-1"></i> Update Password</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
