@php
$configData = Helper::appClasses();

// Indian short currency format: ₹1.25Cr / ₹4.5L / ₹12.3k / ₹850
$inr = function ($v) {
  $v = (float) $v;
  $abs = abs($v);
  if ($abs >= 10000000) return '₹' . rtrim(rtrim(number_format($v / 10000000, 2), '0'), '.') . 'Cr';
  if ($abs >= 100000) return '₹' . rtrim(rtrim(number_format($v / 100000, 2), '0'), '.') . 'L';
  if ($abs >= 1000) return '₹' . rtrim(rtrim(number_format($v / 1000, 1), '0'), '.') . 'k';
  return '₹' . number_format($v, $v == floor($v) ? 0 : 2);
};
// Short count format: 1.3k
$short = function ($v) {
  $v = (float) $v;
  if (abs($v) >= 1000) return rtrim(rtrim(number_format($v / 1000, 1), '0'), '.') . 'k';
  return number_format($v);
};
// Signed percent text and colour
$pctText = fn ($p) => $p === null ? '0%' : (($p > 0 ? '+' : '') . rtrim(rtrim(number_format($p, 2), '0'), '.') . '%');
$pctClass = fn ($p) => ($p ?? 0) < 0 ? 'danger' : 'success';
$pctIcon = fn ($p) => ($p ?? 0) < 0 ? 'ri-arrow-down-s-line' : 'ri-arrow-up-s-line';
$productImages = ['3d-illustration.png', 'finance-app-design.png', '4-square.png', 'delta-web-app.png', 'ecommerce-website.png'];
$statusBadge = function ($status) {
  return match ($status) {
    'Converted', 'Active', 'Completed', 'Won' => 'success',
    'New' => 'primary',
    'Lost', 'Rejected', 'Closed' => 'danger',
    'Meeting', 'Interested' => 'info',
    default => 'warning',
  };
};
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Dashboard - Analytics')
@section('vendor-style')
@vite(['resources/assets/vendor/libs/apex-charts/apex-charts.scss', 'resources/assets/vendor/libs/swiper/swiper.scss'])
@endsection

@section('page-style')
@vite(['resources/assets/vendor/scss/pages/cards-statistics.scss'])
@endsection

@section('vendor-script')
@vite(['resources/assets/vendor/libs/apex-charts/apexcharts.js', 'resources/assets/vendor/libs/swiper/swiper.js'])
@endsection

@section('page-script')
<script>
  window.analyticsData = @json($analyticsData);
</script>
@vite(['resources/assets/js/dashboards-analytics.js'])
@endsection

@section('content')
<div class="row g-6">
  <!-- Gamification Card -->
  <div class="col-md-12 col-xxl-8">
    <div class="card">
      <div class="d-flex align-items-end row">
        <div class="col-md-6 order-2 order-md-1">
          <div class="card-body">
            <h4 class="card-title mb-4">Welcome back <span class="fw-bold">{{ $gamification['name'] }}!</span> 🎉</h4>
            <p class="mb-0">You have {{ $gamification['todays_followups'] }} follow-up{{ $gamification['todays_followups'] == 1 ? '' : 's' }} 😎 scheduled for today.</p>
            <p>{{ $gamification['overdue_followups'] }} overdue • {{ $gamification['completed_today'] }} completed today.</p>
            <a href="{{ route('crm.activities.index') }}" class="btn btn-primary">View Follow-ups</a>
          </div>
        </div>
        <div class="col-md-6 text-center text-md-end order-1 order-md-2">
          <div class="card-body pb-0 px-0 pt-2">
            <img src="{{asset('assets/img/illustrations/illustration-john-'.$configData['theme'].'.png')}}" height="186"
              class="scaleX-n1-rtl" alt="View Profile" data-app-light-img="illustrations/illustration-john-light.png"
              data-app-dark-img="illustrations/illustration-john-dark.png" />
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Gamification Card -->

  <!-- Statistics Total Clients -->
  <div class="col-xxl-2 col-sm-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
          <div class="avatar">
            <div class="avatar-initial bg-label-primary rounded-3">
              <i class="icon-base ri ri-group-line icon-24px"></i>
            </div>
          </div>
          <div class="d-flex align-items-center">
            <p class="mb-0 text-{{ $pctClass($clientsCard['growth']) }} me-1">{{ $pctText($clientsCard['growth']) }}</p>
            <i class="icon-base ri {{ $pctIcon($clientsCard['growth']) }} text-{{ $pctClass($clientsCard['growth']) }}"></i>
          </div>
        </div>
        <div class="card-info mt-5">
          <h5 class="mb-1">{{ $short($clientsCard['total']) }}</h5>
          <p>Total Clients</p>
          <div class="badge bg-label-secondary rounded-pill">Last 4 Month</div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Statistics Total Clients -->

  <!-- WhatsApp messages line chart -->
  <div class="col-xxl-2 col-sm-6">
    <div class="card h-100">
      <div class="card-header pb-0">
        <div class="d-flex align-items-center mb-1 flex-wrap">
          <h5 class="mb-0 me-1">{{ $short($whatsappCard['total']) }}</h5>
          <p class="mb-0 text-{{ $pctClass($whatsappCard['growth']) }}">{{ $pctText($whatsappCard['growth']) }}</p>
        </div>
        <span class="d-block card-subtitle">WhatsApp Messages</span>
      </div>
      <div class="card-body">
        <div id="sessions"></div>
      </div>
    </div>
  </div>
  <!--/ WhatsApp messages line chart -->

  <!-- Total Transactions & Report Chart -->
  <div class="col-12 col-xxl-8">
    <div class="card h-100">
      <div class="row row-bordered g-0 h-100">
        <div class="col-md-7 col-12 order-2 order-md-0">
          <div class="card-header">
            <h5 class="mb-0">Total Transactions</h5>
          </div>
          <div class="card-body">
            <div id="totalTransactionChart"></div>
          </div>
        </div>
        <div class="col-md-5 col-12">
          <div class="card-header">
            <div class="d-flex justify-content-between">
              <h5 class="mb-1">Report</h5>
              <div class="dropdown">
                <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
                  id="totalTransaction" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                  <i class="icon-base ri ri-more-2-line"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="totalTransaction">
                  <a class="dropdown-item" href="{{ route('dashboard-analytics') }}">Refresh</a>
                  <a class="dropdown-item" href="{{ route('crm.transactions.index') }}">Transactions</a>
                  <a class="dropdown-item" href="{{ route('crm.revenue.index') }}">Revenue</a>
                </div>
              </div>
            </div>
            <p class="mb-0 card-subtitle">Last month transactions {{ $inr($report['last_month_amount']) }}</p>
          </div>
          <div class="card-body pt-6">
            <div class="row">
              <div class="col-6 border-end">
                <div class="d-flex flex-column align-items-center">
                  <div class="avatar">
                    <div class="avatar-initial bg-label-success rounded-3">
                      <div class="icon-base ri ri-pie-chart-2-line icon-24px"></div>
                    </div>
                  </div>
                  <p class="mt-3 mb-1">This Week (Count)</p>
                  <h6 class="mb-0">{{ $pctText($report['count_change']) }}</h6>
                </div>
              </div>
              <div class="col-6">
                <div class="d-flex flex-column align-items-center">
                  <div class="avatar">
                    <div class="avatar-initial bg-label-primary rounded-3">
                      <div class="icon-base ri ri-money-rupee-circle-line icon-24px"></div>
                    </div>
                  </div>
                  <p class="mt-3 mb-1">This Week (Amount)</p>
                  <h6 class="mb-0">{{ $pctText($report['amount_change']) }}</h6>
                </div>
              </div>
            </div>
            <hr class="my-5" />
            <div class="d-flex justify-content-around align-items-center flex-wrap gap-2">
              <div>
                <p class="mb-1">Revenue (MoM)</p>
                <h6 class="mb-0">{{ $pctText($report['performance']) }}</h6>
              </div>
              <div>
                <a href="{{ route('crm.transactions.index') }}" class="btn btn-primary">view report</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Total Transactions & Report Chart -->

  <!-- Performance Chart -->
  <div class="col-12 col-xxl-4 col-md-6">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex justify-content-between">
          <h5 class="mb-1">Performance</h5>
          <div class="dropdown">
            <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
              id="performanceDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <i class="icon-base ri ri-more-2-line"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="performanceDropdown">
              <a class="dropdown-item" href="{{ route('crm.revenue.index') }}">Revenue</a>
              <a class="dropdown-item" href="{{ route('crm.commissions.index') }}">Commissions</a>
            </div>
          </div>
        </div>
      </div>
      <div class="card-body">
        <div id="performanceChart"></div>
      </div>
    </div>
  </div>
  <!--/ Performance Chart -->

  <!-- Product Statistics -->
  <div class="col-md-6 col-xxl-4">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="card-title m-0 me-2">Product Statistics</h5>
        <div class="dropdown">
          <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
            id="projectStatus" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="icon-base ri ri-more-2-line"></i>
          </button>
          <div class="dropdown-menu dropdown-menu-end" aria-labelledby="projectStatus">
            <a class="dropdown-item" href="{{ route('crm.products.index') }}">All Products</a>
            <a class="dropdown-item" href="{{ route('crm.transactions.index') }}">Transactions</a>
          </div>
        </div>
      </div>
      <div class="d-flex justify-content-between p-4 border-bottom">
        <p class="mb-0 fs-xsmall">NAME</p>
        <p class="mb-0 fs-xsmall">BUSINESS</p>
      </div>
      <div class="card-body">
        <ul class="p-0 m-0">
          @forelse($productStats as $pIdx => $product)
          <li class="d-flex align-items-center {{ $loop->last ? '' : 'mb-6' }}">
            <div class="avatar avatar-md flex-shrink-0 me-4">
              <div class="avatar-initial bg-lightest rounded-3">
                <div>
                  <img src="{{ asset('assets/img/icons/misc/' . $productImages[$pIdx % count($productImages)]) }}" alt="Product" class="h-25" />
                </div>
              </div>
            </div>
            <div class="d-flex w-100 flex-wrap align-items-center justify-content-between gap-2">
              <div class="me-2">
                <h6 class="mb-1">{{ $product->name }}</h6>
                <small>{{ $product->provider ?: ($product->category ?: 'Product') }}</small>
              </div>
              <div class="badge bg-label-primary rounded-pill">{{ $inr($product->business_amount ?? 0) }}</div>
            </div>
          </li>
          @empty
          <li class="text-center text-muted">No products found</li>
          @endforelse
        </ul>
      </div>
    </div>
  </div>
  <!--/ Product Statistics -->

  <!-- Multiple widgets -->
  <div class="col-md-6 col-xxl-4">
    <div class="row g-4">
      <!-- Total Revenue chart -->
      <div class="col-md-6 col-sm-6">
        <div class="card h-100">
          <div class="card-header pb-xl-8">
            <div class="d-flex align-items-center mb-1 flex-wrap">
              <h5 class="mb-0 me-1">{{ $inr($revenueCard['total']) }}</h5>
              <p class="mb-0 text-{{ $pctClass($revenueCard['growth']) }}">{{ $pctText($revenueCard['growth']) }}</p>
            </div>
            <span class="d-block card-subtitle">Total Revenue</span>
          </div>
          <div class="card-body">
            <div id="totalRevenue"></div>
          </div>
        </div>
      </div>
      <!--/ Total Revenue chart -->

      <div class="col-md-6 col-sm-6">
        <div class="card h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
              <div class="avatar">
                <div class="avatar-initial bg-label-success rounded-3">
                  <i class="icon-base ri ri-handbag-line icon-24px"></i>
                </div>
              </div>
              <div class="d-flex align-items-center">
                <p class="mb-0 text-{{ $pctClass($salesCard['growth']) }} me-1">{{ $pctText($salesCard['growth']) }}</p>
                <i class="icon-base ri {{ $pctIcon($salesCard['growth']) }} text-{{ $pctClass($salesCard['growth']) }}"></i>
              </div>
            </div>
            <div class="card-info mt-5 mt-xl-8">
              <h5 class="mb-1">{{ $inr($salesCard['total']) }}</h5>
              <p>Total Sales</p>
              <div class="badge bg-label-secondary rounded-pill">Last Six Month</div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-sm-6">
        <div class="card h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
              <div class="avatar">
                <div class="avatar-initial bg-label-info rounded-3">
                  <i class="icon-base ri ri-user-add-line icon-24px"></i>
                </div>
              </div>
              <div class="d-flex align-items-center">
                <p class="mb-0 text-{{ $pctClass($leadsCard['growth']) }} me-1">{{ $pctText($leadsCard['growth']) }}</p>
                <i class="icon-base ri {{ $pctIcon($leadsCard['growth']) }} text-{{ $pctClass($leadsCard['growth']) }}"></i>
              </div>
            </div>
            <div class="card-info mt-5 mt-xl-8">
              <h5 class="mb-1">{{ $short($leadsCard['total']) }}</h5>
              <p>Total Leads</p>
              <div class="badge bg-label-secondary rounded-pill">Last One Year</div>
            </div>
          </div>
        </div>
      </div>
      <!-- overview Radial chart -->
      <div class="col-md-6 col-sm-6">
        <div class="card h-100">
          <div class="card-header pb-xl-7">
            <div class="d-flex align-items-center mb-1 flex-wrap">
              <h5 class="mb-0 me-1">{{ $inr($overviewCard['aum']) }}</h5>
              <p class="mb-0 text-success">AUM</p>
            </div>
            <span class="d-block card-subtitle">Active Clients</span>
          </div>
          <div class="card-body pb-xl-8">
            <div id="overviewChart" class="d-flex align-items-center"></div>
          </div>
        </div>
      </div>
      <!--/ overview Radial chart -->
    </div>
  </div>
  <!--/ Multiple widgets -->

  <!-- Leads by Region Chart -->
  <div class="col-12 col-xxl-4 col-md-6">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex justify-content-between">
          <h5 class="mb-1">Leads by Region</h5>
          <div class="dropdown">
            <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
              id="salesCountryDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <i class="icon-base ri ri-more-2-line"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="salesCountryDropdown">
              <a class="dropdown-item" href="{{ route('crm.leads.index') }}">All Leads</a>
            </div>
          </div>
        </div>
        <p class="mb-0 card-subtitle">Total {{ number_format($leadRegions['total']) }} Leads</p>
      </div>
      <div class="card-body pb-1 px-0">
        <div id="salesCountryChart"></div>
      </div>
    </div>
  </div>
  <!--/ Leads by Region Chart -->

  <!-- Top Referral Source  -->
  <div class="col-12 col-xxl-8">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between">
        <div>
          <h5 class="card-title mb-1">Top Referral Sources</h5>
          <p class="card-subtitle mb-0">Number of Leads</p>
        </div>
        <div class="dropdown">
          <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
            id="earningReportsTabsId" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="icon-base ri ri-more-2-line"></i>
          </button>
          <div class="dropdown-menu dropdown-menu-end" aria-labelledby="earningReportsTabsId">
            <a class="dropdown-item" href="{{ route('crm.leads.index') }}">View More</a>
          </div>
        </div>
      </div>
      <div class="card-body pb-0">
        <ul class="nav nav-tabs nav-tabs-widget pb-6 gap-4 mx-1 d-flex flex-nowrap" role="tablist">
          @foreach($referralSources as $sIdx => $src)
          <li class="nav-item">
            <a href="javascript:void(0);"
              class="nav-link btn {{ $sIdx === 0 ? 'active' : '' }} d-flex flex-column align-items-center justify-content-center" role="tab"
              data-bs-toggle="tab" data-bs-target="#navs-source-{{ $sIdx }}" aria-controls="navs-source-{{ $sIdx }}"
              aria-selected="{{ $sIdx === 0 ? 'true' : 'false' }}" title="{{ $src['source'] }} ({{ $src['total'] }})">
              <div class="avatar avatar-sm">
                @if(!empty($src['icon']['img']))
                  <img src="{{ asset($src['icon']['img']) }}" alt="{{ $src['source'] }}" />
                @else
                  <div class="avatar-initial bg-label-{{ $src['icon']['color'] ?? 'secondary' }} rounded">
                    <i class="icon-base ri {{ $src['icon']['ri'] }} icon-22px"></i>
                  </div>
                @endif
              </div>
            </a>
          </li>
          @endforeach
          <li class="nav-item">
            <a href="{{ route('crm.leads.index') }}" class="nav-link btn d-flex align-items-center justify-content-center"
              title="Add Lead">
              <div class="avatar avatar-sm">
                <div class="avatar-initial bg-label-secondary text-body rounded">
                  <i class="icon-base ri ri-add-line icon-22px"></i>
                </div>
              </div>
            </a>
          </li>
        </ul>
      </div>
      <div class="tab-content p-0">
        @forelse($referralSources as $sIdx => $src)
        <div class="tab-pane fade {{ $sIdx === 0 ? 'show active' : '' }}" id="navs-source-{{ $sIdx }}" role="tabpanel">
          <div class="table-responsive text-nowrap">
            <table class="table border-top">
              <thead>
                <tr>
                  <th class="bg-transparent border-bottom">{{ $src['source'] }} Lead</th>
                  <th class="bg-transparent border-bottom">STATUS</th>
                  <th class="text-end bg-transparent border-bottom">Product</th>
                  <th class="text-end bg-transparent border-bottom">Investment</th>
                </tr>
              </thead>
              <tbody class="table-border-bottom-0">
                @foreach($src['leads'] as $lead)
                <tr>
                  <td><a href="{{ route('crm.leads.show', $lead->id) }}" class="text-body">{{ $lead->name }}</a></td>
                  <td>
                    <div class="badge bg-label-{{ $statusBadge($lead->status) }} rounded-pill">{{ $lead->status }}</div>
                  </td>
                  <td class="fw-medium text-end">{{ $lead->product->name ?? '—' }}</td>
                  <td class="text-end fw-medium">{{ $lead->investment_capacity ? (is_numeric($lead->investment_capacity) ? $inr($lead->investment_capacity) : $lead->investment_capacity) : '—' }}</td>
                </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
        @empty
        <div class="p-6 text-center text-muted border-top">No leads yet</div>
        @endforelse
      </div>
    </div>
  </div>
  <!--/ Top Referral Source  -->

  <!-- Monthly Business Chart-->
  <div class="col-12 col-xxl-4 col-md-6">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex justify-content-between">
          <h5 class="mb-1">Monthly Business</h5>
          <div class="dropdown">
            <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
              id="weeklySalesDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <i class="icon-base ri ri-more-2-line"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="weeklySalesDropdown">
              <a class="dropdown-item" href="{{ route('dashboard-analytics') }}">Refresh</a>
              <a class="dropdown-item" href="{{ route('crm.revenue.index') }}">Revenue</a>
            </div>
          </div>
        </div>
        <p class="mb-0 card-subtitle">Total {{ $inr($salesSummary['total_sales']) }} Sales</p>
      </div>
      <div class="card-body">
        <div class="row mb-7 mb-xl-12">
          <div class="col-6 d-flex align-items-center">
            <div class="avatar">
              <div class="avatar-initial bg-label-primary rounded">
                <i class="icon-base ri ri-funds-line icon-24px"></i>
              </div>
            </div>
            <div class="ms-3 d-flex flex-column">
              <p class="mb-0">Net Income</p>
              <h6 class="mb-0">{{ $inr($salesSummary['net_income']) }}</h6>
            </div>
          </div>
          <div class="col-6 d-flex align-items-center">
            <div class="avatar">
              <div class="avatar-initial bg-label-warning rounded">
                <i class="icon-base ri ri-money-rupee-circle-line icon-24px"></i>
              </div>
            </div>
            <div class="ms-3 d-flex flex-column">
              <p class="mb-0">Commission</p>
              <h6 class="mb-0">{{ $inr($salesSummary['expense']) }}</h6>
            </div>
          </div>
        </div>
        <div id="weeklySalesChart"></div>
      </div>
    </div>
  </div>
  <!--/ Monthly Business Chart-->

  <!-- WhatsApp by Day Chart-->
  <div class="col-12 col-xxl-4 col-md-6">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex justify-content-between">
          <h5 class="mb-1">WhatsApp Activity by Day</h5>
          <div class="dropdown">
            <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-1" type="button"
              id="visitsByDayDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <i class="icon-base ri ri-more-2-line"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="visitsByDayDropdown">
              <a class="dropdown-item" href="{{ route('dashboard-analytics') }}">Refresh</a>
              <a class="dropdown-item" href="{{ route('crm.whatsapp.index') }}">Open WhatsApp</a>
            </div>
          </div>
        </div>
        <p class="mb-0 card-subtitle">Total {{ $short($visitsByDay['total']) }} Messages (last 90 days)</p>
      </div>
      <div class="card-body pt-xl-5">
        <div id="visitsByDayChart"></div>
        <div class="d-flex justify-content-between mt-6">
          <div>
            <h6 class="mb-0">Most Active Day</h6>
            <p class="mb-0 small">
              @if($visitsByDay['total'] > 0)
                Total {{ $short($visitsByDay['top_count']) }} Messages on {{ $visitsByDay['top_day'] }}
              @else
                No messages in the last 90 days
              @endif
            </p>
          </div>
          <a href="{{ route('crm.whatsapp.index') }}" class="avatar">
            <div class="avatar-initial bg-label-warning rounded">
              <i class="icon-base ri ri-arrow-right-s-line icon-24px scaleX-n1-rtl"></i>
            </div>
          </a>
        </div>
      </div>
    </div>
  </div>
  <!--/ WhatsApp by Day Chart-->

  <!-- Activity Timeline -->
  <div class="col-12 col-xxl-8">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex justify-content-between">
          <h5 class="mb-0">Activity Timeline</h5>
        </div>
      </div>
      <div class="card-body pt-4">
        <ul class="timeline card-timeline mb-0">
          @forelse($timeline as $item)
          <li class="timeline-item timeline-item-transparent">
            <span class="timeline-point timeline-point-{{ $item['color'] }}"></span>
            <div class="timeline-event">
              <div class="timeline-header mb-3">
                <h6 class="mb-0">{{ $item['title'] }}</h6>
                <small class="text-body-secondary">{{ $item['time'] ? $item['time']->diffForHumans() : '' }}</small>
              </div>
              <p class="mb-2">{{ $item['description'] }}</p>
              @if($item['person'])
              <div class="d-flex justify-content-between flex-wrap gap-2">
                <div class="d-flex flex-wrap align-items-center">
                  <div class="avatar avatar-sm me-2">
                    <span class="avatar-initial rounded-circle bg-label-{{ $item['color'] }}">{{ strtoupper(mb_substr($item['person'], 0, 1)) }}</span>
                  </div>
                  <div>
                    <p class="mb-0 small fw-medium">{{ $item['person'] }}{{ $item['person_sub'] ? ' (' . $item['person_sub'] . ')' : '' }}</p>
                    @if($item['assigned'])
                    <small>Assigned to {{ $item['assigned'] }}</small>
                    @endif
                  </div>
                </div>
              </div>
              @endif
            </div>
          </li>
          @empty
          <li class="text-muted">No recent activity</li>
          @endforelse
        </ul>
      </div>
    </div>
  </div>
  <!-- Activity Timeline -->
</div>
@endsection
