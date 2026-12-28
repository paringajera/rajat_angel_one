@php
$configData = Helper::appClasses();
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Angel One - Clients & MTF Management')

@section('content')
<div class="row g-6 mb-6">
  <div class="col-12">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="mb-1"><i class="ri-user-star-line me-2 text-primary"></i>Angel One Clients & MTF Directory</h4>
        <p class="text-muted mb-0">Browse master client profiles and active Margin Trading Facility (MTF) accounts.</p>
      </div>
      @if(auth()->user()?->isAdmin())
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-success shadow-sm" data-bs-toggle="modal" data-bs-target="#googleSheetModal">
          <i class="ri-google-fill me-1"></i> Fetch Google Sheet
        </button>
        <a href="{{ route('angel.import') }}" class="btn btn-primary shadow-sm">
          <i class="ri-upload-cloud-2-line me-1"></i> Import Clients Excel
        </a>
      </div>
      @endif
    </div>

    <div class="card">
      <div class="card-header border-bottom">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link {{ $tab === 'all' ? 'active' : '' }}" href="{{ route('angel.clients', ['tab' => 'all']) }}">
              <i class="ri-user-3-line me-1"></i> All Clients ({{ $clients->total() }})
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link {{ $tab === 'mtf' ? 'active' : '' }}" href="{{ route('angel.clients', ['tab' => 'mtf']) }}">
              <i class="ri-line-chart-line me-1 text-warning"></i> Active MTF Clients ({{ $mtfClients->total() }})
            </a>
          </li>
        </ul>
      </div>

      <div class="card-body pt-4">
        <!-- Search & Filter Form -->
        <form method="GET" action="{{ route('angel.clients') }}" class="row g-3 mb-4">
          <input type="hidden" name="tab" value="{{ $tab }}">
          <div class="col-md-5 col-lg-4">
            <div class="input-group">
              <span class="input-group-text"><i class="ri-search-line"></i></span>
              <input type="text" name="search" class="form-control" placeholder="Search Client Code or Name..." value="{{ request('search') }}">
            </div>
          </div>
          @if($tab === 'all' && count($statusList) > 0)
          <div class="col-md-4 col-lg-3">
            <select name="status" class="form-select" onchange="this.form.submit()">
              <option value="">-- Filter by Status --</option>
              @foreach($statusList as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
              @endforeach
            </select>
          </div>
          @endif
          <div class="col-md-3">
            <button type="submit" class="btn btn-secondary">Filter</button>
            @if(request('search') || request('status'))
              <a href="{{ route('angel.clients', ['tab' => $tab]) }}" class="btn btn-outline-danger">Reset</a>
            @endif
          </div>
        </form>

        @if($tab === 'all')
        <!-- All Clients Table -->
        <div class="table-responsive text-nowrap">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>Client Code</th>
                <th>Client Name</th>
                <th>Status</th>
                <th>Equity AUM</th>
                <th>MF AUM</th>
                <th>Ledger Balance</th>
                <th>Exchange</th>
                <th>Segment</th>
                <th>Account Type</th>
                <th>PAN/Aadhaar</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($clients as $c)
              <tr>
                <td>
                  <a href="{{ route('angel.clients.show', $c->id ?: $c->client_code) }}" class="badge bg-label-dark font-monospace fw-bold text-decoration-none">
                    {{ $c->client_code }}
                  </a>
                </td>
                <td class="fw-semibold">
                  <a href="{{ route('angel.clients.show', $c->id ?: $c->client_code) }}" class="text-body text-decoration-none d-block">
                    {{ $c->client_name ?? 'N/A' }}
                  </a>
                  @if($c->mobile)
                    <div class="mt-1">
                      <a href="https://wa.me/91{{ preg_replace('/[^\d]/', '', $c->mobile) }}" target="_blank" class="badge bg-label-success text-success font-monospace me-1 text-decoration-none" title="Chat on WhatsApp">
                        <i class="ri-whatsapp-line me-1"></i>{{ $c->mobile }}
                      </a>
                      <a href="tel:{{ $c->mobile }}" class="badge bg-label-secondary text-secondary text-decoration-none" title="Call">
                        <i class="ri-phone-line"></i>
                      </a>
                      @if($c->welcome_whatsapp_sent_at)
                        <span class="badge bg-label-info text-info ms-1" title="Welcome WhatsApp sent on {{ $c->welcome_whatsapp_sent_at->format('d M Y, h:i A') }}">
                          <i class="ri-checkbox-circle-fill me-1"></i>Welcome Sent
                        </span>
                      @endif
                    </div>
                  @endif
                </td>
                <td>
                  @if(strtolower($c->status) === 'active' || strtolower($c->status) === 'a')
                    <span class="badge bg-label-success">Active</span>
                  @elseif(strtolower($c->status) === 'deactive' || strtolower($c->status) === 'inactive')
                    <span class="badge bg-label-danger">Inactive</span>
                  @else
                    <span class="badge bg-label-info">{{ $c->status ?? 'Active' }}</span>
                  @endif
                </td>
                <td class="text-end fw-semibold">₹{{ number_format($c->equity_aum, 2) }}</td>
                <td class="text-end fw-semibold">₹{{ number_format($c->mf_aum, 2) }}</td>
                <td class="text-end">₹{{ number_format($c->ledger_balance, 2) }}</td>
                <td><span class="badge bg-label-secondary">{{ $c->exchange ?? 'NSE/BSE' }}</span></td>
                <td>{{ $c->segment ?? 'NSE_FO' }}</td>
                <td>{{ $c->account_type ?? 'Individual' }}</td>
                <td>
                  @if(strtolower($c->pan_aadhaar_seeded) === 'yes' || strtolower($c->pan_aadhaar_seeded) === 'y')
                    <span class="badge bg-label-success"><i class="ri-checkbox-circle-line me-1"></i>Seeded</span>
                  @else
                    <span class="badge bg-label-secondary">{{ $c->pan_aadhaar_seeded ?? 'N/A' }}</span>
                  @endif
                </td>
                <td class="text-center">
                  <a href="{{ route('angel.clients.show', $c->id ?: $c->client_code) }}" class="btn btn-sm btn-icon btn-label-primary rounded-circle" title="View Client Profile UI">
                    <i class="ri-eye-line"></i>
                  </a>
                </td>
              </tr>
              @empty
              <tr>
                <td colspan="11" class="text-center py-5 text-muted">No client records found. Use the Data Import Center to upload an "All Clients" Excel report.</td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="mt-4">
          {{ $clients->links() }}
        </div>

        @else
        <!-- Active MTF Clients Table -->
        <div class="table-responsive text-nowrap">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>Client Code</th>
                <th>Client Name</th>
                <th>MTF Book Size</th>
                <th>Commission Earned</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse($mtfClients as $m)
              <tr>
                <td><span class="badge bg-label-warning text-dark font-monospace fw-bold">{{ $m->client_code }}</span></td>
                <td class="fw-semibold">{{ $m->client_name ?? 'N/A' }}</td>
                <td class="text-end text-warning fw-bold">₹{{ number_format($m->mtf_book_size, 2) }}</td>
                <td class="text-end text-success fw-semibold">₹{{ number_format($m->commission_earned, 2) }}</td>
                <td><span class="badge bg-label-success">MTF Active</span></td>
              </tr>
              @empty
              <tr>
                <td colspan="5" class="text-center py-5 text-muted">No active MTF clients found. Upload an "Active MTF Clients" Excel report.</td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="mt-4">
          {{ $mtfClients->links() }}
        </div>
        @endif

      </div>
    </div>
  </div>
</div>

<!-- Fetch Google Sheet Modal -->
<div class="modal fade" id="googleSheetModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title text-white">
          <i class="ri-google-fill me-2"></i>Fetch & Ingest Clients from Google Sheet
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <p class="text-muted mb-3">
          Fetch live client entries directly from Google Sheet without Google API keys.
          Make sure your Google Sheet access is set to <strong>"Anyone with the link can view"</strong> or published to web.
        </p>

        <div id="gsAlertBox" class="d-none alert alert-dismissible fade show" role="alert">
          <span id="gsAlertMsg"></span>
        </div>

        <div class="mb-4">
          <label for="googleSheetUrl" class="form-label fw-bold">Google Sheet URL</label>
          <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="ri-link"></i></span>
            <input type="url" id="googleSheetUrl" class="form-control" placeholder="https://docs.google.com/spreadsheets/d/..." value="https://docs.google.com/spreadsheets/d/1kgkx_ccLvwsCNmQerqJr3yF6UsXgEwiKksobDBd8Gqs/edit?gid=0#gid=0">
          </div>
          <div class="form-text mt-2">
            Default Sheet: <code>https://docs.google.com/spreadsheets/d/1kgkx_ccLvwsCNmQerqJr3yF6UsXgEwiKksobDBd8Gqs/edit?gid=0#gid=0</code>
          </div>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" id="btnStartGsSync" class="btn btn-success px-4" onclick="syncFromGoogleSheet()">
          <i class="ri-download-cloud-2-line me-1" id="gsSyncIcon"></i>
          <span id="gsSyncText">Fetch Data & Insert in DB</span>
        </button>
      </div>
    </div>
  </div>
</div>

<script>
function syncFromGoogleSheet() {
  const url = document.getElementById('googleSheetUrl').value.trim();
  const btn = document.getElementById('btnStartGsSync');
  const icon = document.getElementById('gsSyncIcon');
  const text = document.getElementById('gsSyncText');
  const alertBox = document.getElementById('gsAlertBox');
  const alertMsg = document.getElementById('gsAlertMsg');

  if (!url) {
    alertBox.className = 'alert alert-danger show';
    alertMsg.innerText = 'Please enter a valid Google Sheet URL.';
    alertBox.classList.remove('d-none');
    return;
  }

  btn.disabled = true;
  icon.className = 'ri-loader-4-line spinner-border spinner-border-sm me-1';
  text.innerText = 'Fetching & Ingesting Data...';
  alertBox.classList.add('d-none');

  fetch("{{ route('angel.sync-google-sheet') }}", {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': '{{ csrf_token() }}',
      'Accept': 'application/json'
    },
    body: JSON.stringify({ sheet_url: url })
  })
  .then(res => res.json())
  .then(data => {
    btn.disabled = false;
    icon.className = 'ri-download-cloud-2-line me-1';
    text.innerText = 'Fetch Data & Insert in DB';

    alertBox.classList.remove('d-none');
    if (data.status === 'success') {
      alertBox.className = 'alert alert-success show';
      alertMsg.innerHTML = '<i class="ri-checkbox-circle-fill me-1"></i> ' + data.message;
      setTimeout(() => {
        window.location.reload();
      }, 2500);
    } else {
      alertBox.className = 'alert alert-danger show';
      alertMsg.innerHTML = '<i class="ri-error-warning-fill me-1"></i> ' + (data.message || 'An error occurred while fetching the sheet.');
    }
  })
  .catch(err => {
    btn.disabled = false;
    icon.className = 'ri-download-cloud-2-line me-1';
    text.innerText = 'Fetch Data & Insert in DB';

    alertBox.classList.remove('d-none');
    alertBox.className = 'alert alert-danger show';
    alertMsg.innerHTML = '<i class="ri-error-warning-fill me-1"></i> Connection error: ' + err.message;
  });
}
</script>
@endsection



