@php
$configData = Helper::appClasses();
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Financial CRM - Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Angel Broking Partner CRM</h4>
    <p class="text-muted mb-0">Financial Services & Client Relationship Management Platform</p>
  </div>
  <div>
    <a href="{{ route('crm.leads.index') }}" class="btn btn-primary me-2"><i class="ri-user-add-line me-1"></i> Add Lead</a>
    <a href="{{ route('crm.applications.index') }}" class="btn btn-outline-primary"><i class="ri-file-add-line me-1"></i> New Application</a>
  </div>
</div>

<!-- 1. SUMMARY CARDS -->
<div class="row g-4 mb-4">
  <div class="col-xl-3 col-md-6 col-sm-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <div class="avatar me-3">
            <span class="avatar-initial rounded bg-label-primary"><i class="ri-user-search-line ri-24px"></i></span>
          </div>
          <h4 class="mb-0">{{ number_format($totalLeads) }}</h4>
        </div>
        <p class="mb-1 text-muted">Total Leads</p>
        <span class="badge bg-label-success">+{{ number_format($newLeads) }} New Leads</span>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-md-6 col-sm-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <div class="avatar me-3">
            <span class="avatar-initial rounded bg-label-warning"><i class="ri-time-line ri-24px"></i></span>
          </div>
          <h4 class="mb-0">{{ number_format($todaysFollowups) }}</h4>
        </div>
        <p class="mb-1 text-muted">Today's Follow-ups</p>
        <span class="badge bg-label-danger">{{ number_format($overdueFollowups) }} Overdue</span>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-md-6 col-sm-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <div class="avatar me-3">
            <span class="avatar-initial rounded bg-label-info"><i class="ri-user-star-line ri-24px"></i></span>
          </div>
          <h4 class="mb-0">{{ number_format($totalClients) }}</h4>
        </div>
        <p class="mb-1 text-muted">Total Clients</p>
        <span class="badge bg-label-info">{{ number_format($activeClients) }} Active Clients</span>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-md-6 col-sm-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <div class="avatar me-3">
            <span class="avatar-initial rounded bg-label-success"><i class="ri-bank-line ri-24px"></i></span>
          </div>
          <h4 class="mb-0">₹{{ number_format($totalAum / 100000, 2) }} Cr</h4>
        </div>
        <p class="mb-1 text-muted">Total AUM</p>
        <span class="badge bg-label-success">Client Assets</span>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-xl-3 col-md-6 col-sm-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <div class="avatar me-3">
            <span class="avatar-initial rounded bg-label-secondary"><i class="ri-file-list-3-line ri-24px"></i></span>
          </div>
          <h4 class="mb-0">{{ number_format($pendingApplications) }}</h4>
        </div>
        <p class="mb-1 text-muted">Pending Applications</p>
        <span class="badge bg-label-warning">{{ number_format($pendingKyc) }} KYC Pending</span>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-md-6 col-sm-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <div class="avatar me-3">
            <span class="avatar-initial rounded bg-label-success"><i class="ri-money-rupee-circle-line ri-24px"></i></span>
          </div>
          <h4 class="mb-0">₹{{ number_format($currentMonthRevenue) }}</h4>
        </div>
        <p class="mb-1 text-muted">Monthly Revenue</p>
        <span class="badge bg-label-secondary">Prev: ₹{{ number_format($prevMonthRevenue) }}</span>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-md-6 col-sm-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <div class="avatar me-3">
            <span class="avatar-initial rounded bg-label-primary"><i class="ri-wallet-3-line ri-24px"></i></span>
          </div>
          <h4 class="mb-0">₹{{ number_format($pendingCommission) }}</h4>
        </div>
        <p class="mb-1 text-muted">Pending Commission</p>
        <span class="badge bg-label-primary">Partner Payouts</span>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-md-6 col-sm-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <div class="avatar me-3">
            <span class="avatar-initial rounded bg-label-danger"><i class="ri-customer-service-2-line ri-24px"></i></span>
          </div>
          <h4 class="mb-0">{{ number_format($openServiceRequests) }}</h4>
        </div>
        <p class="mb-1 text-muted">Open Support Tickets</p>
        <span class="badge bg-label-danger">Service Requests</span>
      </div>
    </div>
  </div>
</div>

<!-- 2. LEAD FUNNEL & FOLLOW-UPS -->
<div class="row g-4 mb-4">
  <!-- Lead Funnel -->
  <div class="col-xl-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Lead Conversion Funnel</h5>
        <a href="{{ route('crm.leads.index') }}" class="btn btn-sm btn-outline-primary">View All Leads</a>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-borderless">
            <thead>
              <tr>
                <th>Stage</th>
                <th class="text-center">Leads Count</th>
                <th class="text-end">Conversion %</th>
              </tr>
            </thead>
            <tbody>
              @foreach($funnelData as $stage => $info)
              <tr>
                <td class="fw-semibold">
                  <span class="badge bg-label-primary me-2">{{ $loop->iteration }}</span>
                  {{ $stage }}
                </td>
                <td class="text-center fw-bold">{{ $info['count'] }}</td>
                <td class="text-end">
                  <div class="d-flex align-items-center justify-content-end">
                    <span class="me-2">{{ $info['percentage'] }}%</span>
                    <div class="progress w-50" style="height: 6px;">
                      <div class="progress-bar bg-primary" style="width: {{ $info['percentage'] }}%"></div>
                    </div>
                  </div>
                </td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Today's Followups -->
  <div class="col-xl-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="ri-calendar-event-line text-warning me-2"></i>Today's Follow-ups</h5>
        <a href="{{ route('crm.activities.index') }}" class="btn btn-sm btn-outline-secondary">View Schedule</a>
      </div>
      <div class="card-body">
        @if($todayActivities->count() > 0)
        <ul class="list-group list-group-flush">
          @foreach($todayActivities as $act)
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <div>
              <span class="badge bg-label-info me-2">{{ $act->activity_type }}</span>
              <span class="fw-semibold">{{ $act->subject }}</span>
              <div class="small text-muted">Time: {{ $act->due_time }} | Assigned: {{ $act->assignedUser->name ?? 'Unassigned' }}</div>
            </div>
            <form action="{{ route('crm.activities.update-status', $act->id) }}" method="POST">
              @csrf
              <input type="hidden" name="status" value="Completed">
              <button type="submit" class="btn btn-sm btn-success"><i class="ri-check-line"></i> Done</button>
            </form>
          </li>
          @endforeach
        </ul>
        @else
        <div class="text-center py-4 text-muted">
          <i class="ri-checkbox-circle-line ri-3x mb-2"></i>
          <p>No follow-ups scheduled for today!</p>
        </div>
        @endif
      </div>
    </div>
  </div>
</div>

<!-- 3. RECENT LEADS & APPLICATIONS -->
<div class="row g-4">
  <!-- Recent Leads -->
  <div class="col-xl-6">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Recent Leads</h5>
        <a href="{{ route('crm.leads.index') }}" class="btn btn-sm btn-primary">All Leads</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>Lead</th>
              <th>Product</th>
              <th>Assigned</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach($recentLeads as $lead)
            <tr>
              <td>
                <a href="{{ route('crm.leads.show', $lead->id) }}" class="fw-bold text-body">{{ $lead->name }}</a>
                <div class="small text-muted">{{ $lead->mobile }}</div>
              </td>
              <td><span class="badge bg-label-secondary">{{ $lead->product->name ?? 'General' }}</span></td>
              <td>{{ $lead->assignedUser->name ?? 'Unassigned' }}</td>
              <td><span class="badge bg-label-primary">{{ $lead->status }}</span></td>
              <td>
                <a href="{{ route('crm.leads.show', $lead->id) }}" class="btn btn-sm btn-icon btn-outline-secondary"><i class="ri-eye-line"></i></a>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Recent Applications -->
  <div class="col-xl-6">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Recent Applications</h5>
        <a href="{{ route('crm.applications.index') }}" class="btn btn-sm btn-primary">All Applications</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>App #</th>
              <th>Client</th>
              <th>Product</th>
              <th>Amount</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            @foreach($recentApplications as $app)
            <tr>
              <td><a href="{{ route('crm.applications.show', $app->id) }}" class="fw-bold">{{ $app->application_number }}</a></td>
              <td>{{ $app->client->name ?? 'N/A' }}</td>
              <td>{{ $app->product->name ?? 'N/A' }}</td>
              <td>₹{{ number_format($app->amount) }}</td>
              <td>
                @if($app->status == 'Completed' || $app->status == 'Approved')
                <span class="badge bg-label-success">{{ $app->status }}</span>
                @else
                <span class="badge bg-label-warning">{{ $app->status }}</span>
                @endif
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
