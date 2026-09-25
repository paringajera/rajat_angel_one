@extends('layouts/layoutMaster')

@section('title', 'CRM - Commission Payouts')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Partner Commission & Payout Management</h4>
    <p class="text-muted mb-0">Approve and settle commission payouts for sub-brokers and referral partners</p>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="row g-4 mb-4">
  <div class="col-md-4">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 text-success">₹{{ number_format($earnedCommission) }}</h4>
      <small class="text-muted">Total Approved Commission</small>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 text-warning">₹{{ number_format($pendingCommission) }}</h4>
      <small class="text-muted">Pending Approval</small>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card p-3 text-center border">
      <h4 class="mb-0 text-primary">₹{{ number_format($paidCommission) }}</h4>
      <small class="text-muted">Settled / Paid Commission</small>
    </div>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Partner</th>
          <th>Client</th>
          <th>Product</th>
          <th>Commission Rate</th>
          <th>Commission Payout</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($commissions as $cm)
        <tr>
          <td class="fw-bold"><a href="{{ route('crm.partners.show', $cm->partner_id) }}">{{ $cm->partner->name ?? 'N/A' }}</a></td>
          <td>{{ $cm->client->name ?? 'N/A' }}</td>
          <td><span class="badge bg-label-info">{{ $cm->product->name ?? 'N/A' }}</span></td>
          <td>{{ $cm->commission_type == 'Percentage' ? $cm->commission_rate . '%' : '₹' . number_format($cm->commission_rate) }}</td>
          <td class="fw-bold text-success">₹{{ number_format($cm->commission_amount) }}</td>
          <td>
            @if($cm->status == 'Paid')
            <span class="badge bg-label-success">Paid</span>
            @elseif($cm->status == 'Approved')
            <span class="badge bg-label-primary">Approved</span>
            @else
            <span class="badge bg-label-warning">Pending</span>
            @endif
          </td>
          <td>
            @if($cm->status == 'Pending')
            <form action="{{ route('crm.commissions.update-status', $cm->id) }}" method="POST" class="d-inline">
              @csrf
              <input type="hidden" name="status" value="Approved">
              <button type="submit" class="btn btn-sm btn-primary">Approve</button>
            </form>
            @elseif($cm->status == 'Approved')
            <form action="{{ route('crm.commissions.update-status', $cm->id) }}" method="POST" class="d-inline">
              @csrf
              <input type="hidden" name="status" value="Paid">
              <button type="submit" class="btn btn-sm btn-success">Mark Paid</button>
            </form>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center py-4 text-muted">No commission records found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $commissions->links() }}</div>
</div>
@endsection
