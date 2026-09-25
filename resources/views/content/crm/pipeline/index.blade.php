@extends('layouts/layoutMaster')

@section('title', 'CRM - Sales Pipeline')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Sales Pipeline</h4>
    <p class="text-muted mb-0">Visual deal funnel & stage-by-stage prospect progression</p>
  </div>
  <div>
    <a href="{{ route('crm.prospects.index') }}" class="btn btn-outline-secondary me-2"><i class="ri-list-check me-1"></i> List View</a>
  </div>
</div>

<div class="row flex-nowrap overflow-auto pb-4 g-3">
  @foreach($pipeline as $stage => $data)
  <div class="col-md-3" style="min-width: 320px;">
    <div class="card bg-light h-100 border">
      <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 border-bottom">
        <h6 class="mb-0 fw-bold">{{ $stage }}</h6>
        <span class="badge bg-label-primary rounded-pill">{{ $data['count'] }}</span>
      </div>
      <div class="card-body p-2">
        <div class="text-muted small mb-2 text-end">Value: <strong class="text-success">₹{{ number_format($data['total_value']) }}</strong></div>
        
        @forelse($data['items'] as $item)
        <div class="card mb-2 shadow-sm border">
          <div class="card-body p-3">
            <h6 class="mb-1 text-primary">{{ $item->name }}</h6>
            <div class="small text-muted mb-2"><i class="ri-phone-line me-1"></i>{{ $item->mobile }}</div>
            <div class="d-flex justify-content-between align-items-center">
              <span class="badge bg-label-secondary small">{{ $item->product->name ?? 'General' }}</span>
              <span class="fw-bold text-success">₹{{ number_format($item->expected_investment) }}</span>
            </div>
            <div class="mt-2 text-muted small"><i class="ri-user-follow-line me-1"></i>RM: {{ $item->rm->name ?? 'Unassigned' }}</div>
          </div>
        </div>
        @empty
        <div class="text-center py-4 text-muted small">No deals in this stage</div>
        @endforelse
      </div>
    </div>
  </div>
  @endforeach
</div>
@endsection
