@extends('layouts/layoutMaster')

@section('title', 'CRM - Transactions Log')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Financial Transactions Log</h4>
    <p class="text-muted mb-0">Record Buy, Sell, SIP, IPO & Mutual Fund investment transactions</p>
  </div>
  <div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTxnModal"><i class="ri-add-line me-1"></i> Record Transaction</button>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- TRANSACTIONS TABLE -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Txn #</th>
          <th>Client Name</th>
          <th>Type</th>
          <th>Product</th>
          <th>Amount</th>
          <th>Revenue Shared</th>
          <th>Commission Payout</th>
          <th>Date</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        @forelse($transactions as $tx)
        <tr>
          <td class="fw-bold">{{ $tx->transaction_number }}</td>
          <td><a href="{{ route('crm.clients.show', $tx->client_id) }}" class="fw-semibold text-body">{{ $tx->client->name ?? 'N/A' }}</a></td>
          <td><span class="badge bg-label-info">{{ $tx->transaction_type }}</span></td>
          <td>{{ $tx->product->name ?? 'N/A' }}</td>
          <td class="fw-bold">₹{{ number_format($tx->amount) }}</td>
          <td class="text-success fw-bold">₹{{ number_format($tx->revenue_amount) }}</td>
          <td class="text-primary fw-bold">₹{{ number_format($tx->commission_amount) }}</td>
          <td>{{ \Carbon\Carbon::parse($tx->transaction_date)->format('d M, Y') }}</td>
          <td><span class="badge bg-label-success">{{ $tx->status }}</span></td>
        </tr>
        @empty
        <tr><td colspan="9" class="text-center py-4 text-muted">No transactions recorded.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $transactions->links() }}</div>
</div>

<!-- ADD TXN MODAL -->
<div class="modal fade" id="addTxnModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="{{ route('crm.transactions.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Record New Financial Transaction</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Client *</label>
              <select name="client_id" class="form-select" required>
                <option value="">Select Client...</option>
                @foreach($clients as $cl)
                <option value="{{ $cl->id }}">{{ $cl->name }} ({{ $cl->client_code }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Financial Product *</label>
              <select name="product_id" class="form-select" required>
                <option value="">Select Product...</option>
                @foreach($products as $prod)
                <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Transaction Type *</label>
              <select name="transaction_type" class="form-select" required>
                @foreach(['Buy', 'Sell', 'SIP', 'Redemption', 'IPO Application', 'FD', 'Insurance', 'Loan', 'Other'] as $tt)
                <option value="{{ $tt }}">{{ $tt }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Transaction Amount (₹) *</label>
              <input type="number" name="amount" class="form-control" required placeholder="50000">
            </div>
            <div class="col-md-6">
              <label class="form-label">Transaction Date</label>
              <input type="date" name="transaction_date" class="form-control" value="{{ date('Y-m-d') }}">
            </div>
            <div class="col-md-6">
              <label class="form-label">Reference Number</label>
              <input type="text" name="reference_number" class="form-control" placeholder="TXN-REF-100200">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Transaction</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
