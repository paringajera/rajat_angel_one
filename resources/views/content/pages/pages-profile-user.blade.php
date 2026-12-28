@extends('layouts/layoutMaster')

@section('title', 'My Profile - ' . $user->name)

@section('page-style')
  @vite(['resources/assets/vendor/scss/pages/page-profile.scss'])
@endsection

@section('content')
  <!-- Header -->
  <div class="row">
    <div class="col-12">
      <div class="card mb-6">
        <div class="user-profile-header-banner">
          <img src="{{ asset('assets/img/pages/profile-banner.png') }}" alt="Banner image" class="rounded-top w-100" style="max-height: 180px; object-fit: cover;" />
        </div>
        <div class="user-profile-header d-flex flex-column flex-sm-row text-sm-start text-center mb-5">
          <div class="flex-shrink-0 mt-n2 mx-sm-0 mx-auto ms-sm-5">
            <div class="rounded-4 border border-4 border-white shadow-sm bg-primary text-white d-flex align-items-center justify-content-center"
              style="width: 110px; height: 110px; font-size: 2.4rem; font-weight: 700;">
              {{ strtoupper(mb_substr($user->name, 0, 2, 'UTF-8')) }}
            </div>
          </div>
          <div class="flex-grow-1 mt-4 mt-sm-10">
            <div
              class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start mx-5 flex-md-row flex-column gap-4">
              <div class="user-profile-info">
                <div class="d-flex align-items-center gap-2 mb-2 justify-content-sm-start justify-content-center flex-wrap">
                  <h4 class="mb-0 fw-bold">{{ $user->name }}</h4>
                  <span class="badge bg-label-dark font-monospace">{{ $user->employee_code ?? ('EMP-' . (1000 + $user->id)) }}</span>
                </div>
                <ul
                  class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-4 text-muted">
                  <li class="list-inline-item">
                    <i class="icon-base ri ri-shield-user-line me-1 icon-20px text-primary"></i>
                    <span class="fw-medium">{{ $user->designation ?: ($user->role ?? 'Team Member') }}</span>
                  </li>
                  <li class="list-inline-item">
                    <i class="icon-base ri ri-mail-line me-1 icon-20px text-info"></i>
                    <span class="fw-medium">{{ $user->email }}</span>
                  </li>
                  <li class="list-inline-item">
                    <i class="icon-base ri ri-calendar-line me-1 icon-20px text-secondary"></i>
                    <span class="fw-medium">Joined {{ $user->created_at ? $user->created_at->format('d M Y') : 'N/A' }}</span>
                  </li>
                </ul>
              </div>
              <div class="d-flex align-items-center gap-2">
                @if($user->isEnabled())
                  <span class="badge bg-label-success fs-6 px-3 py-2">
                    <i class="icon-base ri ri-checkbox-circle-line me-1"></i>Active {{ $user->role ?? 'User' }}
                  </span>
                @else
                  <span class="badge bg-label-danger fs-6 px-3 py-2">
                    <i class="icon-base ri ri-forbid-2-line me-1"></i>Disabled
                  </span>
                @endif
                <a href="{{ route('pages-account-settings-account') }}" class="btn btn-primary">
                  <i class="icon-base ri ri-settings-3-line me-1"></i>Edit Profile
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Header -->

  <!-- Navbar pills -->
  <div class="row">
    <div class="col-md-12">
      <div class="nav-align-top">
        <ul class="nav nav-pills flex-column flex-sm-row mb-6 row-gap-2">
          <li class="nav-item">
            <a class="nav-link active" href="javascript:void(0);">
              <i class="icon-base ri ri-user-3-line icon-sm me-2"></i>Profile
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="{{ route('angel.clients') }}">
              <i class="icon-base ri ri-user-star-line icon-sm me-2"></i>{{ $isAdmin ? 'Angel One Clients' : 'My Assigned Clients' }} ({{ $angelClientsCount }})
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="{{ route('pages-account-settings-account') }}">
              <i class="icon-base ri ri-settings-3-line icon-sm me-2"></i>Account Settings
            </a>
          </li>
          @if($isAdmin)
          <li class="nav-item">
            <a class="nav-link" href="{{ route('crm.team.index') }}">
              <i class="icon-base ri ri-shield-user-line icon-sm me-2"></i>User Management
            </a>
          </li>
          @endif
        </ul>
      </div>
    </div>
  </div>
  <!--/ Navbar pills -->

  <!-- User Profile Content -->
  <div class="row">
    <div class="col-xl-4 col-lg-5 col-md-5">
      <!-- About User -->
      <div class="card mb-6">
        <div class="card-body">
          <small class="card-text text-uppercase text-body-secondary small">About</small>
          <ul class="list-unstyled my-3 py-1">
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-user-3-line icon-22px text-primary"></i>
              <span class="fw-medium mx-2">Full Name:</span>
              <span>{{ $user->name }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-hashtag icon-22px text-secondary"></i>
              <span class="fw-medium mx-2">Employee Code:</span>
              <span class="font-monospace">{{ $user->employee_code ?? ('EMP-' . (1000 + $user->id)) }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-check-line icon-22px text-success"></i>
              <span class="fw-medium mx-2">Status:</span>
              @if($user->isEnabled())
                <span class="badge bg-label-success">Active</span>
              @else
                <span class="badge bg-label-danger">Disabled</span>
              @endif
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-star-smile-line icon-22px text-warning"></i>
              <span class="fw-medium mx-2">Role:</span>
              <span class="badge {{ $isAdmin ? 'bg-label-danger' : 'bg-label-info' }}">{{ $user->role ?? 'User' }}</span>
            </li>
            <li class="d-flex align-items-center mb-2">
              <i class="icon-base ri ri-briefcase-line icon-22px text-info"></i>
              <span class="fw-medium mx-2">Designation:</span>
              <span>{{ $user->designation ?: ($user->role ?? 'N/A') }}</span>
            </li>
          </ul>

          <small class="card-text text-uppercase text-body-secondary small">Contacts & Session</small>
          <ul class="list-unstyled my-3 py-1">
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-phone-line icon-22px text-success"></i>
              <span class="fw-medium mx-2">Mobile:</span>
              <span>{{ $user->mobile ?: 'Not Set' }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-mail-open-line icon-22px text-primary"></i>
              <span class="fw-medium mx-2">Email:</span>
              <span class="text-break">{{ $user->email }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-time-line icon-22px text-info"></i>
              <span class="fw-medium mx-2">Last Login:</span>
              <span>{{ $user->last_login_at ? $user->last_login_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') : 'Current Session' }}</span>
            </li>
            <li class="d-flex align-items-center mb-0">
              <i class="icon-base ri ri-global-line icon-22px text-secondary"></i>
              <span class="fw-medium mx-2">Last IP:</span>
              <span class="font-monospace">{{ $user->last_login_ip ?? request()->ip() }}</span>
            </li>
          </ul>
        </div>
      </div>
      <!--/ About User -->

      <!-- Profile Overview -->
      <div class="card mb-6">
        <div class="card-body">
          <small class="card-text text-uppercase text-body-secondary small">{{ $isAdmin ? 'CRM Overview (All)' : 'My Portfolio Overview' }}</small>
          <ul class="list-unstyled mb-0 mt-3 pt-1">
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-user-star-line icon-22px text-primary"></i>
              <span class="fw-medium mx-2">{{ $isAdmin ? 'Total Clients:' : 'Assigned Clients:' }}</span>
              <span class="fw-bold ms-auto">{{ number_format($totalClients) }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-user-follow-line icon-22px text-warning"></i>
              <span class="fw-medium mx-2">CRM Leads:</span>
              <span class="fw-bold ms-auto">{{ number_format($totalLeads) }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-sticky-note-line icon-22px text-info"></i>
              <span class="fw-medium mx-2">Follow-ups & Notes:</span>
              <span class="fw-bold ms-auto">{{ number_format($totalFollowups) }}</span>
            </li>
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-wallet-line icon-22px text-success"></i>
              <span class="fw-medium mx-2">Managed AUM:</span>
              <span class="fw-bold text-success ms-auto">{{ $totalAumFormatted }}</span>
            </li>
            <li class="d-flex align-items-center">
              <i class="icon-base ri ri-money-rupee-circle-line icon-22px text-primary"></i>
              <span class="fw-medium mx-2">Brokerage Share:</span>
              <span class="fw-bold text-primary ms-auto">{{ $totalRevenueFormatted }}</span>
            </li>
          </ul>
        </div>
      </div>
      <!--/ Profile Overview -->
    </div>

    <div class="col-xl-8 col-lg-7 col-md-7">
      <!-- Activity Timeline -->
      <div class="card card-action mb-6">
        <div class="card-header align-items-center">
          <h5 class="card-action-title mb-0">
            <i class="icon-base ri ri-bar-chart-2-line icon-24px text-body me-3"></i>Recent Activity Timeline
          </h5>
        </div>
        <div class="card-body pt-4">
          <ul class="timeline card-timeline mb-0">
            @forelse($recentActivities as $index => $act)
              @php
                $pointClasses = ['timeline-point-primary', 'timeline-point-success', 'timeline-point-info', 'timeline-point-warning', 'timeline-point-danger'];
                $pointClass = $pointClasses[$index % count($pointClasses)];
              @endphp
              <li class="timeline-item timeline-item-transparent">
                <span class="timeline-point {{ $pointClass }}"></span>
                <div class="timeline-event">
                  <div class="timeline-header mb-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                      <span class="badge bg-label-primary">{{ $act->badge }}</span>
                      <h6 class="mb-0">{{ $act->title }}</h6>
                    </div>
                    <small class="text-body-secondary">{{ $act->created_at ? $act->created_at->diffForHumans() : 'Recently' }}</small>
                  </div>
                  <p class="mb-2 text-muted">{{ \Illuminate\Support\Str::limit($act->description, 140) }}</p>
                  <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if($act->client_label)
                      @if($act->url)
                        <a href="{{ $act->url }}" class="badge bg-label-info text-decoration-none">
                          <i class="icon-base ri ri-user-line me-1"></i>{{ $act->client_label }}
                        </a>
                      @else
                        <span class="badge bg-label-info">{{ $act->client_label }}</span>
                      @endif
                    @endif
                    <small class="text-muted">by {{ $act->user_name }}</small>
                  </div>
                </div>
              </li>
            @empty
              <li class="timeline-item timeline-item-transparent">
                <span class="timeline-point timeline-point-secondary"></span>
                <div class="timeline-event">
                  <div class="timeline-header mb-1">
                    <h6 class="mb-0">No recent activities yet</h6>
                  </div>
                  <p class="mb-0 text-muted">Follow-ups, meetings, calls, and notes you log for clients will appear here.</p>
                </div>
              </li>
            @endforelse
          </ul>
        </div>
      </div>
      <!--/ Activity Timeline -->

      <div class="row">
        <!-- Assigned Clients -->
        <div class="col-lg-12 col-xl-6">
          <div class="card card-action mb-6">
            <div class="card-header align-items-center d-flex justify-content-between">
              <h5 class="card-action-title mb-0">{{ $isAdmin ? 'Recent Angel Clients' : 'My Assigned Clients' }}</h5>
              <a href="{{ route('angel.clients') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
              <ul class="list-unstyled mb-0">
                @forelse($assignedClients as $client)
                  <li class="mb-4">
                    <div class="d-flex align-items-center">
                      <div class="avatar me-3">
                        <span class="avatar-initial rounded-circle bg-label-primary fw-bold">
                          {{ strtoupper(mb_substr($client->client_name ?? $client->client_code, 0, 2, 'UTF-8')) }}
                        </span>
                      </div>
                      <div class="me-2" style="min-width: 0;">
                        <h6 class="mb-0 text-truncate" style="max-width: 175px;">
                          <a href="{{ route('angel.clients.show', $client->id ?: $client->client_code) }}" class="text-body">
                            {{ $client->client_name ?? 'N/A' }}
                          </a>
                        </h6>
                        <small class="text-muted font-monospace">{{ $client->client_code }} • ₹{{ number_format(($client->equity_aum ?? 0) + ($client->mf_aum ?? 0)) }}</small>
                      </div>
                      <div class="ms-auto">
                        <a href="{{ route('angel.clients.show', $client->id ?: $client->client_code) }}" class="btn btn-outline-primary btn-icon btn-sm" title="Open Client">
                          <i class="icon-base ri ri-eye-line"></i>
                        </a>
                      </div>
                    </div>
                  </li>
                @empty
                  <li class="text-center text-muted py-4">No Angel One clients assigned yet.</li>
                @endforelse
              </ul>
            </div>
          </div>
        </div>
        <!--/ Assigned Clients -->

        <!-- Login History -->
        <div class="col-lg-12 col-xl-6">
          <div class="card card-action mb-6">
            <div class="card-header align-items-center d-flex justify-content-between">
              <h5 class="card-action-title mb-0">My Login History</h5>
              <span class="badge bg-label-secondary">Recent</span>
            </div>
            <div class="card-body">
              <ul class="list-unstyled mb-0">
                @forelse($loginHistories as $lh)
                  <li class="mb-4">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                      <div>
                        <div class="fw-semibold small">
                          {{ $lh->logged_in_at ? $lh->logged_in_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') : 'N/A' }}
                        </div>
                        <small class="text-muted font-monospace">IP: {{ $lh->ip_address ?? 'N/A' }}</small>
                      </div>
                      <div>
                        @if($lh->status === 'success')
                          <span class="badge bg-label-success rounded-pill">Success</span>
                        @elseif($lh->status === 'blocked')
                          <span class="badge bg-label-warning rounded-pill">Blocked</span>
                        @else
                          <span class="badge bg-label-danger rounded-pill">Failed</span>
                        @endif
                      </div>
                    </div>
                  </li>
                @empty
                  <li class="text-center text-muted py-4">No login history recorded yet.</li>
                @endforelse
              </ul>
            </div>
          </div>
        </div>
        <!--/ Login History -->
      </div>

      <!-- Recent Follow-ups, Meetings & Notes Table -->
      <div class="card mb-4">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0"><i class="icon-base ri ri-sticky-note-line me-2 text-primary"></i>Recent Follow-ups, Meetings & Notes</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Type</th>
                <th>Client</th>
                <th>Title / Note</th>
                <th>Date</th>
                <th>Status</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($recentFollowups as $f)
              <tr>
                <td><span class="badge bg-label-info">{{ $f->entry_type }}</span></td>
                <td>
                  <div class="fw-semibold">{{ $f->client->client_name ?? $f->client_code }}</div>
                  <small class="text-muted font-monospace">{{ $f->client_code }}</small>
                </td>
                <td>
                  @if($f->title)
                    <div class="fw-semibold">{{ $f->title }}</div>
                  @endif
                  <small class="text-muted">{{ \Illuminate\Support\Str::limit($f->note, 60) }}</small>
                </td>
                <td class="small">
                  @if($f->followup_date)
                    {{ $f->followup_date->format('d M Y') }}
                  @else
                    {{ $f->created_at ? $f->created_at->format('d M Y') : 'N/A' }}
                  @endif
                </td>
                <td>
                  @if($f->entry_type !== 'Note')
                    <span class="badge {{ $f->status === 'Completed' ? 'bg-label-success' : 'bg-label-primary' }}">{{ $f->status }}</span>
                  @else
                    <span class="text-muted small">—</span>
                  @endif
                </td>
                <td class="text-center">
                  <a href="{{ route('angel.clients.show', ['id' => $f->client->id ?? $f->client_code, 'tab' => 'followup-note', 'followup_id' => $f->id]) }}#followupNoteForm"
                    class="btn btn-sm btn-outline-primary">
                    Open
                  </a>
                </td>
              </tr>
              @empty
              <tr>
                <td colspan="6" class="text-center py-4 text-muted">No follow-ups, meetings, or notes recorded yet.</td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
      <!-- /Recent Follow-ups Table -->
    </div>
  </div>
  <!--/ User Profile Content -->
@endsection
