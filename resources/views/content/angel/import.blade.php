@php
$configData = Helper::appClasses();
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Angel One - Data Import Center')

@section('content')
<div class="row g-6 mb-6">
  <div class="col-12">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h4 class="mb-1"><i class="ri-upload-cloud-2-line me-2 text-primary"></i>Angel One Data Import Center</h4>
        <p class="text-muted mb-0">Upload Excel (.xlsx / .csv) report exports from Angel One back-office systems for instant database ingestion.</p>
      </div>
    </div>

    <!-- Alert Banner for Feedback -->
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
      <i class="icon-base ri ri-checkbox-circle-fill icon-24px me-2"></i>
      <div>
        <strong>Import Successful!</strong> {{ session('success') }}
      </div>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
      <i class="icon-base ri ri-error-warning-fill icon-24px me-2"></i>
      <div>
        <strong>Import Error:</strong> {{ session('error') }}
      </div>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif
    <!-- 1-Click Google Sheet Fetch Card -->
    <div class="card mb-6 border-success border-2 shadow-sm">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col-md-8 mb-3 mb-md-0">
            <h5 class="mb-1 text-success fw-bold">
              <i class="icon-base ri ri-google-fill icon-24px me-2"></i>1-Click Fetch Data from Google Sheet (No API Key Required)
            </h5>
            <p class="text-muted small mb-0">
              Fetch client entries directly from Google Sheet link (<code>https://docs.google.com/spreadsheets/d/1kgkx_ccLvwsCNmQerqJr3yF6UsXgEwiKksobDBd8Gqs/...</code>) and upsert into database instantly.
            </p>
          </div>
          <div class="col-md-4 text-md-end">
            <button type="button" class="btn btn-success btn-lg px-4" data-bs-toggle="modal" data-bs-target="#googleSheetModal">
              <i class="icon-base ri ri-download-cloud-2-line icon-18px me-1"></i> Sync Google Sheet
            </button>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-6">
      <!-- Upload Zone Card -->
      <div class="col-lg-7">
        <div class="card h-100">
          <div class="card-header border-bottom">
            <h5 class="card-title mb-0"><i class="icon-base ri ri-file-upload-line icon-20px me-2 text-primary"></i>Upload Angel One Report File</h5>
          </div>
          <div class="card-body pt-5">
            <form id="angelUploadForm" action="{{ route('angel.import.upload') }}" method="POST" enctype="multipart/form-data">
              @csrf

              <!-- Select Report Type or Auto-detect -->
              <div class="mb-4">
                <label for="report_type" class="form-label fw-semibold">Report Format / Type</label>
                <select name="report_type" id="report_type" class="form-select form-select-lg">
                  <option value="auto" selected>✨ Auto-Detect Report Type (Recommended based on headers)</option>
                  <option value="clients">1. All Clients Report (Clients master & demographics)</option>
                  <option value="mtf_clients">2. Active MTF Clients Report (Margin book & commission)</option>
                  <option value="dp_holdings">3. Client DP Holdings Report (Stock demat holdings)</option>
                  <option value="mutual_fund_holdings">4. Scheme Holdings Report (Mutual Fund portfolios)</option>
                  <option value="revenue_drilldowns">5. Revenue Report Drilldown (Brokerage & sub-broker share)</option>
                </select>
                <div class="form-text mt-1">If left on Auto-Detect, the parser checks column headers automatically.</div>
              </div>

              <!-- Drag and Drop Box -->
              <div class="mb-4">
                <label class="form-label fw-semibold">Select Excel or CSV File</label>
                <div id="dropZone" class="border-2 border-dashed border-primary rounded p-5 text-center bg-body-tertiary style-dropzone position-relative cursor-pointer">
                  <input type="file" name="report_file" id="report_file" class="position-absolute top-0 start-0 w-100 h-100 opacity-0 cursor-pointer" accept=".xlsx,.csv,.txt" required onchange="handleFileSelected(this)">
                  <div id="dropZoneContent">
                    <i class="icon-base ri ri-upload-cloud-line icon-42px text-primary mb-2"></i>
                    <h5 class="mb-1">Drag and drop your Angel One report file here</h5>
                    <p class="text-muted small mb-2">Supports <strong>.xlsx</strong> and <strong>.csv</strong> files up to 50MB</p>
                    <span class="btn btn-sm btn-outline-primary">Browse File</span>
                  </div>
                  <div id="selectedFileInfo" class="d-none">
                    <i class="icon-base ri ri-file-excel-2-line icon-42px text-success mb-2"></i>
                    <h6 id="selectedFileName" class="fw-bold mb-1">file.xlsx</h6>
                    <p id="selectedFileSize" class="text-muted small mb-2">0 KB</p>
                    <span class="btn btn-sm btn-label-secondary">Change File</span>
                  </div>
                </div>
              </div>

              <!-- Submission Controls -->
              <div class="d-flex justify-content-between align-items-center">
                <button type="submit" id="btnSubmit" class="btn btn-primary btn-lg px-5">
                  <i class="icon-base ri ri-download-cloud-2-line icon-20px me-2"></i> Start Ingestion & Sync
                </button>
                <span class="text-muted small"><i class="icon-base ri ri-shield-check-line icon-16px text-success me-1"></i>Upsert protection enabled</span>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Supported Formats & Rules Card -->
      <div class="col-lg-5">
        <div class="card h-100">
          <div class="card-header border-bottom">
            <h5 class="card-title mb-0"><i class="icon-base ri ri-file-info-line icon-20px me-2 text-info"></i>Supported 5 Report Formats</h5>
          </div>
          <div class="card-body pt-4">
            <div class="accordion accordion-borderless" id="reportTypesAccordion">

              <div class="accordion-item mb-3 border rounded">
                <h2 class="accordion-header" id="headingOne">
                  <button class="accordion-button collapsed py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne">
                    <i class="icon-base ri ri-user-star-line icon-18px me-2 text-primary"></i> 1. All Clients Report
                  </button>
                </h2>
                <div id="collapseOne" class="accordion-collapse collapse" data-bs-parent="#reportTypesAccordion">
                  <div class="accordion-body small text-muted">
                    <strong>Expected Columns:</strong> Client Code, Client Name, Equity AUM, MF AUM, Ledger Balance, PAN/Aadhaar Seeded, Exchange, Segment, Account Type, Nominee Added.<br>
                    <strong>Upsert Rule:</strong> Keyed by <code>client_code</code>.
                  </div>
                </div>
              </div>

              <div class="accordion-item mb-3 border rounded">
                <h2 class="accordion-header" id="headingTwo">
                  <button class="accordion-button collapsed py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo">
                    <i class="icon-base ri ri-line-chart-line icon-18px me-2 text-warning"></i> 2. Active MTF Clients Report
                  </button>
                </h2>
                <div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#reportTypesAccordion">
                  <div class="accordion-body small text-muted">
                    <strong>Expected Columns:</strong> Client Code, Client Name, MTF Book Size, Commission Earned.<br>
                    <strong>Upsert Rule:</strong> Updates MTF book sizes keyed by <code>client_code</code>.
                  </div>
                </div>
              </div>

              <div class="accordion-item mb-3 border rounded">
                <h2 class="accordion-header" id="headingThree">
                  <button class="accordion-button collapsed py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree">
                    <i class="icon-base ri ri-stock-line icon-18px me-2 text-info"></i> 3. Client DP Holdings Report
                  </button>
                </h2>
                <div id="collapseThree" class="accordion-collapse collapse" data-bs-parent="#reportTypesAccordion">
                  <div class="accordion-body small text-muted">
                    <strong>Expected Columns:</strong> Client Code, Depository ID, Client Name, ISIN, Scrip Name, Holding Qty, Free Qty, Freeze Qty, Pledge Qty, Holding Value.<br>
                    <strong>Upsert Rule:</strong> Keyed by <code>client_code</code> + <code>isin</code>/<code>scrip_name</code>.
                  </div>
                </div>
              </div>

              <div class="accordion-item mb-3 border rounded">
                <h2 class="accordion-header" id="headingFour">
                  <button class="accordion-button collapsed py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour">
                    <i class="icon-base ri ri-funds-line icon-18px me-2 text-success"></i> 4. Scheme Holdings Report (MF)
                  </button>
                </h2>
                <div id="collapseFour" class="accordion-collapse collapse" data-bs-parent="#reportTypesAccordion">
                  <div class="accordion-body small text-muted">
                    <strong>Expected Columns:</strong> Client Code, Client Name, Scheme Code, Fund Name, ISIN, Units, Invested Value, Current Value, Avg Purchase Price, Unrealized PnL.<br>
                    <strong>Upsert Rule:</strong> Keyed by <code>client_code</code> + <code>scheme_code</code>/<code>isin</code>.
                  </div>
                </div>
              </div>

              <div class="accordion-item mb-3 border rounded">
                <h2 class="accordion-header" id="headingFive">
                  <button class="accordion-button collapsed py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFive">
                    <i class="icon-base ri ri-money-dollar-circle-line icon-18px me-2 text-danger"></i> 5. Revenue Report Drilldown
                  </button>
                </h2>
                <div id="collapseFive" class="accordion-collapse collapse" data-bs-parent="#reportTypesAccordion">
                  <div class="accordion-body small text-muted">
                    <strong>Expected Columns:</strong> Client Code, Client Name, Normal Brokerage, Additional Brokerage, iTrade Brokerage, iTrade Charges, Gross Revenue, Your Share, Angel's Share, Report Date.<br>
                    <strong>Upsert Rule:</strong> Keyed by <code>client_code</code> + <code>report_date</code>.
                  </div>
                </div>
              </div>

            </div>

            <!-- Current Database Record Totals -->
            <div class="p-3 bg-body-tertiary rounded mt-4">
              <h6 class="mb-2 fw-bold text-dark"><i class="icon-base ri ri-database-line icon-18px me-1"></i>Current Database Inventory</h6>
              <div class="row g-2 text-muted small">
                <div class="col-6">Clients: <strong>{{ number_format($stats['clients_count']) }}</strong></div>
                <div class="col-6">MTF Accounts: <strong>{{ number_format($stats['mtf_count']) }}</strong></div>
                <div class="col-6">DP Holdings: <strong>{{ number_format($stats['dp_count']) }}</strong></div>
                <div class="col-6">MF Holdings: <strong>{{ number_format($stats['mf_count']) }}</strong></div>
                <div class="col-12">Revenue Rows: <strong>{{ number_format($stats['revenue_count']) }}</strong></div>
              </div>
            </div>

          </div>
        </div>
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
          <i class="icon-base ri ri-google-fill icon-20px me-2"></i>Fetch & Ingest Clients from Google Sheet
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <p class="text-muted mb-3">
          Fetch live client data directly from Google Sheets without Google API keys.
          Make sure your Google Sheet access is set to <strong>"Anyone with the link can view"</strong> or published to web.
        </p>

        <div id="gsAlertBox" class="d-none alert alert-dismissible fade show" role="alert">
          <span id="gsAlertMsg"></span>
        </div>

        <div class="mb-4">
          <label for="googleSheetUrl" class="form-label fw-bold">Google Sheet URL</label>
          <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="icon-base ri ri-link icon-18px"></i></span>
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
          <i class="icon-base ri ri-download-cloud-2-line icon-18px me-1" id="gsSyncIcon"></i>
          <span id="gsSyncText">Fetch Data & Insert in DB</span>
        </button>
      </div>
    </div>
  </div>
</div>

<script>
function handleFileSelected(input) {
  if (input.files && input.files[0]) {
    const file = input.files[0];
    document.getElementById('dropZoneContent').classList.add('d-none');
    document.getElementById('selectedFileInfo').classList.remove('d-none');
    document.getElementById('selectedFileName').textContent = file.name;
    document.getElementById('selectedFileSize').textContent = (file.size / 1024).toFixed(1) + ' KB';
  }
}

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
      }, 1500);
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

