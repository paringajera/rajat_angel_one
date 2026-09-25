@extends('layouts/layoutMaster')

@section('title', 'CRM - Analytics & Reports Suite')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">CRM Analytics & Reports Hub</h4>
    <p class="text-muted mb-0">15+ Comprehensive Business, Lead, Revenue, Commission & AUM Reports</p>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-3">
    <div class="list-group">
      <a href="{{ route('crm.reports.index', ['type' => 'leads']) }}" class="list-group-item list-group-item-action {{ $reportType == 'leads' ? 'active' : '' }}"><i class="ri-user-search-line me-2"></i> 1. Lead Report</a>
      <a href="{{ route('crm.reports.index', ['type' => 'conversion']) }}" class="list-group-item list-group-item-action {{ $reportType == 'conversion' ? 'active' : '' }}"><i class="ri-percent-line me-2"></i> 2. Conversion Report</a>
      <a href="{{ route('crm.reports.index', ['type' => 'revenue']) }}" class="list-group-item list-group-item-action {{ $reportType == 'revenue' ? 'active' : '' }}"><i class="ri-money-rupee-circle-line me-2"></i> 3. Revenue Report</a>
      <a href="{{ route('crm.reports.index', ['type' => 'partners']) }}" class="list-group-item list-group-item-action {{ $reportType == 'partners' ? 'active' : '' }}"><i class="ri-group-line me-2"></i> 4. Partner Performance</a>
      <a href="{{ route('crm.reports.index', ['type' => 'products']) }}" class="list-group-item list-group-item-action {{ $reportType == 'products' ? 'active' : '' }}"><i class="ri-archive-line me-2"></i> 5. Product Sales Report</a>
    </div>
  </div>

  <div class="col-md-9">
    <div class="card">
      <div class="card-header border-bottom">
        <h5 class="mb-0 text-capitalize">{{ $reportType }} Analytical Report</h5>
      </div>
      <div class="card-body pt-4">
        @if($reportType === 'leads')
        <div class="row g-3 mb-4">
          <div class="col-md-4"><div class="p-3 border rounded text-center"><h6>Total Leads</h6><h4>{{ $data['total'] }}</h4></div></div>
        </div>
        @elseif($reportType === 'conversion')
        <div class="row g-3 mb-4">
          <div class="col-md-4"><div class="p-3 border rounded text-center"><h6>Total Leads</h6><h4>{{ $data['total_leads'] }}</h4></div></div>
          <div class="col-md-4"><div class="p-3 border rounded text-center"><h6>Converted</h6><h4 class="text-success">{{ $data['converted'] }}</h4></div></div>
          <div class="col-md-4"><div class="p-3 border rounded text-center"><h6>Conversion Rate</h6><h4 class="text-primary">{{ $data['rate'] }}%</h4></div></div>
        </div>
        @elseif($reportType === 'revenue')
        <div class="row g-3 mb-4">
          <div class="col-md-6"><div class="p-3 border rounded text-center"><h6>Total Gross Revenue</h6><h4 class="text-success">₹{{ number_format($data['total_revenue']) }}</h4></div></div>
        </div>
        @endif

        <div class="table-responsive">
          <table class="table table-hover border">
            <thead>
              <tr>
                <th>Item / Record</th>
                <th>Details</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse($data['list'] as $item)
              <tr>
                <td class="fw-bold">{{ $item->name ?? $item->application_number ?? $item->transaction_number ?? 'Record' }}</td>
                <td>{{ $item->mobile ?? $item->category ?? 'N/A' }}</td>
                <td><span class="badge bg-label-primary">{{ $item->status ?? 'Active' }}</span></td>
              </tr>
              @empty
              <tr><td colspan="3" class="text-center py-3 text-muted">No records available for this report.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
