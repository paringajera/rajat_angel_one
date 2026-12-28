@php
$configData = Helper::appClasses();
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Matsya Financial Services - CRM Dashboard')

@section('vendor-style')
@vite([
'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
'resources/assets/vendor/libs/apex-charts/apex-charts.scss',
'resources/assets/vendor/libs/swiper/swiper.scss'
])
@endsection

@section('page-style')
@vite('resources/assets/vendor/scss/pages/cards-statistics.scss')
@endsection

@section('vendor-script')
@vite([
'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
'resources/assets/vendor/libs/apex-charts/apexcharts.js',
'resources/assets/vendor/libs/cleave-zen/cleave-zen.js'
])
@endsection

@section('page-script')
<script>
  window.crmAumDistribution = @json($aumDistribution ?? null);
  window.crmTradingOverview = @json($tradingOverview ?? null);
</script>
@vite('resources/assets/js/dashboards-crm.js')
@endsection

@section('content')
<div class="row g-6 mb-6">
  <!-- Congratulations card -->
  <div class="col-xxl-4">
    <div class="card h-100">
      <div class="card-body text-nowrap">
        <h5 class="card-title mb-1">Congratulations <span class="fw-bold">{{ auth()->user()->name ?? 'Norris' }}!</span> 🎉</h5>
        <p class="card-subtitle mb-3">Matsya Financial Services Top Advisor</p>
        <h4 class="text-primary mb-0">₹{{ isset($currentMonthRevenue) ? number_format($currentMonthRevenue) : '42.8k' }}</h4>
        <p class="mb-3">85% of target 🚀</p>
        <a href="{{ route('crm.leads.index') }}" class="btn btn-sm btn-primary">View Leads</a>
      </div>
      <img src="{{asset('assets/img/illustrations/trophy.png')}}" class="position-absolute bottom-0 end-0 me-4"
        height="140" alt="view sales" />
    </div>
  </div>
  <!--/ Congratulations card -->

  <!-- Total Profit -->
  <div class="col-xxl-2 col-md-3 col-sm-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
          <div class="avatar">
            <div class="avatar-initial bg-label-primary rounded-3">
              <i class="icon-base ri ri-user-search-line icon-24px"></i>
            </div>
          </div>
          <div class="d-flex align-items-center">
            <p class="mb-0 text-success">+{{ $newLeads ?? 22 }}</p>
            <i class="icon-base ri ri-arrow-up-s-line text-success icon-sm"></i>
          </div>
        </div>
        <div class="card-info mt-5">
          <h5 class="mb-1">{{ number_format($totalLeads ?? 155) }}</h5>
          <p>Total Leads</p>
          <div class="badge bg-label-secondary rounded-pill">{{ $newLeads ?? 12 }} New</div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Total Profit -->

  <!-- Total Expenses -->
  <div class="col-xxl-2 col-md-3 col-sm-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
          <div class="avatar">
            <div class="avatar-initial bg-label-success rounded-3">
              <i class="icon-base ri ri-user-star-line icon-24px"></i>
            </div>
          </div>
          <div class="d-flex align-items-center">
            <p class="mb-0 text-success">+{{ $activeClients ?? 38 }}</p>
            <i class="icon-base ri ri-arrow-up-s-line text-success icon-sm"></i>
          </div>
        </div>
        <div class="card-info mt-5">
          <h5 class="mb-1">{{ number_format($totalClients ?? 48) }}</h5>
          <p>Total Clients</p>
          <div class="badge bg-label-secondary rounded-pill">{{ $activeClients ?? 45 }} Active</div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Total Expenses -->

  <!-- Total Profit chart -->
  <div class="col-xxl-2 col-md-3 col-sm-6">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex align-items-center mb-1 flex-wrap">
          <h5 class="mb-0 me-1">₹{{ isset($totalAum) && $totalAum >= 10000000 ? number_format($totalAum / 10000000, 2) . ' Cr' : (isset($totalAum) ? number_format($totalAum / 100000, 1) . 'L' : '88.5k') }}</h5>
          <p class="mb-0 text-success">+15%</p>
        </div>
        <span class="d-block card-subtitle">Total AUM</span>
      </div>
      <div class="card-body">
        <div id="totalProfitChart"></div>
      </div>
    </div>
  </div>
  <!--/ Total Profit chart -->

  <!-- Total Growth chart -->
  <div class="col-xxl-2 col-md-3 col-sm-6">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex align-items-center mb-1 flex-wrap">
          <h5 class="mb-0 me-1">₹{{ isset($currentMonthRevenue) && $currentMonthRevenue >= 1000 ? number_format($currentMonthRevenue / 1000, 1) . 'k' : number_format($currentMonthRevenue ?? 0) }}</h5>
          <p class="mb-0 text-success">+16%</p>
        </div>
        <span class="d-block card-subtitle">Monthly Revenue</span>
      </div>
      <div class="card-body">
        <div id="totalGrowthChart"></div>
      </div>
    </div>
  </div>
  <!--/ Total Sales chart -->
</div>
<div class="row g-6">
  <!-- Organic Sessions Chart-->
  <div class="col-lg-4 col-md-6 order-1 order-lg-0">
    <div class="card h-100">
      <div class="card-header pb-1">
        <div class="d-flex justify-content-between">
          <h5 class="mb-1">Portfolio AUM Distribution</h5>
          <div class="dropdown">
            <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
              id="organicSessionsDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <i class="icon-base ri ri-more-2-line"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="organicSessionsDropdown">
              <a class="dropdown-item" href="{{ route('crm.clients.index') }}">View Clients</a>
              <a class="dropdown-item" href="{{ route('crm.portfolio.index') }}">Portfolio</a>
            </div>
          </div>
        </div>
      </div>
      <div class="card-body">
        <div id="organicSessionsChart"></div>
      </div>
    </div>
  </div>
  <!--/ Organic Sessions Chart-->

  <!-- Project Timeline Chart-->
  <div class="col-lg-8 col-12">
    <div class="card h-100">
      <div class="row">
        <div class="col-md-8 col-12 order-2 order-md-0">
          <div class="card-header">
            <h5 class="mb-1">Advisory Pipeline Timeline</h5>
            <p class="mb-0 card-subtitle">Total {{ $totalLeads ?? 4 }} Leads & {{ $pendingApplications ?? 2 }} Active Applications</p>
          </div>
          <div class="card-body px-2 pt-xl-7">
            <div id="projectTimelineChart"></div>
          </div>
        </div>
        <div class="col-md-4 col-12 border-start">
          <div class="card-header">
            <div class="d-flex justify-content-between">
              <h5 class="mb-1">Product Applications</h5>
              <div class="dropdown">
                <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
                  id="projectTimeline" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                  <i class="icon-base ri ri-more-2-line"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="projectTimeline">
                  <a class="dropdown-item" href="{{ route('crm.applications.index') }}">View All</a>
                  <a class="dropdown-item" href="{{ route('crm.products.index') }}">Products</a>
                </div>
              </div>
            </div>
            <p class="mb-0 card-subtitle">{{ isset($productsWithApps) ? $productsWithApps->count() : 4 }} Products Active</p>
          </div>
          <div class="card-body pt-4">
            @php
              $productIcons = [
                'ri-smartphone-line', 'ri-sparkling-2-fill', 'ri-bank-card-2-line', 'ri-funds-line', 'ri-shield-check-line'
              ];
              $productColors = ['primary', 'success', 'secondary', 'info', 'warning'];
            @endphp
            @if(isset($productsWithApps) && count($productsWithApps) > 0)
              @foreach($productsWithApps->take(4) as $pIdx => $prod)
              <div class="d-flex align-items-center mb-6">
                <div class="avatar">
                  <div class="avatar-initial bg-label-{{ $productColors[$pIdx % count($productColors)] }} rounded">
                    <i class="icon-base ri {{ $productIcons[$pIdx % count($productIcons)] }} icon-24px"></i>
                  </div>
                </div>
                <div class="ms-3 d-flex flex-column">
                  <h6 class="mb-1 text-truncate" style="max-width: 170px;">{{ $prod->name }}</h6>
                  <small>{{ $prod->category ?? 'Financial' }} • {{ $prod->applications_count ?? 0 }} Applications</small>
                </div>
              </div>
              @endforeach
            @else
              <div class="d-flex align-items-center mb-6">
                <div class="avatar">
                  <div class="avatar-initial bg-label-primary rounded">
                    <i class="icon-base ri ri-smartphone-line icon-24px"></i>
                  </div>
                </div>
                <div class="ms-3 d-flex flex-column">
                  <h6 class="mb-1">Angel One Demat & Trading</h6>
                  <small>Equity • 1 Application</small>
                </div>
              </div>
              <div class="d-flex align-items-center mb-6">
                <div class="avatar">
                  <div class="avatar-initial bg-label-success rounded">
                    <i class="icon-base ri ri-sparkling-2-fill icon-24px"></i>
                  </div>
                </div>
                <div class="ms-3 d-flex flex-column">
                  <h6 class="mb-1">HDFC Top 100 Mutual Fund</h6>
                  <small>Mutual Funds • 1 Application</small>
                </div>
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Project Timeline Chart-->

  <!-- Weekly Overview Chart -->
  <div class="col-xxl-4 col-md-6">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex justify-content-between">
          <h5 class="mb-0">Client Engagement Overview</h5>
          <div class="dropdown">
            <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
              id="weeklyOverviewDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <i class="icon-base ri ri-more-2-line"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="weeklyOverviewDropdown">
              <a class="dropdown-item" href="{{ route('crm.clients.index') }}">Clients</a>
              <a class="dropdown-item" href="{{ route('crm.leads.index') }}">Leads</a>
            </div>
          </div>
        </div>
      </div>
      <div class="card-body">
        <div id="weeklyOverviewChart"></div>
        <div class="mt-6">
          <div class="d-flex align-items-center gap-4">
            <h4 class="mb-0">{{ round((($activeClients ?? 1123) / max(1, ($totalClients ?? 1277))) * 100) }}%</h4>
            <p class="mb-0">Client activity rate is high with <strong>{{ number_format($activeClients ?? 1123) }}</strong> active trading clients</p>
          </div>
          <div class="d-grid mt-6">
            <a href="{{ route('crm.clients.index') }}" class="btn btn-primary">Client Details</a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Weekly Overview Chart -->

  <!-- Social Network Visits -->
  <div class="col-xxl-4 col-md-6">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="card-title m-0 me-2">Lead Acquisition Channels</h5>
        <div class="dropdown">
          <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
            id="socialNetworkList" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="icon-base ri ri-more-2-line"></i>
          </button>
          <div class="dropdown-menu dropdown-menu-end" aria-labelledby="socialNetworkList">
            <a class="dropdown-item" href="{{ route('crm.leads.index') }}">All Leads</a>
          </div>
        </div>
      </div>
      <div class="card-body">
        <div class="mb-7">
          <div class="d-flex align-items-center">
            <h4 class="mb-0">{{ number_format($totalLeads ?? 4) }} Leads</h4>
            <span class="text-success ms-2">
              <i class="icon-base ri ri-arrow-up-s-line"></i>
              <span>+{{ $newLeads ?? 1 }} New</span>
            </span>
          </div>
          <p class="mb-0">Multi-Channel Client Inflow</p>
        </div>
        <ul class="p-0 m-0">
          <li class="d-flex align-items-center mb-4">
            <div class="flex-shrink-0">
              <img src="{{asset('assets/img/icons/brands/google.png')}}" alt="Google" class="me-3"
                height="34" />
            </div>
            <div class="d-flex w-100 flex-wrap align-items-center justify-content-between gap-2">
              <div class="me-2">
                <h6 class="mb-1">Google & SEO</h6>
                <p class="mb-0">Search Inbound</p>
              </div>
              <div class="d-flex align-items-center">
                <span class="h6 mb-0">{{ isset($funnelData['Interested']['count']) ? $funnelData['Interested']['count'] + 1 : 1 }}</span>
                <div class="ms-2 badge bg-label-success rounded-pill">+25%</div>
              </div>
            </div>
          </li>
          <li class="d-flex align-items-center mb-4">
            <div class="flex-shrink-0">
              <div class="rounded-circle bg-label-success p-2 d-flex align-items-center justify-content-center me-3" style="width: 34px; height: 34px;">
                <i class="ri-whatsapp-fill text-success icon-20px"></i>
              </div>
            </div>
            <div class="d-flex w-100 flex-wrap align-items-center justify-content-between gap-2">
              <div class="me-2">
                <h6 class="mb-1">WhatsApp CRM</h6>
                <p class="mb-0">Chat Leads</p>
              </div>
              <div class="d-flex align-items-center">
                <span class="h6 mb-0">{{ isset($newLeads) ? max(1, $newLeads) : 1 }}</span>
                <div class="ms-2 badge bg-label-success rounded-pill">+50%</div>
              </div>
            </div>
          </li>
          <li class="d-flex align-items-center mb-4">
            <div class="flex-shrink-0">
              <img src="{{asset('assets/img/icons/brands/facebook-rounded.png')}}" alt="Meta"
                class="me-3" height="34" />
            </div>
            <div class="d-flex w-100 flex-wrap align-items-center justify-content-between gap-2">
              <div class="me-2">
                <h6 class="mb-1">Meta Campaigns</h6>
                <p class="mb-0">Paid Ads Drive</p>
              </div>
              <div class="d-flex align-items-center">
                <span class="h6 mb-0">1</span>
                <div class="ms-2 badge bg-label-primary rounded-pill">Active</div>
              </div>
            </div>
          </li>
          <li class="d-flex align-items-center">
            <div class="flex-shrink-0">
              <div class="rounded-circle bg-label-info p-2 d-flex align-items-center justify-content-center me-3" style="width: 34px; height: 34px;">
                <i class="ri-user-shared-line text-info icon-20px"></i>
              </div>
            </div>
            <div class="d-flex w-100 flex-wrap align-items-center justify-content-between gap-2">
              <div class="me-2">
                <h6 class="mb-1">Client Referrals</h6>
                <p class="mb-0">Direct Network</p>
              </div>
              <div class="d-flex align-items-center">
                <span class="h6 mb-0">1</span>
                <div class="ms-2 badge bg-label-success rounded-pill">+33%</div>
              </div>
            </div>
          </li>
        </ul>
      </div>
    </div>
  </div>
  <!--/ Social Network Visits -->

  <!-- Monthly Budget Chart-->
  <div class="col-xxl-4 col-md-6">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex justify-content-between">
          <h5 class="mb-1">Monthly Brokerage Revenue</h5>
          <div class="dropdown">
            <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
              id="monthlyBudgetDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <i class="icon-base ri ri-more-2-line"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="monthlyBudgetDropdown">
              <a class="dropdown-item" href="{{ route('crm.revenue.index') }}">Revenue</a>
              <a class="dropdown-item" href="{{ route('crm.transactions.index') }}">Transactions</a>
            </div>
          </div>
        </div>
      </div>
      <div class="card-body pt-xl-6">
        <div id="monthlyBudgetChart"></div>
        <div class="mt-4">
          <p class="mb-0">Total ₹{{ number_format($currentMonthRevenue ?? 42800) }} revenue realized with {{ $pendingApplications ?? 2 }} applications processed.</p>
        </div>
      </div>
    </div>
  </div>
  <!--/ Monthly Budget Chart-->

  <!-- Meeting Schedule -->
  <div class="col-xxl-4 col-md-6">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
          <h5 class="card-title m-0">Follow-ups & Meetings</h5>
          <span class="badge bg-label-primary rounded-pill" style="font-size: 0.7rem;">Today + 2 Days</span>
        </div>
        <div class="dropdown">
          <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
            id="meetingSchedule" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="icon-base ri ri-more-2-line"></i>
          </button>
          <div class="dropdown-menu dropdown-menu-end" aria-labelledby="meetingSchedule">
            <a class="dropdown-item" href="{{ route('angel.clients') }}">Angel Clients</a>
            <a class="dropdown-item" href="{{ route('crm.pipeline.index') }}">View Pipeline</a>
            <a class="dropdown-item" href="{{ route('crm.leads.index') }}">All Leads</a>
          </div>
        </div>
      </div>
      <div class="card-body">
        <ul class="p-0 m-0" style="max-height: 330px; overflow-y: auto;">
          @if(isset($upcomingClientFollowups) && count($upcomingClientFollowups) > 0)
            @foreach($upcomingClientFollowups as $item)
            @php
              $targetClientId = $item->client->id ?? $item->client_code;
              $clientName = $item->client->client_name ?? $item->client_code;
              $itemUrl = route('angel.clients.show', [
                  'id' => $targetClientId,
                  'tab' => 'followup-note',
                  'followup_id' => $item->id,
              ]) . '#followupNoteForm';

              $iconWrapClass = match($item->entry_type) {
                  'Call' => 'bg-label-primary',
                  'Meeting' => 'bg-label-success',
                  default => 'bg-label-warning',
              };
              $iconClass = match($item->entry_type) {
                  'Call' => 'ri-phone-line',
                  'Meeting' => 'ri-calendar-event-line',
                  default => 'ri-calendar-check-line',
              };
              $statusBadgeClass = match($item->status) {
                  'Completed' => 'bg-label-success',
                  'Scheduled' => 'bg-label-primary',
                  default => 'bg-label-warning',
              };
              $displayDate = $item->display_date ?? $item->followup_date ?? $item->next_followup_date;
              $dateText = $displayDate
                  ? ($displayDate->isToday() ? 'Today (' . $displayDate->format('d M') . ')' : ($displayDate->isTomorrow() ? 'Tomorrow (' . $displayDate->format('d M') . ')' : $displayDate->format('d M')))
                  : 'N/A';
              $timeText = $item->followup_time ? date('h:i A', strtotime($item->followup_time)) : null;
            @endphp
            <li class="mb-3 list-unstyled">
              <a href="{{ $itemUrl }}" class="d-flex align-items-center text-decoration-none text-reset p-2 rounded border border-transparent" style="transition: background-color 0.15s ease;" onmouseover="this.style.backgroundColor='rgba(105,108,255,0.06)'" onmouseout="this.style.backgroundColor='transparent'">
                <div class="avatar flex-shrink-0 me-3">
                  <span class="avatar-initial rounded-3 {{ $iconWrapClass }}">
                    <i class="icon-base ri {{ $iconClass }} icon-20px"></i>
                  </span>
                </div>
                <div class="d-flex w-100 flex-wrap align-items-center justify-content-between gap-2">
                  <div class="me-2" style="min-width: 0;">
                    <h6 class="mb-0 text-truncate" style="max-width: 190px;">
                      {{ $item->title ?: ($item->entry_type . ': ' . $clientName) }}
                    </h6>
                    <small class="d-block text-muted text-truncate" style="max-width: 210px;">
                      <i class="icon-base ri ri-user-line me-1"></i>{{ $clientName }}
                    </small>
                    <small class="d-flex align-items-center text-body-secondary mt-1">
                      <i class="icon-base ri ri-calendar-line icon-16px"></i>
                      <span class="ms-1">{{ $dateText }}{{ $timeText ? ' | ' . $timeText : '' }}</span>
                    </small>
                  </div>
                  <div class="d-flex flex-column align-items-end gap-1">
                    <span class="badge {{ $statusBadgeClass }} rounded-pill">{{ $item->status }}</span>
                    <small class="text-muted" style="font-size: 0.7rem;">{{ $item->entry_type }}</small>
                  </div>
                </div>
              </a>
            </li>
            @endforeach
          @else
            <li class="text-center py-5 text-muted list-unstyled">
              <i class="icon-base ri ri-calendar-check-line fs-2 d-block mb-2 opacity-50"></i>
              No meetings, calls, or follow-ups scheduled for today or the next 2 days.
            </li>
          @endif
        </ul>
      </div>
    </div>
  </div>
  <!--/ Meeting Schedule -->

  <!-- External Links Chart -->
  <div class="col-xxl-4 col-md-6">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex justify-content-between">
          <h5 class="mb-1">Active Client Trading Overview</h5>
          <div class="dropdown">
            <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
              id="externalLinksDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <i class="icon-base ri ri-more-2-line"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="externalLinksDropdown">
              <a class="dropdown-item" href="{{ route('crm.clients.index') }}">Client Base</a>
            </div>
          </div>
        </div>
        <p class="mb-0 card-subtitle">Active vs inactive clients by AUM band</p>
      </div>
      <div class="card-body">
        <div id="externalLinksChart"></div>
        <div class="table-responsive text-nowrap">
          <table class="table table-borderless">
            <tbody>
              <tr>
                <td class="text-start pb-0 ps-0">
                  <div class="d-flex align-items-center">
                    <i class="icon-base ri ri-circle-fill icon-14px text-primary me-2"></i>
                    <h6 class="mb-0 small">Active Demat Clients</h6>
                  </div>
                </td>
                <td class="pb-0">
                  <p class="mb-0 small fw-bold">{{ number_format($activeClients ?? 1123) }}</p>
                </td>
                <td class="pe-0 pb-0">
                  <div class="d-flex align-items-center justify-content-end">
                    <h6 class="mb-0 me-2 small">{{ round((($activeClients ?? 1123) / max(1, ($totalClients ?? 1277))) * 100) }}%</h6>
                    <i class="icon-base ri ri-arrow-up-s-line text-success icon-24px"></i>
                  </div>
                </td>
              </tr>
              <tr>
                <td class="text-start pb-0 ps-0">
                  <div class="d-flex align-items-center">
                    <i class="icon-base ri ri-circle-fill icon-14px text-secondary me-2"></i>
                    <h6 class="mb-0 small">Inactive / Dormant</h6>
                  </div>
                </td>
                <td class="pb-0">
                  <p class="mb-0 small text-muted">{{ number_format(max(0, ($totalClients ?? 1277) - ($activeClients ?? 1123))) }}</p>
                </td>
                <td class="pe-0 pb-0">
                  <div class="d-flex align-items-center justify-content-end">
                    <h6 class="mb-0 me-2 small">{{ round((max(0, ($totalClients ?? 1277) - ($activeClients ?? 1123)) / max(1, ($totalClients ?? 1277))) * 100) }}%</h6>
                    <i class="icon-base ri ri-arrow-down-s-line text-danger icon-24px"></i>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <!--/ External Links Chart -->

  <!-- Payment History -->
  <div class="col-xxl-4 col-md-6">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="card-title m-0 me-2">Partner Commissions & Payouts</h5>
        <div class="dropdown">
          <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
            id="paymentHistory" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="icon-base ri ri-more-2-line"></i>
          </button>
          <div class="dropdown-menu dropdown-menu-end" aria-labelledby="paymentHistory">
            <a class="dropdown-item" href="{{ route('crm.commissions.index') }}">All Commissions</a>
            <a class="dropdown-item" href="{{ route('crm.partners.index') }}">Partners</a>
          </div>
        </div>
      </div>
      <div class="table-responsive text-nowrap">
        <table class="table table-borderless">
          <thead>
            <tr>
              <th class="bg-transparent border-bottom py-4 fs-xsmall fw-normal">Partner / Plan</th>
              <th class="text-center bg-transparent border-bottom py-4 fs-xsmall fw-normal">Status</th>
              <th class="text-end bg-transparent border-bottom py-4 fs-xsmall fw-normal">Payout</th>
            </tr>
          </thead>
          <tbody>
            @if(isset($recentCommissions) && count($recentCommissions) > 0)
              @foreach($recentCommissions as $comm)
              <tr>
                <td class="d-flex align-items-center py-2">
                  <div class="rounded-3 bg-label-primary p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="icon-base ri ri-hand-coin-line icon-20px text-primary"></i>
                  </div>
                  <div class="ms-3">
                    <h6 class="mb-0 text-truncate" style="max-width: 140px;">{{ $comm->partner->name ?? 'Partner' }}</h6>
                    <small class="text-truncate d-block" style="max-width: 140px;">{{ $comm->product->name ?? 'Commission' }}</small>
                  </div>
                </td>
                <td class="small text-center py-2">
                  <span class="badge bg-label-{{ $comm->status == 'Approved' || $comm->status == 'Paid' ? 'success' : 'warning' }} rounded-pill">
                    {{ $comm->status }}
                  </span>
                </td>
                <td class="text-end py-2">
                  <div class="ms-2">
                    <h6 class="mb-0 text-success">₹{{ number_format($comm->commission_amount, 2) }}</h6>
                    <small>{{ $comm->commission_type ?? 'Fixed' }}</small>
                  </div>
                </td>
              </tr>
              @endforeach
            @else
              <tr>
                <td class="d-flex align-items-center py-2">
                  <div class="rounded-3 bg-label-primary p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="icon-base ri ri-hand-coin-line icon-20px text-primary"></i>
                  </div>
                  <div class="ms-3">
                    <h6 class="mb-0">Apex Advisory</h6>
                    <small>Demat Plan</small>
                  </div>
                </td>
                <td class="small text-center py-2"><span class="badge bg-label-success rounded-pill">Approved</span></td>
                <td class="text-end py-2">
                  <h6 class="mb-0 text-success">₹250.00</h6>
                  <small>Fixed</small>
                </td>
              </tr>
            @endif
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <!--/ Payment History -->
  <!-- Most Sales in Countries -->
  <div class="col-lg-4 col-md-6 order-2 order-lg-0">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="card-title m-0 me-2">Client Portfolio Regions</h5>
        <div class="dropdown">
          <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
            id="mostSales" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="icon-base ri ri-more-2-line"></i>
          </button>
          <div class="dropdown-menu dropdown-menu-end" aria-labelledby="mostSales">
            <a class="dropdown-item" href="{{ route('crm.clients.index') }}">View All Clients</a>
          </div>
        </div>
      </div>
      <div class="card-body pb-1 pt-0">
        <div class="mb-6 mt-1">
          <div class="d-flex align-items-center">
            <h1 class="mb-0 me-2">{{ number_format($totalClients ?? 1277) }}</h1>
            <div class="badge bg-label-success rounded-pill">Active Base</div>
          </div>
          <p class="mt-0">Total Integrated Clients</p>
        </div>
        <div class="table-responsive text-nowrap border-top">
          <table class="table">
            <tbody class="table-border-bottom-0">
              @forelse($regionStats ?? [] as $region)
              <tr>
                <td class="ps-0 pe-4 py-4"><span class="text-heading text-truncate d-inline-block" style="max-width: 200px;" title="{{ $region['region'] }}">{{ $region['region'] }}</span></td>
                <td class="text-end py-4"><span class="text-heading fw-medium">{{ number_format($region['total']) }}</span></td>
                <td class="pe-0 py-4 text-end"><span class="text-heading fw-medium">{{ rtrim(rtrim(number_format($region['percent'], 1), '0'), '.') }}%</span></td>
              </tr>
              @empty
              <tr>
                <td colspan="3" class="ps-0 py-4 text-center text-muted">No client region data available</td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <!--/ Most Sales in Countries -->

  <!-- Data Tables -->
  <div class="col-xl-8 col-md-6">
    <div class="card overflow-hidden">
      <div class="table-responsive">
        <table class="table table-sm">
          <thead>
            <tr>
              <th class="text-truncate">User</th>
              <th class="text-truncate">Email</th>
              <th class="text-truncate">Assigned To</th>
              <th class="text-truncate">Status</th>
            </tr>
          </thead>
          <tbody>
            @if(isset($recentLeads) && count($recentLeads) > 0)
              @foreach($recentLeads as $lead)
              <tr>
                <td>
                  <div class="d-flex align-items-center">
                    <div class="avatar avatar-sm me-4">
                      <span class="avatar-initial rounded-circle bg-label-primary fw-bold">{{ strtoupper(substr($lead->name, 0, 1)) }}</span>
                    </div>
                    <div>
                      <h6 class="mb-0 text-truncate"><a href="{{ route('crm.leads.show', $lead->id) }}" class="text-body">{{ $lead->name }}</a></h6>
                      <small class="text-truncate">{{ $lead->mobile }}</small>
                    </div>
                  </div>
                </td>
                <td class="text-truncate">{{ $lead->email ?? 'N/A' }}</td>
                <td class="text-truncate">
                  <div class="d-flex align-items-center">
                    <i class="icon-base ri ri-vip-crown-line icon-22px text-primary me-2"></i>
                    <span>{{ $lead->assignedUser->name ?? 'Unassigned' }}</span>
                  </div>
                </td>
                <td>
                  @if($lead->status == 'Converted' || $lead->status == 'Active')
                    <span class="badge bg-label-success rounded-pill">{{ $lead->status }}</span>
                  @elseif($lead->status == 'New')
                    <span class="badge bg-label-primary rounded-pill">New</span>
                  @else
                    <span class="badge bg-label-warning rounded-pill">{{ $lead->status }}</span>
                  @endif
                </td>
              </tr>
              @endforeach
            @else
            <tr>
              <td>
                <div class="d-flex align-items-center">
                  <div class="avatar avatar-sm me-4">
                    <img src="{{asset('assets/img/avatars/1.png')}}" alt="Avatar" class="rounded-circle" />
                  </div>
                  <div>
                    <h6 class="mb-0 text-truncate">Jordan Stevenson</h6>
                    <small class="text-truncate">@amiccoo</small>
                  </div>
                </div>
              </td>
              <td class="text-truncate">susanna.Lind57@gmail.com</td>
              <td class="text-truncate">
                <div class="d-flex align-items-center">
                  <i class="icon-base ri ri-vip-crown-line icon-22px text-primary me-2"></i>
                  <span>Admin</span>
                </div>
              </td>
              <td><span class="badge bg-label-warning rounded-pill">Pending</span></td>
            </tr>
            @endif
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <!--/ Data Tables -->
</div>
@endsection