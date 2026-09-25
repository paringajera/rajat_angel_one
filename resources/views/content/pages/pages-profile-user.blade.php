@extends('layouts/layoutMaster')

@section('title', 'User Profile - Profile')

<!-- Vendor Styles -->
@section('vendor-style')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss'])
@endsection

<!-- Page Styles -->
@section('page-style')
  @vite(['resources/assets/vendor/scss/pages/page-profile.scss'])
@endsection

<!-- Vendor Scripts -->
@section('vendor-script')
  @vite(['resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'])
@endsection

<!-- Page Scripts -->
@section('page-script')
  @vite(['resources/assets/js/pages-profile-user.js'])
@endsection

@section('content')
  <!-- Header -->
  <div class="row">
    <div class="col-12">
      <div class="card mb-6">
        <div class="user-profile-header-banner">
          <img src="{{ asset('assets/img/pages/profile-banner.png') }}" alt="Banner image" class="rounded-top" />
        </div>
        <div class="user-profile-header d-flex flex-column flex-sm-row text-sm-start text-center mb-5">
          <div class="flex-shrink-0 mt-n2 mx-sm-0 mx-auto">
            <img src="{{ asset('assets/img/avatars/1.png') }}" alt="user image"
              class="d-block h-auto ms-0 ms-sm-5 rounded-4 user-profile-img" />
          </div>
          <div class="flex-grow-1 mt-4 mt-sm-12">
            <div
              class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start mx-5 flex-md-row flex-column gap-6">
              <div class="user-profile-info">
                <h4 class="mb-2">{{ $user->name ?? 'Admin User' }}</h4>
                <ul
                  class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-4">
                  <li class="list-inline-item"><i class="icon-base ri ri-shield-user-line me-2 icon-24px"></i><span
                      class="fw-medium">Angel One CRM Admin</span></li>
                  <li class="list-inline-item"><i class="icon-base ri ri-map-pin-line me-2 icon-24px"></i><span
                      class="fw-medium">Mumbai, India</span></li>
                  <li class="list-inline-item"><i class="icon-base ri ri-calendar-line me-2 icon-24px"></i><span
                      class="fw-medium"> Joined {{ isset($user->created_at) && $user->created_at ? $user->created_at->format('F Y') : 'April 2021' }}</span></li>
                </ul>
              </div>
              <a href="javascript:void(0)" class="btn btn-primary"> <i
                  class="icon-base ri ri-user-follow-line icon-16px me-2"></i>Active Admin </a>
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
            <a class="nav-link active" href="javascript:void(0);"><i
                class="icon-base ri ri-user-3-line icon-sm me-2"></i>Profile</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="{{ url('pages/profile-teams') }}"><i
                class="icon-base ri ri-team-line icon-sm me-2"></i>Teams</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="{{ url('pages/profile-projects') }}"><i
                class="icon-base ri ri-computer-line icon-sm me-2"></i>Projects</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="{{ url('pages/profile-connections') }}"><i
                class="icon-base ri ri-link-m icon-sm me-2"></i>Connections</a>
          </li>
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
            <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-user-3-line icon-24px"></i><span
                class="fw-medium mx-2">Full Name:</span> <span>{{ $user->name ?? 'Admin User' }}</span></li>
            <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-check-line icon-24px"></i><span
                class="fw-medium mx-2">Status:</span> <span class="badge bg-label-success">Active</span></li>
            <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-star-smile-line icon-24px"></i><span
                class="fw-medium mx-2">Role:</span> <span>CRM Administrator</span></li>
            <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-flag-2-line icon-24px"></i><span
                class="fw-medium mx-2">Country:</span> <span>India</span></li>
            <li class="d-flex align-items-center mb-2"><i class="icon-base ri ri-translate-2 icon-24px"></i><span
                class="fw-medium mx-2">Languages:</span> <span>English, Hindi, Gujarati</span></li>
          </ul>
          <small class="card-text text-uppercase text-body-secondary small">Contacts</small>
          <ul class="list-unstyled my-3 py-1">
            <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-phone-line icon-24px"></i><span
                class="fw-medium mx-2">Contact:</span> <span>+91 93282 82633</span></li>
            <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-whatsapp-line icon-24px text-success"></i><span
                class="fw-medium mx-2">Gupshup WA:</span> <span>matsyaService</span></li>
            <li class="d-flex align-items-center mb-2"><i class="icon-base ri ri-mail-open-line icon-24px"></i><span
                class="fw-medium mx-2">Email:</span> <span>{{ $user->email ?? 'admin@matsyafinancial.com' }}</span></li>
          </ul>
          <small class="card-text text-uppercase text-body-secondary small">Teams</small>
          <ul class="list-unstyled mb-0 mt-3 pt-1">
            <li class="d-flex align-items-center mb-4">
              <i class="icon-base ri ri-github-line icon-24px text-body me-2"></i>
              <div class="d-flex flex-wrap"><span class="fw-medium me-2">Angel One Sub-broker</span><span>(Active)</span></div>
            </li>
            <li class="d-flex align-items-center">
              <i class="icon-base ri ri-reactjs-line icon-24px text-body me-2"></i>
              <div class="d-flex flex-wrap"><span class="fw-medium me-2">Wealth Advisory</span><span>(Matsya)</span>
              </div>
            </li>
          </ul>
        </div>
      </div>
      <!--/ About User -->
      <!-- Profile Overview -->
      <div class="card mb-6">
        <div class="card-body">
          <small class="card-text text-uppercase text-body-secondary small">CRM Overview</small>
          <ul class="list-unstyled mb-0 mt-3 pt-1">
            <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-user-line icon-24px text-primary"></i><span
                class="fw-medium mx-2">Total Demat Clients:</span> <span class="fw-bold">{{ $totalClients ?? 0 }}</span></li>
            <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-user-follow-line icon-24px text-warning"></i><span
                class="fw-medium mx-2">Active CRM Leads:</span> <span class="fw-bold">{{ $totalLeads ?? 0 }}</span></li>
            <li class="d-flex align-items-center mb-4"><i class="icon-base ri ri-whatsapp-line icon-24px text-success"></i><span
                class="fw-medium mx-2">WhatsApp Logs:</span> <span class="fw-bold">{{ $totalLogs ?? 0 }}</span></li>
            <li class="d-flex align-items-center"><i class="icon-base ri ri-wallet-line icon-24px text-info"></i><span
                class="fw-medium mx-2">Total Managed AUM:</span> <span class="fw-bold text-success">{{ $totalAumFormatted ?? '₹0' }}</span></li>
          </ul>
        </div>
      </div>
      <!--/ Profile Overview -->
    </div>
    <div class="col-xl-8 col-lg-7 col-md-7">
      <!-- Activity Timeline -->
      <div class="card card-action mb-6">
        <div class="card-header align-items-center">
          <h5 class="card-action-title mb-0"><i
              class="icon-base ri ri-bar-chart-2-line icon-24px text-body me-4"></i>Activity Timeline</h5>
        </div>
        <div class="card-body pt-5">
          <ul class="timeline card-timeline mb-0">
            @forelse($recentActivities as $index => $act)
              @php
                $pointClasses = ['timeline-point-primary', 'timeline-point-success', 'timeline-point-info', 'timeline-point-warning', 'timeline-point-danger'];
                $pointClass = $pointClasses[$index % count($pointClasses)];
              @endphp
              <li class="timeline-item timeline-item-transparent">
                <span class="timeline-point {{ $pointClass }}"></span>
                <div class="timeline-event">
                  <div class="timeline-header mb-3">
                    <h6 class="mb-0">{{ $act->subject ?? $act->activity_type ?? 'CRM Activity' }}</h6>
                    <small class="text-body-secondary">{{ isset($act->created_at) ? $act->created_at->diffForHumans() : 'Recently' }}</small>
                  </div>
                  <p class="mb-2">{{ $act->description ?? 'Activity recorded in Angel One CRM system.' }}</p>
                  @if($act->client)
                    <div class="d-flex align-items-center">
                      <div class="badge bg-lighter rounded-3 p-2">
                        <i class="icon-base ri ri-user-line me-2 text-primary"></i>
                        <span class="h6 mb-0 text-body">{{ $act->client->name }} ({{ $act->client->client_code ?? 'Client' }})</span>
                      </div>
                    </div>
                  @elseif($act->lead)
                    <div class="d-flex align-items-center">
                      <div class="badge bg-lighter rounded-3 p-2">
                        <i class="icon-base ri ri-user-follow-line me-2 text-warning"></i>
                        <span class="h6 mb-0 text-body">{{ $act->lead->name }} (Lead)</span>
                      </div>
                    </div>
                  @endif
                </div>
              </li>
            @empty
              <li class="timeline-item timeline-item-transparent">
                <span class="timeline-point timeline-point-primary"></span>
                <div class="timeline-event">
                  <div class="timeline-header mb-1">
                    <h6 class="mb-0">System Ready & Synchronized</h6>
                    <small class="text-body-secondary">Just now</small>
                  </div>
                  <p class="mb-0">All Gupshup WhatsApp logs and Angel One client activities are synced.</p>
                </div>
              </li>
            @endforelse
          </ul>
        </div>
      </div>
      <!--/ Activity Timeline -->
      <div class="row">
        <!-- Connections -->
        <div class="col-lg-12 col-xl-6">
          <div class="card card-action mb-6">
            <div class="card-header align-items-center">
              <h5 class="card-action-title mb-0">Connections</h5>
              <div class="card-action-element">
                <div class="dropdown">
                  <button type="button" class="btn dropdown-toggle hide-arrow p-0" data-bs-toggle="dropdown"
                    aria-expanded="false"><i
                      class="icon-base ri ri-more-2-line icon-22px text-body-secondary"></i></button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="javascript:void(0);">Share connections</a></li>
                    <li><a class="dropdown-item" href="javascript:void(0);">Suggest edits</a></li>
                    <li>
                      <hr class="dropdown-divider" />
                    </li>
                    <li><a class="dropdown-item" href="javascript:void(0);">Report bug</a></li>
                  </ul>
                </div>
              </div>
            </div>
            <div class="card-body">
              <ul class="list-unstyled mb-0">
                @forelse($connections as $index => $conn)
                  @php
                    $avatarNum = ($index % 12) + 1;
                  @endphp
                  <li class="mb-4">
                    <div class="d-flex align-items-center">
                      <div class="d-flex align-items-center">
                        <div class="avatar me-2">
                          <img src="{{ asset('assets/img/avatars/' . $avatarNum . '.png') }}" alt="Avatar" class="rounded-circle" />
                        </div>
                        <div class="me-2">
                          <h6 class="mb-1">{{ $conn->name }}</h6>
                          <small>{{ $conn->client_code ?? 'Client Code' }} • {{ $conn->city ?? 'India' }}</small>
                        </div>
                      </div>
                      <div class="ms-auto">
                        <button class="btn btn-outline-primary btn-icon"><i class="icon-base ri ri-user-3-line icon-22px"></i></button>
                      </div>
                    </div>
                  </li>
                @empty
                  <li class="mb-4 text-center text-muted">No client connections found</li>
                @endforelse
                <li class="text-center">
                  <a href="{{ url('pages/profile-connections') }}">View all connections</a>
                </li>
              </ul>
            </div>
          </div>
        </div>
        <!--/ Connections -->
        <!-- Teams -->
        <div class="col-lg-12 col-xl-6">
          <div class="card card-action mb-6">
            <div class="card-header align-items-center">
              <h5 class="card-action-title mb-0">Teams</h5>
              <div class="card-action-element">
                <div class="dropdown">
                  <button type="button" class="btn dropdown-toggle hide-arrow p-0" data-bs-toggle="dropdown"
                    aria-expanded="false"><i
                      class="icon-base ri ri-more-2-line icon-22px text-body-secondary"></i></button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="javascript:void(0);">Share teams</a></li>
                    <li><a class="dropdown-item" href="javascript:void(0);">Suggest edits</a></li>
                    <li>
                      <hr class="dropdown-divider" />
                    </li>
                    <li><a class="dropdown-item" href="javascript:void(0);">Report bug</a></li>
                  </ul>
                </div>
              </div>
            </div>
            <div class="card-body">
              <ul class="list-unstyled mb-0">
                @forelse($partners as $index => $partner)
                  @php
                    $brandIcons = ['react-label.png', 'support-label.png', 'figma-label.png', 'vue-label.png', 'twitter-label.png'];
                    $icon = $brandIcons[$index % count($brandIcons)];
                  @endphp
                  <li class="mb-4">
                    <div class="d-flex align-items-center">
                      <div class="d-flex align-items-center">
                        <div class="avatar me-2">
                          <img src="{{ asset('assets/img/icons/brands/' . $icon) }}" alt="Avatar" class="rounded-circle" />
                        </div>
                        <div class="me-2">
                          <h6 class="mb-1">{{ $partner->name }}</h6>
                          <small>{{ $partner->partner_code ?? 'Partner' }} • {{ $partner->city ?? 'India' }}</small>
                        </div>
                      </div>
                      <div class="ms-auto">
                        <a href="javascript:;"><span class="badge bg-label-primary rounded-pill">{{ ucfirst($partner->status ?? 'Active') }}</span></a>
                      </div>
                    </div>
                  </li>
                @empty
                  <li class="mb-4 text-center text-muted">No partner teams found</li>
                @endforelse
                <li class="text-center">
                  <a href="{{ url('pages/profile-teams') }}">View all teams</a>
                </li>
              </ul>
            </div>
          </div>
        </div>
        <!--/ Teams -->
      </div>

      <!-- Project table -->
      <div class="card mb-4">
        <div class="card-datatable table-responsive pb-0 mb-n4">
          <table class="table datatable-project table-border-bottom-0">
            <thead>
              <tr>
                <th></th>
                <th></th>
                <th>Project</th>
                <th>leader</th>
                <th>teams</th>
                <th>Progress</th>
                <th>Actions</th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
      <!-- /Project table -->
    </div>
  </div>
  <!--/ User Profile Content -->
@endsection
