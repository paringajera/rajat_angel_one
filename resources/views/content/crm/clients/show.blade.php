@extends('layouts/layoutMaster')

@section('title', 'Client 360° Profile: ' . $client->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Client 360° Profile: {{ $client->name }}</h4>
    <p class="text-muted mb-0">Client Code: <strong>{{ $client->client_code }}</strong> | Trading Code: <span class="badge bg-label-primary">{{ $client->trading_client_code ?? 'Not Activated' }}</span></p>
  </div>
  <div>
    <a href="{{ route('crm.clients.index') }}" class="btn btn-outline-secondary me-2"><i class="ri-arrow-left-line me-1"></i> Back to Clients</a>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editClientModal"><i class="ri-edit-line me-1"></i> Edit Profile</button>
  </div>
</div>

<!-- CLIENT SUMMARY BANNER -->
<div class="card mb-4">
  <div class="card-body">
    <div class="row align-items-center g-3">
      <div class="col-md-2 text-center border-end">
        <div class="avatar avatar-xl mx-auto mb-2">
          <span class="avatar-initial rounded-circle bg-label-primary fs-2"><i class="ri-user-star-line"></i></span>
        </div>
        <h6 class="mb-0">{{ $client->name }}</h6>
        <small class="text-muted">{{ $client->city ?? 'India' }}</small>
      </div>
      <div class="col-md-10">
        <div class="row text-center g-3">
          <div class="col-md-2 border-end">
            <h6 class="mb-0 text-success">₹{{ number_format($client->total_aum) }}</h6>
            <small class="text-muted">Total AUM</small>
          </div>
          <div class="col-md-2 border-end">
            <h6 class="mb-0">{{ $client->kyc_status }}</h6>
            <small class="text-muted">KYC Compliance</small>
          </div>
          <div class="col-md-3 border-end">
            <h6 class="mb-0">{{ $client->rm->name ?? 'Unassigned' }}</h6>
            <small class="text-muted">Assigned RM</small>
          </div>
          <div class="col-md-3 border-end">
            <h6 class="mb-0">{{ $client->partner->name ?? 'Direct' }}</h6>
            <small class="text-muted">Financial Partner</small>
          </div>
          <div class="col-md-2">
            <span class="badge bg-label-success fs-6">{{ $client->status }}</span>
            <div><small class="text-muted">Status</small></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- CLIENT 360 NAV TABS -->
<div class="nav-align-top mb-4">
  <ul class="nav nav-tabs nav-fill" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-overview"><i class="ri-dashboard-line me-1"></i> Overview</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-kyc"><i class="ri-shield-check-line me-1"></i> KYC & Compliance</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-trading"><i class="ri-bank-card-line me-1"></i> Demat & Trading</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-bank"><i class="ri-building-4-line me-1"></i> Bank Details</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-applications"><i class="ri-file-text-line me-1"></i> Applications ({{ $client->applications->count() }})</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-transactions"><i class="ri-exchange-line me-1"></i> Transactions ({{ $client->transactions->count() }})</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-portfolio"><i class="ri-pie-chart-line me-1"></i> Portfolio</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-documents"><i class="ri-folder-open-line me-1"></i> Documents ({{ $client->documents->count() }})</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-service"><i class="ri-customer-service-line me-1"></i> Service Tickets ({{ $client->serviceRequests->count() }})</button></li>
  </ul>

  <div class="tab-content">
    <!-- TAB 1: OVERVIEW & PERSONAL -->
    <div class="tab-pane fade show active" id="tab-overview">
      <div class="row g-4">
        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Personal & Contact Info</h5></div>
            <div class="card-body">
              <p><strong>Full Name:</strong> {{ $client->name }}</p>
              <p><strong>Mobile:</strong> {{ $client->mobile }}</p>
              <p><strong>Email:</strong> {{ $client->email ?? 'N/A' }}</p>
              <p><strong>Gender / DOB:</strong> {{ $client->gender ?? 'N/A' }} | {{ $client->dob ?? 'N/A' }}</p>
              <p><strong>City & State:</strong> {{ $client->city ?? 'N/A' }}, {{ $client->state ?? 'N/A' }}</p>
              <p><strong>Full Address:</strong> {{ $client->address ?? 'N/A' }} (Pincode: {{ $client->pincode ?? 'N/A' }})</p>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Financial Profile</h5></div>
            <div class="card-body">
              <p><strong>PAN Number:</strong> <span class="fw-bold text-primary">{{ $client->pan ?? 'N/A' }}</span></p>
              <p><strong>Aadhaar Last 4:</strong> {{ $client->aadhaar_last4 ?? 'N/A' }}</p>
              <p><strong>Occupation:</strong> {{ $client->occupation ?? 'N/A' }}</p>
              <p><strong>Annual Income:</strong> {{ $client->annual_income ?? 'N/A' }}</p>
              <p><strong>Risk Profile:</strong> <span class="badge bg-label-info">{{ $client->risk_profile }}</span></p>
              <p><strong>Current AUM:</strong> <span class="fw-bold text-success">₹{{ number_format($client->total_aum) }}</span></p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 2: KYC -->
    <div class="tab-pane fade" id="tab-kyc">
      <div class="card">
        <div class="card-header"><h5 class="mb-0">KYC Verification Status</h5></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <div class="p-3 border rounded">
                <h6>PAN Verification</h6>
                <span class="badge bg-label-success">{{ $client->kyc->pan_status ?? 'Verified' }}</span>
              </div>
            </div>
            <div class="col-md-4">
              <div class="p-3 border rounded">
                <h6>Address Proof</h6>
                <span class="badge bg-label-success">{{ $client->kyc->address_status ?? 'Verified' }}</span>
              </div>
            </div>
            <div class="col-md-4">
              <div class="p-3 border rounded">
                <h6>Bank Verification</h6>
                <span class="badge bg-label-success">{{ $client->kyc->bank_status ?? 'Verified' }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 3: TRADING & DEMAT -->
    <div class="tab-pane fade" id="tab-trading">
      <div class="card">
        <div class="card-header"><h5 class="mb-0">Angel Broking Trading & Demat Account</h5></div>
        <div class="card-body">
          <p><strong>Angel One Trading Code:</strong> <span class="badge bg-label-primary fs-6">{{ $client->trading_client_code ?? 'Not Activated' }}</span></p>
          <p><strong>DP ID:</strong> {{ $client->dp_id ?? 'IN300123' }}</p>
          <p><strong>Demat Account No:</strong> {{ $client->demat_account_no ?? '1208160012345678' }}</p>
        </div>
      </div>
    </div>

    <!-- TAB 4: BANK DETAILS -->
    <div class="tab-pane fade" id="tab-bank">
      <div class="card">
        <div class="card-header"><h5 class="mb-0">Linked Bank Account</h5></div>
        <div class="card-body">
          <p><strong>Bank Name:</strong> {{ $client->bank_name ?? 'N/A' }}</p>
          <p><strong>Account Number:</strong> {{ $client->bank_account_no ?? 'N/A' }}</p>
          <p><strong>IFSC Code:</strong> {{ $client->bank_ifsc ?? 'N/A' }}</p>
        </div>
      </div>
    </div>

    <!-- TAB 5: APPLICATIONS -->
    <div class="tab-pane fade" id="tab-applications">
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr><th>App #</th><th>Product</th><th>Amount</th><th>Status</th><th>Date</th></tr>
            </thead>
            <tbody>
              @forelse($client->applications as $app)
              <tr>
                <td>{{ $app->application_number }}</td>
                <td>{{ $app->product->name ?? 'N/A' }}</td>
                <td>₹{{ number_format($app->amount) }}</td>
                <td><span class="badge bg-label-primary">{{ $app->status }}</span></td>
                <td>{{ $app->created_at->format('d M, Y') }}</td>
              </tr>
              @empty
              <tr><td colspan="5" class="text-center py-3 text-muted">No applications found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- TAB 6: TRANSACTIONS -->
    <div class="tab-pane fade" id="tab-transactions">
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr><th>Txn #</th><th>Type</th><th>Product</th><th>Amount</th><th>Date</th></tr>
            </thead>
            <tbody>
              @forelse($client->transactions as $tx)
              <tr>
                <td>{{ $tx->transaction_number }}</td>
                <td><span class="badge bg-label-info">{{ $tx->transaction_type }}</span></td>
                <td>{{ $tx->product->name ?? 'N/A' }}</td>
                <td>₹{{ number_format($tx->amount) }}</td>
                <td>{{ \Carbon\Carbon::parse($tx->transaction_date)->format('d M, Y') }}</td>
              </tr>
              @empty
              <tr><td colspan="5" class="text-center py-3 text-muted">No transactions found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- TAB 7: PORTFOLIO -->
    <div class="tab-pane fade" id="tab-portfolio">
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr><th>Asset Name</th><th>Category</th><th>Invested Value</th><th>Current Value</th><th>P&L</th></tr>
            </thead>
            <tbody>
              @forelse($client->portfolios as $pf)
              <tr>
                <td class="fw-bold">{{ $pf->asset_name }}</td>
                <td><span class="badge bg-label-secondary">{{ $pf->asset_category }}</span></td>
                <td>₹{{ number_format($pf->invested_value) }}</td>
                <td class="fw-bold">₹{{ number_format($pf->current_value) }}</td>
                <td class="{{ $pf->profit_loss >= 0 ? 'text-success' : 'text-danger' }} fw-bold">
                  {{ $pf->profit_loss >= 0 ? '+' : '' }}₹{{ number_format($pf->profit_loss) }}
                </td>
              </tr>
              @empty
              <tr><td colspan="5" class="text-center py-3 text-muted">No active portfolio holdings.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- TAB 8: DOCUMENTS -->
    <div class="tab-pane fade" id="tab-documents">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Uploaded Documents</h5>
          <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#uploadDocModal"><i class="ri-upload-2-line me-1"></i> Upload Document</button>
        </div>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr><th>Document Type</th><th>Title</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
              @forelse($client->documents as $doc)
              <tr>
                <td><span class="badge bg-label-primary">{{ $doc->document_type }}</span></td>
                <td>{{ $doc->title }}</td>
                <td><span class="badge bg-label-success">{{ $doc->status }}</span></td>
                <td>
                  <a href="{{ route('crm.documents.download', $doc->id) }}" class="btn btn-sm btn-outline-secondary"><i class="ri-download-line"></i> Download</a>
                </td>
              </tr>
              @empty
              <tr><td colspan="4" class="text-center py-3 text-muted">No documents uploaded.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- TAB 9: SERVICE REQUESTS -->
    <div class="tab-pane fade" id="tab-service">
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr><th>Ticket #</th><th>Category</th><th>Subject</th><th>Priority</th><th>Status</th></tr>
            </thead>
            <tbody>
              @forelse($client->serviceRequests as $sr)
              <tr>
                <td>{{ $sr->ticket_number }}</td>
                <td>{{ $sr->category }}</td>
                <td>{{ $sr->subject }}</td>
                <td><span class="badge bg-label-warning">{{ $sr->priority }}</span></td>
                <td><span class="badge bg-label-primary">{{ $sr->status }}</span></td>
              </tr>
              @empty
              <tr><td colspan="5" class="text-center py-3 text-muted">No service tickets recorded.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
</div>

<!-- UPLOAD DOC MODAL -->
<div class="modal fade" id="uploadDocModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('crm.documents.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="client_id" value="{{ $client->id }}">
        <div class="modal-header">
          <h5 class="modal-title">Upload Document for {{ $client->name }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Document Type</label>
            <select name="document_type" class="form-select" required>
              <option value="PAN">PAN Card</option>
              <option value="Aadhaar">Aadhaar Card</option>
              <option value="Address Proof">Address Proof</option>
              <option value="Bank Proof">Bank Proof / Cancelled Cheque</option>
              <option value="KYC">KYC Form</option>
              <option value="Agreement">Client Agreement</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Document Title</label>
            <input type="text" name="title" class="form-control" required placeholder="e.g. Client PAN Copy">
          </div>
          <div class="mb-3">
            <label class="form-label">File Upload (PDF/Image)</label>
            <input type="file" name="file" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Upload</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
