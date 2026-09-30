@extends('layouts/layoutMaster')

@section('title', 'Angel One - IPO & Allotments')

@section('content')
  <!-- HEADER -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="fw-bold mb-1">
        <i class="icon-base ri ri-funds-line text-primary icon-24px me-2"></i>Angel One - IPO & Recent Allotments
      </h4>
      <p class="text-muted mb-0">Live tracking of Mainboard & SME IPOs, price bands, issue sizes, allotment dates, and
        daily subscription metrics</p>
    </div>
    <div>
      <form action="{{ route('angel.ipo.sync') }}" method="POST" class="d-inline" id="syncIpoForm">
        @csrf
        @if(request('type'))
          <input type="hidden" name="type" value="{{ request('type') }}">
        @endif
        <button type="submit" class="btn btn-primary" id="btnSyncIpo">
          <i class="icon-base ri ri-refresh-line icon-18px me-1" id="iconSyncIpo"></i> Sync Live IPO Data
        </button>
      </form>
    </div>
  </div>

  <!-- ALERTS -->
  @if(session('success'))
    <div class="alert alert-success alert-dismissible mb-4" role="alert">
      <i class="icon-base ri ri-checkbox-circle-line icon-20px me-2"></i>{{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  @if(session('error'))
    <div class="alert alert-danger alert-dismissible mb-4" role="alert">
      <i class="icon-base ri ri-error-warning-line icon-20px me-2"></i>{{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <!-- METRICS SUMMARY -->
  <div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
      <div class="card card-border-shadow-primary h-100">
        <div class="card-body">
          <div class="d-flex align-items-center mb-2">
            <div class="avatar me-3">
              <span class="avatar-initial rounded bg-label-primary"><i
                  class="icon-base ri ri-funds-line icon-24px"></i></span>
            </div>
            <div>
              <h4 class="mb-0">{{ number_format($totalIpos) }}</h4>
              <small class="text-muted">Total Active/Recent IPOs</small>
            </div>
          </div>
          <div class="text-muted fs-tiny mt-2">
            <i class="icon-base ri ri-time-line icon-14px me-1"></i>Last Synced:
            {{ $lastSyncedAt ? (is_string($lastSyncedAt) ? \Carbon\Carbon::parse($lastSyncedAt)->diffForHumans() : $lastSyncedAt->diffForHumans()) : 'Never' }}
          </div>
        </div>
      </div>
    </div>

    <div class="col-sm-6 col-xl-3">
      <div class="card card-border-shadow-info h-100">
        <div class="card-body">
          <div class="d-flex align-items-center mb-2">
            <div class="avatar me-3">
              <span class="avatar-initial rounded bg-label-info"><i
                  class="icon-base ri ri-building-line icon-24px"></i></span>
            </div>
            <div>
              <h4 class="mb-0 text-info">{{ number_format($mainboardCount) }}</h4>
              <small class="text-muted">Mainboard IPOs</small>
            </div>
          </div>
          <small class="text-info fw-semibold">Large Cap & Mainboard listings</small>
        </div>
      </div>
    </div>

    <div class="col-sm-6 col-xl-3">
      <div class="card card-border-shadow-warning h-100">
        <div class="card-body">
          <div class="d-flex align-items-center mb-2">
            <div class="avatar me-3">
              <span class="avatar-initial rounded bg-label-warning"><i
                  class="icon-base ri ri-rocket-line icon-24px"></i></span>
            </div>
            <div>
              <h4 class="mb-0 text-warning">{{ number_format($smeCount) }}</h4>
              <small class="text-muted">SME Segment IPOs</small>
            </div>
          </div>
          <small class="text-warning fw-semibold">Emerging SME Market Segment</small>
        </div>
      </div>
    </div>

    <div class="col-sm-6 col-xl-3">
      <div class="card card-border-shadow-success h-100">
        <div class="card-body">
          <div class="d-flex align-items-center mb-2">
            <div class="avatar me-3">
              <span class="avatar-initial rounded bg-label-success"><i
                  class="icon-base ri ri-checkbox-circle-line icon-24px"></i></span>
            </div>
            <div>
              <h4 class="mb-0 text-success">Live </h4>
              <small class="text-muted">Angel One Gateway</small>
            </div>
          </div>
          <small class="text-success fw-semibold"><i class="icon-base ri ri-shield-check-line icon-16px me-1"></i> Auto
            Duplicate Protection Active</small>
        </div>
      </div>
    </div>
  </div>

  <!-- CATEGORY NAV PILLS -->
  <div class="nav-align-top mb-4">
    <ul class="nav nav-pills" role="tablist">
      <li class="nav-item">
        <a class="nav-link {{ !request('type') ? 'active' : '' }}" href="{{ route('angel.ipo', array_merge(request()->except('type', 'page'))) }}">
          <i class="icon-base ri ri-apps-line me-1"></i> All IPOs
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ request('type') == 'current_ipos' ? 'active' : '' }}" href="{{ route('angel.ipo', array_merge(request()->except('page'), ['type' => 'current_ipos'])) }}">
          <i class="icon-base ri ri-fire-line me-1"></i> Current IPOs
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ request('type') == 'recent_ipos' ? 'active' : '' }}" href="{{ route('angel.ipo', array_merge(request()->except('page'), ['type' => 'recent_ipos'])) }}">
          <i class="icon-base ri ri-history-line me-1"></i> Recent IPOs
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ request('type') == 'upcoming_ipos' ? 'active' : '' }}" href="{{ route('angel.ipo', array_merge(request()->except('page'), ['type' => 'upcoming_ipos'])) }}">
          <i class="icon-base ri ri-rocket-line me-1"></i> Upcoming IPOs
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ request('type') == 'recent_allotment' ? 'active' : '' }}" href="{{ route('angel.ipo', array_merge(request()->except('page'), ['type' => 'recent_allotment'])) }}">
          <i class="icon-base ri ri-checkbox-circle-line me-1"></i> Recent Allotments
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ request('type') == 'upcoming_allotment' ? 'active' : '' }}" href="{{ route('angel.ipo', array_merge(request()->except('page'), ['type' => 'upcoming_allotment'])) }}">
          <i class="icon-base ri ri-calendar-line me-1"></i> Upcoming Allotments
        </a>
      </li>
    </ul>
  </div>

  <!-- SEARCH & FILTERS -->
  <div class="card mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('angel.ipo') }}">
        @if(request('type'))
          <input type="hidden" name="type" value="{{ request('type') }}">
        @endif
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label text-muted fs-tiny fw-semibold">Search IPO</label>
            <div class="input-group">
              <span class="input-group-text"><i class="icon-base ri ri-search-line icon-20px"></i></span>
              <input type="text" name="search" class="form-control"
                placeholder="Search by IPO name, price band or issue size..." value="{{ request('search') }}">
            </div>
          </div>
          <div class="col-md-3">
            <label class="form-label text-muted fs-tiny fw-semibold">Category Type</label>
            <select name="type" class="form-select">
              <option value="">All Categories</option>
              <option value="current_ipos" {{ request('type') == 'current_ipos' ? 'selected' : '' }}>Current IPOs</option>
              <option value="recent_ipos" {{ request('type') == 'recent_ipos' ? 'selected' : '' }}>Recent IPOs</option>
              <option value="upcoming_ipos" {{ request('type') == 'upcoming_ipos' ? 'selected' : '' }}>Upcoming IPOs</option>
              <option value="recent_allotment" {{ request('type') == 'recent_allotment' ? 'selected' : '' }}>Recent Allotment</option>
              <option value="upcoming_allotment" {{ request('type') == 'upcoming_allotment' ? 'selected' : '' }}>Upcoming Allotment</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label text-muted fs-tiny fw-semibold">Segment Filter</label>
            <select name="tag" class="form-select">
              <option value="">All Segments (Mainboard & SME)</option>
              <option value="Mainboard" {{ request('tag') == 'Mainboard' ? 'selected' : '' }}>Mainboard</option>
              <option value="SME" {{ request('tag') == 'SME' ? 'selected' : '' }}>SME Segment</option>
            </select>
          </div>
          <div class="col-md-2 d-flex align-items-end gap-2">
            <button type="submit" class="btn btn-primary w-100"><i class="icon-base ri ri-filter-line icon-18px me-1"></i>
              Filter</button>
            <a href="{{ route('angel.ipo') }}" class="btn btn-icon btn-outline-secondary" title="Reset Filters"><i
                class="icon-base ri ri-refresh-line icon-20px"></i></a>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- IPOs TABLE -->
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0 fw-semibold">IPO Listings & Allotment Schedule</h5>
      <span class="badge bg-label-primary">Total: {{ $ipos->total() }} IPOs</span>
    </div>

    <div class="table-responsive text-nowrap">
      <table class="table table-hover">
        <thead>
          <tr>
            <th>IPO Name & Type</th>
            <th>Price Range</th>
            <th>Issue Size</th>
            <th>Bidding / Issue Dates</th>
            <th>Allotment Date</th>
            <th>Total Subscription</th>
            <th class="text-end">Details & Links</th>
          </tr>
        </thead>
        <tbody class="table-border-bottom-0">
          @forelse($ipos as $ipo)
            <tr>
              <td>
                <div class="d-flex align-items-center">
                  <div class="avatar avatar-sm me-2">
                    <span class="avatar-initial rounded {{ $ipo->tag_badge_class }}">
                      <i class="icon-base ri ri-stock-line icon-20px"></i>
                    </span>
                  </div>
                  <div>
                    <strong class="d-block text-dark">{{ $ipo->name }}</strong>
                    <span class="badge {{ $ipo->tag_badge_class }} fs-tiny">{{ $ipo->tag_text }}</span>
                  </div>
                </div>
              </td>
              <td>
                <span class="fw-semibold text-dark">{{ $ipo->price_range ?: 'TBA' }}</span>
              </td>
              <td>
                <span class="badge bg-label-secondary">{{ $ipo->issue_size ?: 'TBA' }}</span>
              </td>
              <td>
                <small class="d-block text-dark fw-medium">
                  <i class="icon-base ri ri-calendar-event-line icon-16px me-1"></i>{{ $ipo->issue_start_date ?: 'N/A' }} to
                  {{ $ipo->issue_end_date ?: 'N/A' }}
                </small>
                @if($ipo->bidding_dates)
                  <small class="text-muted fs-tiny">Bidding: {{ $ipo->bidding_dates }}</small>
                @endif
              </td>
              <td>
                <span class="badge bg-label-info">
                  <i class="icon-base ri ri-calendar-check-line icon-16px me-1"></i>{{ $ipo->allotment_date ?: 'TBA' }}
                </span>
              </td>
              <td>
                @if($ipo->subcription_last_item_total)
                  <span class="badge bg-label-success fs-small fw-bold">
                    <i class="icon-base ri ri-bar-chart-fill icon-16px me-1"></i>{{ $ipo->subcription_last_item_total }}
                  </span>
                @else
                  <span class="text-muted fs-tiny">Not Started / N/A</span>
                @endif
              </td>
              <td class="text-end">
                @if(!empty($ipo->subscription))
                  <button type="button" class="btn btn-sm btn-outline-primary me-1 btn-view-sub" data-name="{{ $ipo->name }}"
                    data-sub='{{ json_encode($ipo->subscription) }}' title="View Subscription Details">
                    <i class="icon-base ri ri-pie-chart-line icon-18px me-1"></i> Subscription
                  </button>
                @endif

                @if($ipo->url)
                  <a href="https://www.angelone.in{{ $ipo->url }}" target="_blank"
                    class="btn btn-sm btn-icon btn-outline-secondary me-1" title="Open Official Angel One Page">
                    <i class="icon-base ri ri-external-link-line icon-18px"></i>
                  </a>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center py-5">
                <i class="icon-base ri ri-funds-line icon-42px text-muted d-block mb-2"></i>
                <h6 class="text-muted">No IPO records found.</h6>
                <form action="{{ route('angel.ipo.sync') }}" method="POST" class="d-inline">
                  @csrf
                  <button type="submit" class="btn btn-primary btn-sm mt-2">
                    <i class="icon-base ri ri-refresh-line icon-18px me-1"></i> Sync Live Angel One IPOs
                  </button>
                </form>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if($ipos->hasPages())
      <div class="card-footer d-flex justify-content-end">
        {{ $ipos->links() }}
      </div>
    @endif
  </div>

  <!-- SUBSCRIPTION DETAILS MODAL -->
  <div class="modal fade" id="subModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title text-white fw-bold" id="subModalTitle">
            <i class="icon-base ri ri-pie-chart-2-line icon-20px me-2"></i>Subscription Breakdown
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="table-responsive text-nowrap">
            <table class="table table-bordered align-middle">
              <thead class="table-light">
                <tr>
                  <th>Date</th>
                  <th>QIB</th>
                  <th>NII (HNI)</th>
                  <th>Retail</th>
                  <th>Total Times</th>
                </tr>
              </thead>
              <tbody id="subModalBody"></tbody>
            </table>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const syncForm = document.getElementById('syncIpoForm');
      const btnSync = document.getElementById('btnSyncIpo');
      const iconSync = document.getElementById('iconSyncIpo');

      if (syncForm) {
        syncForm.addEventListener('submit', function () {
          btnSync.disabled = true;
          iconSync.classList.add('spin-animation');
          btnSync.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Syncing Angel One IPOs...';
        });
      }

      // Subscription modal handler
      const subButtons = document.querySelectorAll('.btn-view-sub');
      const subModalEl = document.getElementById('subModal');
      const subModal = new bootstrap.Modal(subModalEl);
      const modalTitle = document.getElementById('subModalTitle');
      const modalBody = document.getElementById('subModalBody');

      subButtons.forEach(btn => {
        btn.addEventListener('click', function () {
          const name = this.getAttribute('data-name');
          const subData = JSON.parse(this.getAttribute('data-sub') || '[]');

          modalTitle.innerHTML = `<i class="icon-base ri ri-pie-chart-2-line icon-20px me-2"></i>Subscription Breakdown - ${name}`;
          modalBody.innerHTML = '';

          if (Array.isArray(subData) && subData.length > 0) {
            subData.forEach(row => {
              const tr = document.createElement('tr');
              tr.innerHTML = `
              <td><strong class="text-dark">${row.subscription_date_formatted || 'N/A'}</strong></td>
              <td><span class="badge bg-label-info">${row.qib || '0.00x'}</span></td>
              <td><span class="badge bg-label-warning">${row.nii || '0.00x'}</span></td>
              <td><span class="badge bg-label-success">${row.retail || '0.00x'}</span></td>
              <td><strong class="text-primary">${row.total || '0.00x'}</strong></td>
            `;
              modalBody.appendChild(tr);
            });
          } else {
            modalBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No subscription breakdown data available.</td></tr>';
          }

          subModal.show();
        });
      });
    });
  </script>

  <style>
    .spin-animation {
      animation: spin 1s linear infinite;
    }

    @keyframes spin {
      from {
        transform: rotate(0deg);
      }

      to {
        transform: rotate(360deg);
      }
    }
  </style>
@endsection