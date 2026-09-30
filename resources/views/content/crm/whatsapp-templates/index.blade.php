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
          <td class="text-end">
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
              <!-- HEADER -->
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
      <form action="{{ route('crm.whatsapp.templates.store') }}" method="POST" id="createTemplateForm">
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
              <select name="template_type" class="form-select" required>
                <option value="TEXT" selected>TEXT</option>
                <option value="IMAGE">IMAGE</option>
                <option value="VIDEO">VIDEO</option>
                <option value="DOCUMENT">DOCUMENT</option>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Header Text <small class="text-muted">(Optional)</small></label>
            <input type="text" name="header_text" class="form-control" placeholder="e.g. Matsya Financial Services">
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

          document.getElementById('tplDetailName').textContent = t.template_name || 'Unnamed';
          document.getElementById('tplDetailGupshupId').textContent = t.gupshup_template_id || '-';

          const badgeEl = document.getElementById('tplDetailStatusBadge');
          badgeEl.textContent = (t.status || 'PENDING').toUpperCase();
          badgeEl.className = `badge ${data.badge_class || 'bg-label-info'}`;

          document.getElementById('tplDetailCategory').textContent = t.category || 'UTILITY';
          document.getElementById('tplDetailLanguage').textContent = (t.language_code || 'en').toUpperCase();

          // Rejection reason
          const rejSection = document.getElementById('rejectionSection');
          if (t.rejection_reason) {
            document.getElementById('tplDetailRejectionReason').textContent = t.rejection_reason;
            rejSection.style.display = 'block';
          } else {
            rejSection.style.display = 'none';
          }

          // Header
          const headerBox = document.getElementById('tplHeaderBox');
          if (t.header && (t.header.text || t.header.type)) {
            document.getElementById('tplHeaderText').textContent = t.header.text || t.header.type || '';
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
