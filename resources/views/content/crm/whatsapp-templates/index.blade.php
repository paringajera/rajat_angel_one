@extends('layouts/layoutMaster')

@section('title', 'Gupshup WhatsApp Template Manager')

@section('content')
<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">
      <i class="icon-base ri ri-whatsapp-line text-success icon-24px me-2"></i>Gupshup WhatsApp Template Manager
    </h4>
    <p class="text-muted mb-0">Synchronize, inspect, and manage pre-approved WhatsApp message templates from Gupshup Gateway</p>
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createTemplateModal">
      <i class="icon-base ri ri-add-circle-line icon-18px me-1"></i> Submit Template for Approval
    </button>
    <a href="{{ route('crm.whatsapp.index') }}" class="btn btn-outline-secondary">
      <i class="icon-base ri ri-chat-3-line icon-18px me-1"></i> WhatsApp Inbox
    </a>
    <form action="{{ route('crm.whatsapp.templates.sync') }}" method="POST" id="syncAllForm" class="d-inline">
      @csrf
      <button type="submit" class="btn btn-primary" id="btnSyncAll">
        <i class="icon-base ri ri-refresh-line icon-18px me-1" id="iconSyncAll"></i> Sync Templates
      </button>
    </form>
  </div>
</div>

<!-- ALERTS -->
@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  <i class="icon-base ri ri-checkbox-circle-line icon-20px me-2"></i>{{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible mb-4" role="alert">
  <i class="icon-base ri ri-error-warning-line icon-20px me-2"></i>{{ session('error') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- SUMMARY METRICS -->
<div class="row g-4 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card card-border-shadow-primary h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <div class="avatar me-3">
            <span class="avatar-initial rounded bg-label-primary"><i class="icon-base ri ri-file-list-3-line icon-24px"></i></span>
          </div>
          <div>
            <h4 class="mb-0">{{ number_format($totalCount) }}</h4>
            <small class="text-muted">Total Local Templates</small>
          </div>
        </div>
        <div class="text-muted fs-tiny mt-2">
          <i class="icon-base ri ri-time-line icon-14px me-1"></i>Last Synced: {{ $lastSyncedAt ? (is_string($lastSyncedAt) ? \Carbon\Carbon::parse($lastSyncedAt)->diffForHumans() : $lastSyncedAt->diffForHumans()) : 'Never' }}
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card card-border-shadow-success h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <div class="avatar me-3">
            <span class="avatar-initial rounded bg-label-success"><i class="icon-base ri ri-checkbox-circle-line icon-24px"></i></span>
          </div>
          <div>
            <h4 class="mb-0 text-success">{{ number_format($approvedCount) }}</h4>
            <small class="text-muted">Approved Templates</small>
          </div>
        </div>
        <small class="text-success fw-semibold">Ready for messaging</small>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card card-border-shadow-warning h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <div class="avatar me-3">
            <span class="avatar-initial rounded bg-label-warning"><i class="icon-base ri ri-time-line icon-24px"></i></span>
          </div>
          <div>
            <h4 class="mb-0 text-warning">{{ number_format($pendingCount) }}</h4>
            <small class="text-muted">Pending Review</small>
          </div>
        </div>
        <small class="text-warning fw-semibold">Awaiting Gupshup/Meta approval</small>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card card-border-shadow-danger h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <div class="avatar me-3">
            <span class="avatar-initial rounded bg-label-danger"><i class="icon-base ri ri-close-circle-line icon-24px"></i></span>
          </div>
          <div>
            <h4 class="mb-0 text-danger">{{ number_format($rejectedCount) }}</h4>
            <small class="text-muted">Rejected Templates</small>
          </div>
        </div>
        <small class="text-danger fw-semibold">Requires content revision</small>
      </div>
    </div>
  </div>
</div>

<!-- SEARCH & FILTER BAR -->
<div class="card mb-4">
  <div class="card-body">
    <form method="GET" action="{{ route('crm.whatsapp.templates.index') }}">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label text-muted fs-tiny fw-semibold">Search Template</label>
          <div class="input-group">
            <span class="input-group-text"><i class="icon-base ri ri-search-line"></i></span>
            <input type="text" name="search" class="form-control" placeholder="Search by name, ID or body text..." value="{{ request('search') }}">
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label text-muted fs-tiny fw-semibold">Status Filter</label>
          <select name="status" class="form-select">
            <option value="">All Statuses</option>
            <option value="APPROVED" {{ request('status') == 'APPROVED' ? 'selected' : '' }}>APPROVED</option>
            <option value="PENDING" {{ request('status') == 'PENDING' ? 'selected' : '' }}>PENDING</option>
            <option value="REJECTED" {{ request('status') == 'REJECTED' ? 'selected' : '' }}>REJECTED</option>
            <option value="DISABLED" {{ request('status') == 'DISABLED' ? 'selected' : '' }}>DISABLED</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label text-muted fs-tiny fw-semibold">Category Filter</label>
          <select name="category" class="form-select">
            <option value="">All Categories</option>
            <option value="UTILITY" {{ request('category') == 'UTILITY' ? 'selected' : '' }}>UTILITY</option>
            <option value="MARKETING" {{ request('category') == 'MARKETING' ? 'selected' : '' }}>MARKETING</option>
            <option value="AUTHENTICATION" {{ request('category') == 'AUTHENTICATION' ? 'selected' : '' }}>AUTHENTICATION</option>
          </select>
        </div>
        <div class="col-md-2 d-flex align-items-end gap-2">
          <button type="submit" class="btn btn-primary w-100"><i class="icon-base ri ri-filter-line me-1"></i> Filter</button>
          <a href="{{ route('crm.whatsapp.templates.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="icon-base ri ri-refresh-line"></i></a>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- TEMPLATES TABLE -->
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0 fw-semibold">Template Library</h5>
    <span class="badge bg-label-secondary">Gupshup App: {{ $gupshupConfig['app_name'] ?: 'Configured' }}</span>
  </div>

  <div class="table-responsive text-nowrap">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Template Name / ID</th>
          <th>Category</th>
          <th>Language</th>
          <th>Type</th>
          <th>Status</th>
          <th>Quality</th>
          <th>Variables</th>
          <th>Last Synced</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody class="table-border-bottom-0">
        @forelse($templates as $tpl)
        <tr>
          <td>
            <div class="d-flex align-items-center">
              <div class="avatar avatar-sm me-2">
                <span class="avatar-initial rounded bg-label-success"><i class="icon-base ri ri-whatsapp-line"></i></span>
              </div>
              <div>
                <strong class="d-block text-dark">{{ $tpl->template_name }}</strong>
                <small class="text-muted">ID: <code>{{ $tpl->gupshup_template_id }}</code></small>
              </div>
            </div>
          </td>
          <td>
            <span class="badge bg-label-info">{{ $tpl->category ?: 'UTILITY' }}</span>
          </td>
          <td>
            <span class="text-uppercase fw-semibold fs-tiny"><i class="icon-base ri ri-global-line me-1"></i>{{ $tpl->language_code ?: 'en' }}</span>
          </td>
          <td>
            <small class="text-muted">{{ $tpl->template_type ?: 'TEXT' }}</small>
            @if(!empty($tpl->media_url))
              <a href="{{ $tpl->media_url }}" target="_blank" class="badge bg-label-success ms-1 fs-tiny" title="View Template Image / Media">
                <i class="icon-base ri ri-image-line"></i> Media
              </a>
            @endif
          </td>
          <td>
            <span class="badge {{ $tpl->status_badge_class }}">
              {{ strtoupper($tpl->status) }}
            </span>
          </td>
          <td>
            <small class="text-muted">{{ $tpl->quality ?: 'GREEN / HIGH' }}</small>
          </td>
          <td>
            @if(!empty($tpl->variable_list))
              @foreach(array_slice($tpl->variable_list, 0, 3) as $var)
                <span class="badge bg-label-primary fs-tiny me-1">\{\{ {{ $var }} \}\}</span>
              @endforeach
              @if(count($tpl->variable_list) > 3)
                <span class="badge bg-label-secondary fs-tiny">+{{ count($tpl->variable_list) - 3 }} more</span>
              @endif
            @else
              <span class="text-muted fs-tiny">None</span>
            @endif
          </td>
          <td>
            <small class="text-muted">{{ $tpl->last_synced_at ? $tpl->last_synced_at->format('M d, Y h:i A') : 'N/A' }}</small>
          </td>
          <td class="text-end text-nowrap">
            @if(strtoupper($tpl->status) === 'APPROVED')
              <button type="button" class="btn btn-sm btn-success me-1 btn-test-template" data-id="{{ $tpl->id }}" title="Send Test Message to a Phone Number">
                <i class="icon-base ri ri-send-plane-fill me-1"></i> Test
              </button>
            @endif
            <button type="button" class="btn btn-sm btn-outline-info me-1 btn-view-template" data-id="{{ $tpl->id }}" title="View Details">
              <i class="icon-base ri ri-eye-line me-1"></i> View
            </button>
            <form action="{{ route('crm.whatsapp.templates.sync_one', $tpl->id) }}" method="POST" class="d-inline form-sync-one">
              @csrf
              <button type="submit" class="btn btn-sm btn-outline-secondary" title="Sync Single Template">
                <i class="icon-base ri ri-refresh-line"></i>
              </button>
            </form>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="9" class="text-center py-5">
            <i class="icon-base ri ri-file-search-line fs-1 text-muted d-block mb-2"></i>
            <h6 class="text-muted">No WhatsApp templates found in local database.</h6>
            <p class="text-muted fs-small mb-3">Click the "Sync Templates" button above to fetch live templates from Gupshup Gateway.</p>
            <form action="{{ route('crm.whatsapp.templates.sync') }}" method="POST" class="d-inline">
              @csrf
              <button type="submit" class="btn btn-primary btn-sm">
                <i class="icon-base ri ri-refresh-line me-1"></i> Sync Live Templates
              </button>
            </form>
          </td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($templates->hasPages())
  <div class="card-footer d-flex justify-content-end">
    {{ $templates->links() }}
  </div>
  @endif
</div>

<!-- VIEW TEMPLATE MODAL -->
<div class="modal fade" id="viewTemplateModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-light">
        <h5 class="modal-title fw-bold" id="modalTplTitle">
          <i class="icon-base ri ri-whatsapp-line text-success me-2"></i>Template Details
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="modalLoadingSpinner" class="text-center py-4">
          <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading template details...</span>
          </div>
          <p class="text-muted mt-2 mb-0">Fetching template metadata...</p>
        </div>

        <div id="modalTplContent" style="display: none;">
          <!-- TEMPLATE META SUMMARY -->
          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label class="form-label text-muted fs-tiny fw-semibold">Template Name</label>
              <div class="fw-bold text-dark fs-5" id="tplDetailName">-</div>
              <small class="text-muted">Gupshup ID: <code id="tplDetailGupshupId">-</code></small>
            </div>
            <div class="col-md-3">
              <label class="form-label text-muted fs-tiny fw-semibold">Status</label>
              <div><span class="badge" id="tplDetailStatusBadge">-</span></div>
            </div>
            <div class="col-md-3">
              <label class="form-label text-muted fs-tiny fw-semibold">Category & Language</label>
              <div>
                <span class="badge bg-label-info me-1" id="tplDetailCategory">-</span>
                <span class="badge bg-label-secondary" id="tplDetailLanguage">-</span>
              </div>
            </div>
          </div>

          <!-- REJECTION REASON IF PRESENT -->
          <div id="rejectionSection" class="alert alert-danger mb-4" style="display: none;">
            <strong class="d-block mb-1"><i class="icon-base ri ri-error-warning-line me-1"></i> Rejection Reason from Meta / Gupshup:</strong>
            <span id="tplDetailRejectionReason">-</span>
          </div>

          <!-- TEMPLATE CONTENT CARD (PREVIEW) -->
          <div class="card bg-light border mb-4">
            <div class="card-header bg-white border-bottom py-2">
              <small class="fw-semibold text-uppercase text-muted"><i class="icon-base ri ri-message-2-line me-1"></i> WhatsApp Message Preview</small>
            </div>
            <div class="card-body py-3">
              <!-- HEADER MEDIA (IMAGE / VIDEO / DOCUMENT) -->
              <div id="tplMediaHeaderBox" class="mb-3 text-center" style="display: none;">
                <img id="tplHeaderImg" src="" class="img-fluid rounded border shadow-sm" style="max-height: 220px; max-width: 100%; object-fit: contain;" alt="Template Image">
                <video id="tplHeaderVideo" controls class="rounded border w-100" style="max-height: 220px; display: none;"></video>
                <div id="tplHeaderDoc" class="p-3 bg-white border rounded text-start" style="display: none;">
                  <i class="icon-base ri ri-file-pdf-line text-danger fs-3 me-2 align-middle"></i>
                  <a href="#" id="tplHeaderDocLink" target="_blank" class="fw-semibold text-primary align-middle">View Sample Document</a>
                </div>
              </div>

              <!-- HEADER TEXT -->
              <div id="tplHeaderBox" class="fw-bold mb-2 text-dark" style="display: none;">
                <span id="tplHeaderText"></span>
              </div>

              <!-- BODY -->
              <div class="p-3 bg-white rounded border mb-2" style="white-space: pre-wrap; font-family: inherit; line-height: 1.6;" id="tplBodyText">
                -
              </div>

              <!-- FOOTER -->
              <div id="tplFooterBox" class="text-muted fs-small italic mb-2" style="display: none;">
                <span id="tplFooterText"></span>
              </div>

              <!-- BUTTONS -->
              <div id="tplButtonsBox" class="mt-3" style="display: none;">
                <small class="fw-semibold text-muted d-block mb-2">Interactive Buttons:</small>
                <div id="tplButtonsContainer" class="d-flex flex-wrap gap-2"></div>
              </div>
            </div>
          </div>

          <!-- VARIABLES DETECTED -->
          <div class="mb-4">
            <h6 class="fw-bold mb-2"><i class="icon-base ri ri-code-s-slash-line me-1"></i> Detected Variable Placeholders</h6>
            <div id="tplVariablesContainer" class="d-flex flex-wrap gap-2">
              <span class="text-muted fs-tiny">No variable placeholders found in body.</span>
            </div>
          </div>

          <!-- TEMPLATE HEADER IMAGE / MEDIA SELECTOR -->
          <div class="card border border-info border-opacity-50 shadow-xs mb-4" id="tplMediaConfigCard" style="display: none;">
            <div class="card-header bg-label-info py-2 d-flex justify-content-between align-items-center">
              <span class="fw-bold text-dark fs-small">
                <i class="icon-base ri ri-image-2-line text-info me-1"></i> Template Header Image / Media Attachment
              </span>
              <span class="badge" id="tplMediaStatusBadge">Active Image Attached</span>
            </div>
            <div class="card-body py-3">
              <div class="alert alert-info py-2 px-3 fs-tiny mb-3">
                <i class="icon-base ri ri-information-line me-1"></i>
                <strong>Meta WhatsApp Rule:</strong> Ye template <code>IMAGE</code> header ke sath Meta approved hai. WhatsApp par message tabhi deliver hoga jab sath me valid Image link attach hogi. Aap yahan se image choose ya update kar sakte hain.
              </div>

              <div class="row g-3 align-items-end mb-2">
                <div class="col-md-5">
                  <label class="form-label fs-tiny fw-semibold text-dark mb-1">Option A: Upload New Image File</label>
                  <input type="file" id="modalMediaFileInput" class="form-control form-control-sm" accept="image/*">
                  <small class="text-muted fs-tiny">Select image from computer (JPG, PNG, WebP)</small>
                </div>
                <div class="col-md-5">
                  <label class="form-label fs-tiny fw-semibold text-dark mb-1">Option B: OR Direct Image URL (HTTPS)</label>
                  <input type="url" id="modalMediaUrlInput" class="form-control form-control-sm" placeholder="https://example.com/diwali_banner.jpg">
                  <small class="text-muted fs-tiny">Public accessible HTTPS image link</small>
                </div>
                <div class="col-md-2">
                  <button type="button" id="btnSaveTemplateMedia" class="btn btn-sm btn-success w-100">
                    <i class="icon-base ri ri-save-line me-1"></i> Save Image
                  </button>
                </div>
              </div>

              <div id="mediaUpdateFeedback" class="alert py-2 px-3 fs-tiny mt-2 mb-0" style="display: none;"></div>
            </div>
          </div>

          <!-- SEND TEST MESSAGE CARD (FOR APPROVED TEMPLATES) -->
          <div class="card border border-primary shadow-xs mb-4" id="tplTestSendCard">
            <div class="card-header bg-label-primary py-2 d-flex justify-content-between align-items-center">
              <h6 class="mb-0 fw-bold text-primary">
                <i class="icon-base ri ri-send-plane-2-fill me-1"></i> Send Test Message to Single Number
              </h6>
              <span class="badge bg-success" id="testBadgeApprovedStatus">
                <i class="icon-base ri ri-checkbox-circle-line me-1"></i>Ready for Testing
              </span>
            </div>
            <div class="card-body py-3">
              <!-- Warning when not approved -->
              <div id="testNotApprovedWarning" class="alert alert-warning py-2 px-3 fs-tiny mb-3" style="display: none;">
                <i class="icon-base ri ri-information-line me-1"></i>
                <strong>Notice:</strong> Only templates with <code>APPROVED</code> status from Meta can be delivered to recipients. Current status: <span id="testTplStatusText" class="badge bg-label-secondary">UNKNOWN</span>.
              </div>

              <form id="formSendTestMessage">
                @csrf
                <input type="hidden" id="testTplId" name="template_id" value="">
                <input type="hidden" id="testMediaUrlHidden" name="media_url" value="">
                <input type="hidden" id="testMediaTypeHidden" name="template_type" value="">

                <div class="row g-3">
                  <!-- Destination Phone Number -->
                  <div class="col-md-6">
                    <label class="form-label fw-semibold" for="testPhoneInput">
                      Test Recipient Mobile Number <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                      <span class="input-group-text bg-light text-muted fw-semibold">+91</span>
                      <input type="text" id="testPhoneInput" name="phone" class="form-control" placeholder="e.g. 9876543210" required maxlength="15" autocomplete="tel">
                    </div>
                    <small class="text-muted fs-tiny">10-digit mobile number (or include country code e.g. 919876543210)</small>
                  </div>

                  <!-- Attached Sample Media Notice if present -->
                  <div class="col-md-6" id="testMediaIndicator" style="display: none;">
                    <div class="p-2 rounded bg-label-success border border-success w-100 fs-tiny">
                      <strong class="d-block text-success mb-1">
                        <i class="icon-base ri ri-image-line me-1"></i> Attached Sample Media
                      </strong>
                      <span id="testMediaUrlText" class="text-truncate d-block text-dark font-monospace" style="max-width: 280px;"></span>
                    </div>
                  </div>

                  <!-- Template Variable Inputs (Dynamically populated) -->
                  <div class="col-12" id="testVariablesWrapper">
                    <label class="form-label fw-semibold">
                      <i class="icon-base ri ri-brackets-line me-1"></i> Template Variables Values
                    </label>
                    <div id="testVariablesFields" class="row g-2">
                      <!-- Populated via JavaScript -->
                    </div>
                  </div>

                  <!-- Live Alert / Feedback Box -->
                  <div class="col-12">
                    <div id="testAlertBox" class="alert py-2 px-3 fs-tiny mb-2" style="display: none;"></div>
                  </div>

                  <!-- Submit Test Button -->
                  <div class="col-12 d-flex align-items-center justify-content-between">
                    <button type="submit" id="btnSubmitTestMessage" class="btn btn-primary">
                      <i class="icon-base ri ri-send-plane-fill me-1"></i> Send Test Message Now
                    </button>
                    <small class="text-muted fs-tiny">Sent directly via Gupshup WhatsApp Enterprise Gateway</small>
                  </div>
                </div>
              </form>
            </div>
          </div>

          <!-- RAW GUPSHUP RESPONSE -->
          <div>
            <button class="btn btn-sm btn-outline-secondary w-100 text-start d-flex justify-content-between align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#collapseRawJson">
              <span><i class="icon-base ri ri-code-box-line me-1"></i> Raw Gupshup API Response Object</span>
              <i class="icon-base ri ri-arrow-down-s-line"></i>
            </button>
            <div class="collapse mt-2" id="collapseRawJson">
              <pre class="bg-dark text-light p-3 rounded fs-tiny" style="max-height: 250px; overflow-y: auto;" id="tplRawJson"></pre>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- CREATE TEMPLATE MODAL -->
<div class="modal fade" id="createTemplateModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form action="{{ route('crm.whatsapp.templates.store') }}" method="POST" id="createTemplateForm" enctype="multipart/form-data">
        @csrf
        <div class="modal-header bg-success text-white">
          <h5 class="modal-title text-white fw-bold">
            <i class="icon-base ri ri-add-circle-line me-2"></i>Submit New WhatsApp Template for Approval
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-info py-2 px-3 mb-3 fs-tiny">
            <i class="icon-base ri ri-information-line me-1"></i> Templates are submitted directly to Meta / Gupshup Gateway for review. Approval usually takes 5-15 minutes.
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Template Name <span class="text-danger">*</span></label>
              <input type="text" name="element_name" class="form-control" placeholder="e.g. order_status_v1" required pattern="[a-z0-9_]+" title="Only lowercase letters, numbers, and underscores allowed">
              <small class="text-muted fs-tiny">Lowercase, numbers & underscores only (e.g. <code>demat_kyc_alert</code>)</small>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
              <select name="category" class="form-select" required>
                <option value="UTILITY" selected>UTILITY (Account updates, order alerts, transactional)</option>
                <option value="MARKETING">MARKETING (Promotions, offers, news)</option>
                <option value="AUTHENTICATION">AUTHENTICATION (OTPs, security codes)</option>
              </select>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Language Code <span class="text-danger">*</span></label>
              <select name="language_code" class="form-select" required>
                <option value="en" selected>English (en)</option>
                <option value="hi">Hindi (hi)</option>
                <option value="gu">Gujarati (gu)</option>
                <option value="mr">Marathi (mr)</option>
                <option value="ta">Tamil (ta)</option>
                <option value="bn">Bengali (bn)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Template Type <span class="text-danger">*</span></label>
              <select name="template_type" id="createTplTypeSelect" class="form-select" required>
                <option value="TEXT" selected>TEXT</option>
                <option value="IMAGE">IMAGE</option>
                <option value="VIDEO">VIDEO</option>
                <option value="DOCUMENT">DOCUMENT</option>
              </select>
            </div>
          </div>

          <!-- HEADER TEXT (Shown for TEXT templates) -->
          <div class="mb-3" id="headerTextWrapper">
            <label class="form-label fw-semibold">Header Text <small class="text-muted">(Optional)</small></label>
            <input type="text" name="header_text" id="headerTextInput" class="form-control" placeholder="e.g. Matsya Financial Services">
          </div>

          <!-- SAMPLE MEDIA HEADER (Shown when IMAGE, VIDEO, or DOCUMENT is selected) -->
          <div class="mb-3 p-3 bg-light rounded border border-success border-opacity-50" id="sampleMediaWrapper" style="display: none;">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label fw-bold text-success mb-0" id="sampleMediaLabel">
                <i class="icon-base ri ri-image-add-line me-1"></i>Sample Image / Media Header <span class="text-danger">*</span>
              </label>
              <span class="badge bg-label-success fs-tiny">Auto-Send on Template Dispatch</span>
            </div>
            <p class="text-muted fs-tiny mb-3">
              Meta requires sample media for approval. <strong>Jab aap ye template select karke customer ko bhejenge, yahi image/media automatically sath me send hogi.</strong>
            </p>

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fs-tiny fw-semibold text-dark">Option A: Upload File from Computer</label>
                <input type="file" name="sample_media_file" id="sampleMediaFileInput" class="form-control form-control-sm" accept="image/*">
                <small class="text-muted fs-tiny">Supports JPG, PNG, WebP (Max 10MB)</small>
              </div>
              <div class="col-md-6">
                <label class="form-label fs-tiny fw-semibold text-dark">Option B: OR Direct Public Image URL</label>
                <input type="url" name="sample_media_url" id="sampleMediaUrlInput" class="form-control form-control-sm" placeholder="https://example.com/banner.jpg">
                <small class="text-muted fs-tiny">Public HTTPS URL link</small>
              </div>
            </div>

            <!-- LIVE PREVIEW CONTAINER -->
            <div id="sampleMediaPreviewBox" class="mt-3 text-center" style="display: none;">
              <small class="text-muted d-block mb-1 fw-semibold">Live Preview of Selected Image / Media:</small>
              <div class="d-inline-block position-relative border rounded p-2 bg-white shadow-sm" style="max-width: 100%;">
                <img id="sampleImgPreview" src="" alt="Sample Media Preview" class="img-fluid rounded" style="max-height: 180px; max-width: 100%; object-fit: contain;">
                <video id="sampleVideoPreview" controls class="rounded" style="max-height: 180px; max-width: 100%; display: none;"></video>
                <div id="sampleDocPreview" class="p-3 text-center" style="display: none;">
                  <i class="icon-base ri ri-file-pdf-line text-danger fs-1 d-block mb-1"></i>
                  <span id="sampleDocTitle" class="fw-semibold text-dark fs-small"></span>
                </div>
              </div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Message Body Content <span class="text-danger">*</span></label>
            <textarea name="body_text" class="form-control" rows="4" required placeholder="Dear {{1}}, your Demat Account {{2}} has been successfully activated."></textarea>
            <small class="text-muted fs-tiny d-block mt-1">
              Use <code>&#123;&#123;1&#125;&#125;</code>, <code>&#123;&#123;2&#125;&#125;</code>, <code>&#123;&#123;3&#125;&#125;</code> for dynamic variables.
            </small>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Example Variable Values <small class="text-muted">(Required by Meta for approval)</small></label>
            <input type="text" name="example_vars" class="form-control" placeholder="e.g. Rahul Sharma, MAT1290">
            <small class="text-muted fs-tiny">Provide sample comma-separated values for <code>&#123;&#123;1&#125;&#125;</code>, <code>&#123;&#123;2&#125;&#125;</code> etc.</small>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Footer Text <small class="text-muted">(Optional)</small></label>
            <input type="text" name="footer_text" class="form-control" placeholder="e.g. Reply STOP to unsubscribe">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success" id="btnSubmitTpl">
            <i class="icon-base ri ri-send-plane-fill me-1"></i> Submit to Gupshup
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', function() {
  const syncForm = document.getElementById('syncAllForm');
  const btnSync = document.getElementById('btnSyncAll');
  const iconSync = document.getElementById('iconSyncAll');

  if (syncForm) {
    syncForm.addEventListener('submit', function() {
      btnSync.disabled = true;
      iconSync.classList.add('spin-animation');
      btnSync.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Syncing with Gupshup...';
    });
  }

  // Track active template in modal
  let currentActiveTemplate = null;
  let currentActiveMediaUrl = '';
  let currentActiveTemplateType = 'TEXT';

  // View template details modal handler
  const viewButtons = document.querySelectorAll('.btn-view-template');
  const modalElement = document.getElementById('viewTemplateModal');
  const modal = new bootstrap.Modal(modalElement);

  const spinner = document.getElementById('modalLoadingSpinner');
  const modalContent = document.getElementById('modalTplContent');

  viewButtons.forEach(btn => {
    btn.addEventListener('click', function() {
      const tplId = this.getAttribute('data-id');
      spinner.style.display = 'block';
      modalContent.style.display = 'none';
      modal.show();

      fetch(`{{ url('dashboard/crm/whatsapp-templates') }}/${tplId}`, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          const t = data.template;
          currentActiveTemplate = t;

          document.getElementById('tplDetailName').textContent = t.template_name || 'Unnamed';
          document.getElementById('tplDetailGupshupId').textContent = t.gupshup_template_id || '-';

          const badgeEl = document.getElementById('tplDetailStatusBadge');
          badgeEl.textContent = (t.status || 'PENDING').toUpperCase();
          badgeEl.className = `badge ${data.badge_class || 'bg-label-info'}`;

          document.getElementById('tplDetailCategory').textContent = t.category || 'UTILITY';
          document.getElementById('tplDetailLanguage').textContent = (t.language_code || 'en').toUpperCase();

          // Rejection reason
          const rejSection = document.getElementById('rejectionSection');
          if (t.rejection_reason && t.rejection_reason !== 'NONE') {
            document.getElementById('tplDetailRejectionReason').textContent = t.rejection_reason;
            rejSection.style.display = 'block';
          } else {
            rejSection.style.display = 'none';
          }

          // Header Media Preview
          const mediaHeaderBox = document.getElementById('tplMediaHeaderBox');
          const headerImg = document.getElementById('tplHeaderImg');
          const headerVideo = document.getElementById('tplHeaderVideo');
          const headerDoc = document.getElementById('tplHeaderDoc');
          const headerDocLink = document.getElementById('tplHeaderDocLink');

          const mediaUrl = t.media_url || (t.header && t.header.media_url ? t.header.media_url : null);
          const tplType = (t.template_type || '').toUpperCase();

          currentActiveMediaUrl = mediaUrl || '';
          currentActiveTemplateType = tplType || 'TEXT';

          const hiddenMediaUrl = document.getElementById('testMediaUrlHidden');
          const hiddenMediaType = document.getElementById('testMediaTypeHidden');
          if (hiddenMediaUrl) hiddenMediaUrl.value = currentActiveMediaUrl;
          if (hiddenMediaType) hiddenMediaType.value = currentActiveTemplateType;

          if (mediaUrl || ['IMAGE', 'VIDEO', 'DOCUMENT'].includes(tplType)) {
            mediaHeaderBox.style.display = 'block';
            headerImg.style.display = 'none';
            headerVideo.style.display = 'none';
            headerDoc.style.display = 'none';

            if (tplType === 'VIDEO' || (mediaUrl && /\.(mp4|webm|mov)$/i.test(mediaUrl))) {
              headerVideo.src = mediaUrl || '';
              headerVideo.style.display = 'block';
            } else if (tplType === 'DOCUMENT' || (mediaUrl && /\.(pdf|doc|docx)$/i.test(mediaUrl))) {
              headerDocLink.href = mediaUrl || '#';
              headerDocLink.textContent = mediaUrl ? mediaUrl.split('/').pop() : 'Sample Document';
              headerDoc.style.display = 'block';
            } else if (mediaUrl) {
              headerImg.src = mediaUrl;
              headerImg.style.display = 'block';
            }
          } else {
            mediaHeaderBox.style.display = 'none';
          }

          // Configure Media Selection Card
          const mediaConfigCard = document.getElementById('tplMediaConfigCard');
          const mediaStatusBadge = document.getElementById('tplMediaStatusBadge');
          const modalMediaUrlInput = document.getElementById('modalMediaUrlInput');
          const modalMediaFileInput = document.getElementById('modalMediaFileInput');
          const mediaFeedback = document.getElementById('mediaUpdateFeedback');

          if (mediaFeedback) {
            mediaFeedback.style.display = 'none';
            mediaFeedback.innerHTML = '';
          }
          if (modalMediaFileInput) modalMediaFileInput.value = '';

          if (['IMAGE', 'VIDEO', 'DOCUMENT'].includes(tplType) || mediaUrl) {
            if (mediaConfigCard) mediaConfigCard.style.display = 'block';
            if (modalMediaUrlInput) modalMediaUrlInput.value = mediaUrl || '';
            if (mediaStatusBadge) {
              if (mediaUrl) {
                mediaStatusBadge.className = 'badge bg-success';
                mediaStatusBadge.innerHTML = '<i class="icon-base ri ri-checkbox-circle-line me-1"></i>Image Attached & Ready';
              } else {
                mediaStatusBadge.className = 'badge bg-warning text-dark';
                mediaStatusBadge.innerHTML = '<i class="icon-base ri ri-alert-line me-1"></i>Image Required by Meta';
              }
            }
          } else {
            if (mediaConfigCard) mediaConfigCard.style.display = 'none';
          }

          // Header Text
          const headerBox = document.getElementById('tplHeaderBox');
          if (t.header && (t.header.text || (typeof t.header === 'string' && t.header))) {
            document.getElementById('tplHeaderText').textContent = t.header.text || t.header;
            headerBox.style.display = 'block';
          } else {
            headerBox.style.display = 'none';
          }

          // Body text with highlighted variables
          const bodyEl = document.getElementById('tplBodyText');
          let bodyStr = t.body || 'No text content available.';
          bodyEl.textContent = bodyStr;

          // Footer
          const footerBox = document.getElementById('tplFooterBox');
          if (t.footer) {
            document.getElementById('tplFooterText').textContent = t.footer;
            footerBox.style.display = 'block';
          } else {
            footerBox.style.display = 'none';
          }

          // Buttons
          const btnBox = document.getElementById('tplButtonsBox');
          const btnContainer = document.getElementById('tplButtonsContainer');
          btnContainer.innerHTML = '';
          if (Array.isArray(t.buttons) && t.buttons.length > 0) {
            t.buttons.forEach(b => {
              const bSpan = document.createElement('span');
              bSpan.className = 'btn btn-sm btn-outline-primary disabled';
              bSpan.innerHTML = `<i class="icon-base ri ri-external-link-line me-1"></i>${b.text || b.title || 'Button'}`;
              btnContainer.appendChild(bSpan);
            });
            btnBox.style.display = 'block';
          } else {
            btnBox.style.display = 'none';
          }

          // Variables
          const varContainer = document.getElementById('tplVariablesContainer');
          varContainer.innerHTML = '';
          if (Array.isArray(t.variables) && t.variables.length > 0) {
            t.variables.forEach(v => {
              const vBadge = document.createElement('span');
              vBadge.className = 'badge bg-label-primary px-3 py-2 fs-6';
              vBadge.innerHTML = `<i class="icon-base ri ri-code-line me-1"></i> Variable \{\{ ${v} \}\}`;
              varContainer.appendChild(vBadge);
            });
          } else {
            varContainer.innerHTML = '<span class="text-muted fs-tiny">No variable placeholders found.</span>';
          }

          // Populate Send Test Card
          const isApproved = (t.status || '').toUpperCase() === 'APPROVED';
          const testWarning = document.getElementById('testNotApprovedWarning');
          const testStatusBadge = document.getElementById('testBadgeApprovedStatus');
          const testSubmitBtn = document.getElementById('btnSubmitTestMessage');
          const testTplId = document.getElementById('testTplId');
          const testAlert = document.getElementById('testAlertBox');

          testTplId.value = t.gupshup_template_id || t.id;
          testAlert.style.display = 'none';
          testAlert.innerHTML = '';

          if (isApproved) {
            testWarning.style.display = 'none';
            testStatusBadge.className = 'badge bg-success';
            testStatusBadge.innerHTML = '<i class="icon-base ri ri-checkbox-circle-line me-1"></i>Ready for Testing';
            testSubmitBtn.disabled = false;
          } else {
            testWarning.style.display = 'block';
            document.getElementById('testTplStatusText').textContent = (t.status || 'PENDING').toUpperCase();
            testStatusBadge.className = 'badge bg-warning text-dark';
            testStatusBadge.innerHTML = '<i class="icon-base ri ri-time-line me-1"></i>Awaiting Meta Approval';
            testSubmitBtn.disabled = true;
          }

          // Variables population for test form
          const testVarsWrapper = document.getElementById('testVariablesWrapper');
          const testVarsFields = document.getElementById('testVariablesFields');
          testVarsFields.innerHTML = '';

          let varsList = [];
          if (Array.isArray(data.variables) && data.variables.length > 0) {
            varsList = data.variables;
          } else if (Array.isArray(t.variables) && t.variables.length > 0) {
            varsList = t.variables;
          } else if (t.body) {
            const matches = t.body.match(/\{\{(\d+)\}\}/g);
            if (matches) {
              varsList = [...new Set(matches.map(m => m.replace(/[\{\}]/g, '').trim()))];
            }
          }

          if (varsList.length > 0) {
            testVarsWrapper.style.display = 'block';
            varsList.forEach(v => {
              const col = document.createElement('div');
              col.className = 'col-md-6';
              col.innerHTML = `
                <div class="input-group input-group-sm">
                  <span class="input-group-text bg-white fw-bold text-primary">\{\{${v}\}\}</span>
                  <input type="text" class="form-control test-var-input" data-var="${v}" name="params[${v}]" placeholder="Value for variable \{\{${v}\}\}" required>
                </div>
              `;
              testVarsFields.appendChild(col);
            });
          } else {
            testVarsWrapper.style.display = 'block';
            testVarsFields.innerHTML = '<div class="col-12 text-muted fs-tiny fst-italic"><i class="icon-base ri ri-check-line text-success me-1"></i>No variable placeholders required for this template.</div>';
          }

          // Media indicator for test form
          const testMediaInd = document.getElementById('testMediaIndicator');
          const testMediaUrlText = document.getElementById('testMediaUrlText');
          if (mediaUrl) {
            testMediaInd.style.display = 'block';
            testMediaUrlText.textContent = mediaUrl;
          } else {
            testMediaInd.style.display = 'none';
          }

          // Raw JSON
          document.getElementById('tplRawJson').textContent = JSON.stringify(t.gupshup_response || t, null, 2);

          spinner.style.display = 'none';
          modalContent.style.display = 'block';
        } else {
          alert('Error loading template details.');
        }
      })
      .catch(err => {
        console.error('Fetch error:', err);
        spinner.style.display = 'none';
        alert('Failed to connect to server.');
      });
    });
  });

  // Handle Quick Test button from template table
  document.querySelectorAll('.btn-test-template').forEach(btn => {
    btn.addEventListener('click', function(e) {
      e.stopPropagation();
      const tplId = this.getAttribute('data-id');
      const viewBtn = document.querySelector(`.btn-view-template[data-id="${tplId}"]`);
      if (viewBtn) {
        viewBtn.click();
        setTimeout(() => {
          const testCard = document.getElementById('tplTestSendCard');
          if (testCard) {
            testCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const phoneInput = document.getElementById('testPhoneInput');
            if (phoneInput) phoneInput.focus();
          }
        }, 500);
      }
    });
  });

  // Handle Send Test Message form submission
  const formSendTest = document.getElementById('formSendTestMessage');
  const btnSubmitTest = document.getElementById('btnSubmitTestMessage');
  const testAlertBox = document.getElementById('testAlertBox');

  if (formSendTest) {
    formSendTest.addEventListener('submit', function(e) {
      e.preventDefault();

      const phone = document.getElementById('testPhoneInput').value.trim();
      const templateId = document.getElementById('testTplId').value.trim();

      if (!phone) {
        testAlertBox.className = 'alert alert-warning py-2 px-3 fs-tiny mb-3';
        testAlertBox.innerHTML = '<i class="icon-base ri ri-alert-line me-1"></i> Please enter a recipient mobile number.';
        testAlertBox.style.display = 'block';
        return;
      }

      // Collect variable parameters
      const paramInputs = formSendTest.querySelectorAll('.test-var-input');
      const params = {};
      let hasEmptyParam = false;
      paramInputs.forEach(input => {
        const varKey = input.getAttribute('data-var');
        const val = input.value.trim();
        if (!val) {
          hasEmptyParam = true;
          input.classList.add('is-invalid');
        } else {
          input.classList.remove('is-invalid');
        }
        params[varKey] = val;
      });

      if (hasEmptyParam) {
        testAlertBox.className = 'alert alert-warning py-2 px-3 fs-tiny mb-3';
        testAlertBox.innerHTML = '<i class="icon-base ri ri-alert-line me-1"></i> Please fill in all template variable values before sending.';
        testAlertBox.style.display = 'block';
        return;
      }

      // Prepare UI for sending
      btnSubmitTest.disabled = true;
      const originalBtnHtml = btnSubmitTest.innerHTML;
      btnSubmitTest.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Sending Test Message...';
      testAlertBox.style.display = 'none';

      fetch(`{{ route('crm.whatsapp.templates.test_send') }}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          phone: phone,
          template_id: templateId,
          params: params,
          media_url: (document.getElementById('testMediaUrlHidden') ? document.getElementById('testMediaUrlHidden').value : '') || currentActiveMediaUrl,
          template_type: (document.getElementById('testMediaTypeHidden') ? document.getElementById('testMediaTypeHidden').value : '') || currentActiveTemplateType
        })
      })
      .then(res => res.json().then(data => ({ status: res.status, ok: res.ok, body: data })))
      .then(({ ok, body }) => {
        btnSubmitTest.disabled = false;
        btnSubmitTest.innerHTML = originalBtnHtml;

        if (ok && body.status === 'success') {
          testAlertBox.className = 'alert alert-success py-2 px-3 fs-tiny mb-3';
          testAlertBox.innerHTML = `<strong><i class="icon-base ri ri-checkbox-circle-fill me-1"></i> Success!</strong> ${body.message || 'Test message sent successfully.'}` + (body.message_id ? ` <br><small class="text-muted">Gupshup Message ID: <code>${body.message_id}</code></small>` : '');
          testAlertBox.style.display = 'block';
        } else {
          testAlertBox.className = 'alert alert-danger py-2 px-3 fs-tiny mb-3';
          testAlertBox.innerHTML = `<strong><i class="icon-base ri ri-error-warning-fill me-1"></i> Error:</strong> ${body.message || 'Failed to dispatch test message.'}`;
          testAlertBox.style.display = 'block';
        }
      })
      .catch(err => {
        console.error('Test Send error:', err);
        btnSubmitTest.disabled = false;
        btnSubmitTest.innerHTML = originalBtnHtml;
        testAlertBox.className = 'alert alert-danger py-2 px-3 fs-tiny mb-3';
        testAlertBox.innerHTML = '<strong><i class="icon-base ri ri-wifi-off-line me-1"></i> Network Error:</strong> Could not connect to test send endpoint.';
        testAlertBox.style.display = 'block';
      });
    });
  }

  // Live preview when URL is typed
  const modalMediaUrlInput = document.getElementById('modalMediaUrlInput');
  const modalMediaFileInput = document.getElementById('modalMediaFileInput');
  const btnSaveTemplateMedia = document.getElementById('btnSaveTemplateMedia');
  const mediaFeedback = document.getElementById('mediaUpdateFeedback');

  if (modalMediaUrlInput) {
    modalMediaUrlInput.addEventListener('input', function() {
      const val = this.value.trim();
      const mediaHeaderBox = document.getElementById('tplMediaHeaderBox');
      const headerImg = document.getElementById('tplHeaderImg');
      const hiddenMediaUrl = document.getElementById('testMediaUrlHidden');
      if (val) {
        mediaHeaderBox.style.display = 'block';
        headerImg.src = val;
        headerImg.style.display = 'block';
        if (hiddenMediaUrl) hiddenMediaUrl.value = val;
      }
    });
  }

  // Live preview when local image is chosen
  if (modalMediaFileInput) {
    modalMediaFileInput.addEventListener('change', function() {
      if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
          const mediaHeaderBox = document.getElementById('tplMediaHeaderBox');
          const headerImg = document.getElementById('tplHeaderImg');
          mediaHeaderBox.style.display = 'block';
          headerImg.src = e.target.result;
          headerImg.style.display = 'block';
        };
        reader.readAsDataURL(this.files[0]);
      }
    });
  }

  // Save / Update Image Attachment for this template
  if (btnSaveTemplateMedia) {
    btnSaveTemplateMedia.addEventListener('click', function() {
      if (!currentActiveTemplate) {
        alert('No active template selected.');
        return;
      }

      const fileInput = document.getElementById('modalMediaFileInput');
      const urlInput = document.getElementById('modalMediaUrlInput');
      const hasFile = fileInput && fileInput.files && fileInput.files[0];
      const hasUrl = urlInput && urlInput.value.trim();

      if (!hasFile && !hasUrl) {
        if (mediaFeedback) {
          mediaFeedback.className = 'alert alert-warning py-2 px-3 fs-tiny mt-2 mb-0';
          mediaFeedback.innerHTML = '<i class="icon-base ri ri-alert-line me-1"></i> Please choose an image file or enter an image URL to save.';
          mediaFeedback.style.display = 'block';
        }
        return;
      }

      const originalBtnHtml = btnSaveTemplateMedia.innerHTML;
      btnSaveTemplateMedia.disabled = true;
      btnSaveTemplateMedia.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving...';
      if (mediaFeedback) mediaFeedback.style.display = 'none';

      const formData = new FormData();
      if (hasFile) {
        formData.append('media_file', fileInput.files[0]);
      } else if (hasUrl) {
        formData.append('media_url', urlInput.value.trim());
      }
      formData.append('template_type', currentActiveTemplateType || 'IMAGE');

      const targetId = currentActiveTemplate.id || currentActiveTemplate.gupshup_template_id;

      fetch(`{{ url('dashboard/crm/whatsapp-templates') }}/${targetId}/update-media`, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
      })
      .then(res => res.json().then(data => ({ status: res.status, ok: res.ok, body: data })))
      .then(({ ok, body }) => {
        btnSaveTemplateMedia.disabled = false;
        btnSaveTemplateMedia.innerHTML = originalBtnHtml;

        if (ok && body.status === 'success') {
          currentActiveMediaUrl = body.media_url;
          currentActiveTemplateType = body.template_type || 'IMAGE';

          const hiddenMediaUrl = document.getElementById('testMediaUrlHidden');
          const hiddenMediaType = document.getElementById('testMediaTypeHidden');
          if (hiddenMediaUrl) hiddenMediaUrl.value = currentActiveMediaUrl;
          if (hiddenMediaType) hiddenMediaType.value = currentActiveTemplateType;

          const headerImg = document.getElementById('tplHeaderImg');
          if (headerImg) {
            headerImg.src = currentActiveMediaUrl;
            headerImg.style.display = 'block';
          }
          const mediaHeaderBox = document.getElementById('tplMediaHeaderBox');
          if (mediaHeaderBox) mediaHeaderBox.style.display = 'block';

          const mediaStatusBadge = document.getElementById('tplMediaStatusBadge');
          if (mediaStatusBadge) {
            mediaStatusBadge.className = 'badge bg-success';
            mediaStatusBadge.innerHTML = '<i class="icon-base ri ri-checkbox-circle-line me-1"></i>Image Attached & Ready';
          }

          const testMediaInd = document.getElementById('testMediaIndicator');
          const testMediaUrlText = document.getElementById('testMediaUrlText');
          if (testMediaInd && testMediaUrlText) {
            testMediaInd.style.display = 'block';
            testMediaUrlText.textContent = currentActiveMediaUrl;
          }

          if (mediaFeedback) {
            mediaFeedback.className = 'alert alert-success py-2 px-3 fs-tiny mt-2 mb-0';
            mediaFeedback.innerHTML = `<i class="icon-base ri ri-checkbox-circle-fill me-1"></i> ${body.message || 'Image saved successfully!'}`;
            mediaFeedback.style.display = 'block';
          }
        } else {
          if (mediaFeedback) {
            mediaFeedback.className = 'alert alert-danger py-2 px-3 fs-tiny mt-2 mb-0';
            mediaFeedback.innerHTML = `<i class="icon-base ri ri-error-warning-fill me-1"></i> ${body.message || 'Failed to save image.'}`;
            mediaFeedback.style.display = 'block';
          }
        }
      })
      .catch(err => {
        console.error('Update media error:', err);
        btnSaveTemplateMedia.disabled = false;
        btnSaveTemplateMedia.innerHTML = originalBtnHtml;
        if (mediaFeedback) {
          mediaFeedback.className = 'alert alert-danger py-2 px-3 fs-tiny mt-2 mb-0';
          mediaFeedback.innerHTML = '<i class="icon-base ri ri-wifi-off-line me-1"></i> Network error while saving image.';
          mediaFeedback.style.display = 'block';
        }
      });
    });
  }

  // Handle Template Type switch & media preview in Create Modal
  const createTypeSelect = document.getElementById('createTplTypeSelect');
  const headerTextWrapper = document.getElementById('headerTextWrapper');
  const sampleMediaWrapper = document.getElementById('sampleMediaWrapper');
  const sampleMediaLabel = document.getElementById('sampleMediaLabel');
  const sampleFileInput = document.getElementById('sampleMediaFileInput');
  const sampleUrlInput = document.getElementById('sampleMediaUrlInput');
  const samplePreviewBox = document.getElementById('sampleMediaPreviewBox');
  const sampleImgPreview = document.getElementById('sampleImgPreview');
  const sampleVideoPreview = document.getElementById('sampleVideoPreview');
  const sampleDocPreview = document.getElementById('sampleDocPreview');
  const sampleDocTitle = document.getElementById('sampleDocTitle');

  if (createTypeSelect) {
    createTypeSelect.addEventListener('change', function() {
      const selectedType = this.value;
      if (selectedType === 'TEXT') {
        headerTextWrapper.style.display = 'block';
        sampleMediaWrapper.style.display = 'none';
        samplePreviewBox.style.display = 'none';
      } else {
        headerTextWrapper.style.display = 'none';
        sampleMediaWrapper.style.display = 'block';

        if (selectedType === 'IMAGE') {
          sampleMediaLabel.innerHTML = '<i class="icon-base ri ri-image-add-line me-1"></i>Sample Image Header <span class="text-danger">*</span>';
          sampleFileInput.accept = 'image/*';
          sampleUrlInput.placeholder = 'https://example.com/banner.jpg';
        } else if (selectedType === 'VIDEO') {
          sampleMediaLabel.innerHTML = '<i class="icon-base ri ri-video-line me-1"></i>Sample Video Header <span class="text-danger">*</span>';
          sampleFileInput.accept = 'video/*';
          sampleUrlInput.placeholder = 'https://example.com/video.mp4';
        } else if (selectedType === 'DOCUMENT') {
          sampleMediaLabel.innerHTML = '<i class="icon-base ri ri-file-pdf-line me-1"></i>Sample Document Header <span class="text-danger">*</span>';
          sampleFileInput.accept = '.pdf,.doc,.docx';
          sampleUrlInput.placeholder = 'https://example.com/document.pdf';
        }
      }
    });

    // File input live preview
    if (sampleFileInput) {
      sampleFileInput.addEventListener('change', function() {
        const file = this.files[0];
        if (!file) return;

        samplePreviewBox.style.display = 'block';
        sampleImgPreview.style.display = 'none';
        sampleVideoPreview.style.display = 'none';
        sampleDocPreview.style.display = 'none';

        if (file.type.startsWith('image/')) {
          const reader = new FileReader();
          reader.onload = function(e) {
            sampleImgPreview.src = e.target.result;
            sampleImgPreview.style.display = 'block';
          };
          reader.readAsDataURL(file);
        } else if (file.type.startsWith('video/')) {
          sampleVideoPreview.src = URL.createObjectURL(file);
          sampleVideoPreview.style.display = 'block';
        } else {
          sampleDocTitle.textContent = file.name;
          sampleDocPreview.style.display = 'block';
        }
      });
    }

    // URL input live preview
    if (sampleUrlInput) {
      sampleUrlInput.addEventListener('input', function() {
        const url = this.value.trim();
        if (!url) {
          samplePreviewBox.style.display = 'none';
          return;
        }
        samplePreviewBox.style.display = 'block';
        sampleImgPreview.style.display = 'none';
        sampleVideoPreview.style.display = 'none';
        sampleDocPreview.style.display = 'none';

        if (/\.(mp4|webm|mov)$/i.test(url)) {
          sampleVideoPreview.src = url;
          sampleVideoPreview.style.display = 'block';
        } else if (/\.(pdf|doc|docx)$/i.test(url)) {
          sampleDocTitle.textContent = url.split('/').pop() || 'Sample Document';
          sampleDocPreview.style.display = 'block';
        } else {
          sampleImgPreview.src = url;
          sampleImgPreview.style.display = 'block';
        }
      });
    }
  }
});
</script>

<style>
.spin-animation {
  animation: spin 1s linear infinite;
}
@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
</style>
@endsection
