@extends('layouts/layoutMaster')

@section('title', 'Application Details - ' . $application->application_number)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Application #: {{ $application->application_number }}</h4>
    <p class="text-muted mb-0">Client: <strong>{{ $application->client->name ?? 'N/A' }}</strong> | Status: <span class="badge bg-label-primary">{{ $application->status }}</span></p>
  </div>
  <div>
    <a href="{{ route('crm.applications.index') }}" class="btn btn-outline-secondary me-2"><i class="ri-arrow-left-line me-1"></i> Back to Applications</a>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="row g-4">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header"><h5 class="mb-0">Application & Product Information</h5></div>
      <div class="card-body">
        <p><strong>Product Name:</strong> {{ $application->product->name ?? 'N/A' }}</p>
        <p><strong>Category:</strong> {{ $application->product->category ?? 'N/A' }}</p>
        <p><strong>Provider:</strong> {{ $application->product->provider ?? 'Angel One' }}</p>
        <p><strong>Investment Amount:</strong> <span class="fw-bold text-success fs-5">₹{{ number_format($application->amount) }}</span></p>
        <p><strong>Reference Number:</strong> {{ $application->reference_number ?? 'N/A' }}</p>
        <p><strong>Application Date:</strong> {{ \Carbon\Carbon::parse($application->application_date)->format('d M, Y') }}</p>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header"><h5 class="mb-0">Update Lifecycle Status</h5></div>
      <div class="card-body">
        <form action="{{ route('crm.applications.update-status', $application->id) }}" method="POST">
          @csrf
          <div class="mb-3">
            <label class="form-label">Application Status</label>
            <select name="status" class="form-select">
              @foreach(['New', 'Submitted', 'Documents Pending', 'KYC Pending', 'Under Review', 'Approved', 'Rejected', 'Completed', 'Cancelled'] as $st)
              <option value="{{ $st }}" {{ $application->status == $st ? 'selected' : '' }}>{{ $st }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Remarks / Operational Notes</label>
            <textarea name="remarks" class="form-control" rows="3">{{ $application->remarks }}</textarea>
          </div>
          <button type="submit" class="btn btn-primary w-100"><i class="ri-check-double-line me-1"></i> Update Status</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
