@extends('layouts/layoutMaster')

@section('title', 'CRM - KYC & Compliance')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">KYC Compliance & Regulatory Audit</h4>
    <p class="text-muted mb-0">C-KYC, KRA, PAN validation and risk profile classifications</p>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="row g-4 mb-4">
  <div class="col-md-3">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 text-warning">{{ $pendingKyc }}</h4>
      <small class="text-muted">KYC Pending</small>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 text-info">{{ $submittedKyc }}</h4>
      <small class="text-muted">Submitted to KRA</small>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 text-success">{{ $verifiedKyc }}</h4>
      <small class="text-muted">KYC Verified</small>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 text-danger">{{ $rejectedKyc }}</h4>
      <small class="text-muted">KYC Rejected</small>
    </div>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Client Name</th>
          <th>PAN Status</th>
          <th>Address Verification</th>
          <th>Bank Account Proof</th>
          <th>Risk Profile</th>
          <th>KYC Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($kycList as $kyc)
        <tr>
          <td class="fw-bold"><a href="{{ route('crm.clients.show', $kyc->client_id) }}">{{ $kyc->client->name ?? 'N/A' }}</a></td>
          <td><span class="badge bg-label-success">{{ $kyc->pan_status }}</span></td>
          <td><span class="badge bg-label-success">{{ $kyc->address_status }}</span></td>
          <td><span class="badge bg-label-success">{{ $kyc->bank_status }}</span></td>
          <td><span class="badge bg-label-info">{{ $kyc->risk_profile }}</span></td>
          <td><span class="badge bg-label-primary">{{ $kyc->kyc_status }}</span></td>
          <td>
            @if($kyc->kyc_status != 'Verified')
            <form action="{{ route('crm.kyc.update-status', $kyc->id) }}" method="POST" class="d-inline">
              @csrf
              <input type="hidden" name="kyc_status" value="Verified">
              <button type="submit" class="btn btn-sm btn-success"><i class="ri-shield-check-line me-1"></i> Verify KYC</button>
            </form>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center py-4 text-muted">No KYC records found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $kycList->links() }}</div>
</div>
@endsection
