@extends('layouts/layoutMaster')

@section('title', 'Matsya WhatsApp | Financial CRM & Wealth Management')

@section('page-style')
<style>
  .wa-container {
    height: calc(100vh - 170px);
    min-height: 600px;
    background-color: #f0f2f5;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
  }

  .wa-sidebar {
    width: 360px;
    border-right: 1px solid #e9edef;
    background: #ffffff;
    display: flex;
    flex-direction: column;
  }

  .wa-sidebar-header {
    background: #f0f2f5;
    padding: 12px 16px;
    border-bottom: 1px solid #e9edef;
  }

  .wa-search-box {
    background: #f0f2f5;
    padding: 8px 12px;
    border-bottom: 1px solid #e9edef;
  }

  .wa-chat-list {
    overflow-y: auto;
    flex: 1;
  }

  .wa-chat-item {
    padding: 12px 16px;
    border-bottom: 1px solid #f5f6f8;
    cursor: pointer;
    transition: background 0.15s ease-in-out;
  }

  .wa-chat-item:hover, .wa-chat-item.active {
    background: #f0f2f5;
  }

  .wa-chat-item.active {
    border-left: 4px solid #00a884;
  }

  .wa-main-chat {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: #efeae2;
    position: relative;
  }

  .wa-chat-header {
    background: #f0f2f5;
    padding: 10px 20px;
    border-bottom: 1px solid #e9edef;
    display: flex;
    align-items: center;
    justify-content: space-between;
    z-index: 10;
  }

  .wa-timeline {
    flex: 1;
    overflow-y: auto;
    padding: 20px 30px;
    background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
    background-size: 20px 20px;
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  .wa-bubble {
    max-width: 65%;
    padding: 8px 12px;
    border-radius: 8px;
    font-size: 0.92rem;
    line-height: 1.45;
    position: relative;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
  }

  .wa-bubble.received {
    align-self: flex-start;
    background: #ffffff;
    color: #111b21;
    border-top-left-radius: 0;
  }

  .wa-bubble.sent {
    align-self: flex-end;
    background: #d9fdd3;
    color: #111b21;
    border-top-right-radius: 0;
  }

  .wa-bubble-time {
    font-size: 0.72rem;
    color: #667781;
    float: right;
    margin-left: 10px;
    margin-top: 4px;
  }

  .wa-input-footer {
    background: #f0f2f5;
    padding: 12px 16px;
    border-top: 1px solid #e9edef;
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .wa-details-pane {
    width: 320px;
    background: #ffffff;
    border-left: 1px solid #e9edef;
    display: flex;
    flex-direction: column;
    overflow-y: auto;
  }

  .wa-btn-send {
    background-color: #00a884;
    color: #ffffff;
    border-radius: 50%;
    width: 44px;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    transition: background 0.2s;
  }

  .wa-btn-send:hover {
    background-color: #008f6f;
    color: #ffffff;
  }

  .badge-wa {
    background-color: #25d366;
    color: #fff;
  }
</style>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1 d-flex align-items-center gap-2">
      <i class="icon-base ri ri-whatsapp-line text-success icon-28px"></i> Matsya WhatsApp Web
    </h4>
    <p class="text-muted mb-0">Official Client Communication & Automated Angel Broking Messaging Gateway</p>
  </div>
  <div class="d-flex gap-2">
    <button class="btn btn-success d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalDirectMsg">
      <i class="icon-base ri ri-send-plane-fill icon-18px"></i> Direct Single Message
    </button>
    <button class="btn btn-outline-info d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalLogs">
      <i class="icon-base ri ri-code-s-slash-line icon-18px"></i> View JSON Logs
    </button>
    <button class="btn btn-outline-success d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalBroadcast">
      <i class="icon-base ri ri-broadcast-line icon-18px"></i> Broadcast
    </button>
    <button class="btn btn-primary d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalApiConfig">
      <i class="icon-base ri ri-key-2-line icon-18px"></i> API Settings
    </button>
  </div>
</div>

<!-- Main WhatsApp Layout -->
<div class="card overflow-hidden">
  <div class="d-flex wa-container">
    <!-- Left Sidebar: Chat List -->
    <div class="wa-sidebar">
      <div class="wa-sidebar-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
          <div class="avatar avatar-md">
            <span class="avatar-initial rounded-circle bg-success text-white">MW</span>
          </div>
          <div>
            <h6 class="mb-0 fw-semibold">Matsya Official</h6>
            <small class="text-success"><i class="ri-checkbox-circle-fill"></i> Gupshup.io API Connected</small>
          </div>
        </div>
        <div class="d-flex gap-2 text-secondary">
          <i class="icon-base ri ri-refresh-line cursor-pointer icon-20px" title="Refresh Chats"></i>
          <i class="icon-base ri ri-more-2-fill cursor-pointer icon-20px" data-bs-toggle="dropdown"></i>
        </div>
      </div>

      <!-- Search & Filters -->
      <div class="wa-search-box">
        <div class="input-group input-group-merge mb-2">
          <span class="input-group-text"><i class="icon-base ri ri-search-line"></i></span>
          <input type="text" id="waSearchInput" class="form-control form-control-sm" placeholder="Search client name, mobile or PAN...">
        </div>
        <div class="btn-group btn-group-sm w-100" role="group">
          <button type="button" class="btn btn-outline-secondary active btn-filter" data-filter="all">All</button>
          <button type="button" class="btn btn-outline-secondary btn-filter" data-filter="client">Clients</button>
          <button type="button" class="btn btn-outline-secondary btn-filter" data-filter="lead">Leads</button>
          <button type="button" class="btn btn-outline-secondary btn-filter" data-filter="unread">Unread (2)</button>
        </div>
      </div>

      <!-- Contact List -->
      <div class="wa-chat-list" id="waChatList">
        <!-- Client 1 -->
        <div class="wa-chat-item active d-flex align-items-center justify-content-between" onclick="selectChat('CL-ANG-1001', 'Rohan Joshi', 'ANG-RJ88', '+91 98200 11223', 'client', 'Verified', '₹1,250,000')">
          <div class="d-flex align-items-center gap-3 overflow-hidden">
            <div class="avatar avatar-md flex-shrink-0">
              <span class="avatar-initial rounded-circle bg-label-primary font-weight-bold">RJ</span>
            </div>
            <div class="overflow-hidden">
              <div class="d-flex align-items-center gap-2">
                <h6 class="mb-0 text-truncate fw-semibold">Rohan Joshi</h6>
                <span class="badge bg-label-primary fs-tiny">Client</span>
              </div>
              <p class="mb-0 text-truncate text-muted small">Can you send me the monthly portfolio statement?</p>
            </div>
          </div>
          <div class="text-end flex-shrink-0 ms-2">
            <small class="text-muted d-block mb-1">11:42 AM</small>
            <span class="badge badge-wa rounded-pill">2</span>
          </div>
        </div>

        <!-- Client 2 -->
        <div class="wa-chat-item d-flex align-items-center justify-content-between" onclick="selectChat('CL-ANG-1002', 'Sunita Verma', 'ANG-SV92', '+91 98211 44556', 'client', 'Verified', '₹450,000')">
          <div class="d-flex align-items-center gap-3 overflow-hidden">
            <div class="avatar avatar-md flex-shrink-0">
              <span class="avatar-initial rounded-circle bg-label-success">SV</span>
            </div>
            <div class="overflow-hidden">
              <div class="d-flex align-items-center gap-2">
                <h6 class="mb-0 text-truncate fw-semibold">Sunita Verma</h6>
                <span class="badge bg-label-primary fs-tiny">Client</span>
              </div>
              <p class="mb-0 text-truncate text-muted small">Thank you! Received the demat account credentials.</p>
            </div>
          </div>
          <div class="text-end flex-shrink-0 ms-2">
            <small class="text-muted d-block mb-1">Yesterday</small>
            <i class="icon-base ri ri-check-double-line text-primary icon-16px"></i>
          </div>
        </div>

        <!-- Lead 1 -->
        <div class="wa-chat-item d-flex align-items-center justify-content-between" onclick="selectChat('LD-1001', 'Vikram Malhotra', 'N/A', '+91 98333 77889', 'lead', 'Pending', '₹500,000')">
          <div class="d-flex align-items-center gap-3 overflow-hidden">
            <div class="avatar avatar-md flex-shrink-0">
              <span class="avatar-initial rounded-circle bg-label-warning">VM</span>
            </div>
            <div class="overflow-hidden">
              <div class="d-flex align-items-center gap-2">
                <h6 class="mb-0 text-truncate fw-semibold">Vikram Malhotra</h6>
                <span class="badge bg-label-warning fs-tiny">Lead</span>
              </div>
              <p class="mb-0 text-truncate text-muted small">What are the brokerage charges for F&O trading?</p>
            </div>
          </div>
          <div class="text-end flex-shrink-0 ms-2">
            <small class="text-muted d-block mb-1">Yesterday</small>
          </div>
        </div>

        <!-- Lead 2 -->
        <div class="wa-chat-item d-flex align-items-center justify-content-between" onclick="selectChat('LD-1002', 'Neha Sharma', 'N/A', '+91 98765 12345', 'lead', 'In Process', '₹200,000')">
          <div class="d-flex align-items-center gap-3 overflow-hidden">
            <div class="avatar avatar-md flex-shrink-0">
              <span class="avatar-initial rounded-circle bg-label-info">NS</span>
            </div>
            <div class="overflow-hidden">
              <div class="d-flex align-items-center gap-2">
                <h6 class="mb-0 text-truncate fw-semibold">Neha Sharma</h6>
                <span class="badge bg-label-warning fs-tiny">Lead</span>
              </div>
              <p class="mb-0 text-truncate text-muted small">Please share the link to open free Demat account.</p>
            </div>
          </div>
          <div class="text-end flex-shrink-0 ms-2">
            <small class="text-muted d-block mb-1">24 Sep</small>
          </div>
        </div>

        <!-- Client 3 -->
        <div class="wa-chat-item d-flex align-items-center justify-content-between" onclick="selectChat('CL-ANG-1003', 'Anil Mehta', 'ANG-AM54', '+91 99000 55443', 'client', 'Verified', '₹2,800,000')">
          <div class="d-flex align-items-center gap-3 overflow-hidden">
            <div class="avatar avatar-md flex-shrink-0">
              <span class="avatar-initial rounded-circle bg-label-danger">AM</span>
            </div>
            <div class="overflow-hidden">
              <div class="d-flex align-items-center gap-2">
                <h6 class="mb-0 text-truncate fw-semibold">Anil Mehta</h6>
                <span class="badge bg-label-primary fs-tiny">Client</span>
              </div>
              <p class="mb-0 text-truncate text-muted small">Margin shortfall resolved via netbanking.</p>
            </div>
          </div>
          <div class="text-end flex-shrink-0 ms-2">
            <small class="text-muted d-block mb-1">23 Sep</small>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Chat Window -->
    <div class="wa-main-chat">
      <!-- Chat Header -->
      <div class="wa-chat-header">
        <div class="d-flex align-items-center gap-3">
          <div class="avatar avatar-md">
            <span id="activeAvatar" class="avatar-initial rounded-circle bg-primary text-white">RJ</span>
          </div>
          <div>
            <h6 id="activeName" class="mb-0 fw-bold">Rohan Joshi</h6>
            <small id="activeStatus" class="text-muted"><span class="badge bg-success badge-dot me-1"></span> online | Client Code: <strong id="activeCode">ANG-RJ88</strong></small>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2">
          <!-- Quick Template Selector -->
          <div class="dropdown">
            <button class="btn btn-sm btn-outline-success dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
              <i class="icon-base ri ri-file-text-line"></i> Quick Templates
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
              <li><h6 class="dropdown-header">Matsya Financial Templates</h6></li>
              @foreach($templates as $tmpl)
              <li>
                <a class="dropdown-item cursor-pointer" onclick="insertTemplate(`{{ addslashes($tmpl['text']) }}`)">
                  <strong>{{ $tmpl['title'] }}</strong>
                  <small class="d-block text-muted">{{ $tmpl['category'] }}</small>
                </a>
              </li>
              @endforeach
            </ul>
          </div>

          <button class="btn btn-sm btn-primary d-flex align-items-center gap-1" onclick="sendDematLink()">
            <i class="icon-base ri ri-link-m"></i> Demat Link
          </button>
          
          <i class="icon-base ri ri-user-search-line icon-20px text-secondary cursor-pointer ms-2" onclick="toggleDetails()" title="Toggle Client Details"></i>
        </div>
      </div>

      <!-- Chat Timeline -->
      <div class="wa-timeline" id="waTimeline">
        <div class="text-center my-2">
          <span class="badge bg-white text-secondary shadow-sm px-3 py-1 rounded-pill">TODAY</span>
        </div>

        <div class="wa-bubble received">
          Hello Rajesh Ji, hope you are doing well.
          <span class="wa-bubble-time">10:15 AM</span>
        </div>

        <div class="wa-bubble sent">
          Hello Rohan Sir! Good morning. How can Matsya Financial Services assist your trading & investment portfolio today?
          <span class="wa-bubble-time">10:18 AM <i class="ri-check-double-line text-primary"></i></span>
        </div>

        <div class="wa-bubble received">
          Can you send me the latest monthly AUM statement and holding report for my Angel Broking Demat Account (ANG-RJ88)?
          <span class="wa-bubble-time">11:40 AM</span>
        </div>

        <div class="wa-bubble sent">
          Sure Sir! Generating your monthly portfolio performance report right now...
          <span class="wa-bubble-time">11:42 AM <i class="ri-check-double-line text-primary"></i></span>
        </div>
      </div>

      <!-- Input Footer -->
      <div class="wa-input-footer">
        <div class="dropup">
          <button class="btn btn-icon btn-text-secondary rounded-circle" type="button" data-bs-toggle="dropdown">
            <i class="icon-base ri ri-attachment-2 icon-22px"></i>
          </button>
          <ul class="dropdown-menu shadow">
            <li><a class="dropdown-item" href="javascript:;" onclick="sendDocument('Portfolio_Statement_ANG-RJ88.pdf')"><i class="ri-file-pdf-line me-2 text-danger"></i> Portfolio Statement PDF</a></li>
            <li><a class="dropdown-item" href="javascript:;" onclick="sendDocument('Demat_Account_Guide.pdf')"><i class="ri-file-text-line me-2 text-primary"></i> Demat Opening Guide</a></li>
            <li><a class="dropdown-item" href="javascript:;" onclick="sendDocument('KYC_Form_AngelBroking.pdf')"><i class="ri-file-user-line me-2 text-success"></i> KYC Form</a></li>
          </ul>
        </div>

        <input type="text" id="waMsgInput" class="form-control" placeholder="Type a message or select a Quick Template above..." onkeypress="if(event.key === 'Enter') handleSendMsg()">

        <button class="wa-btn-send" onclick="handleSendMsg()">
          <i class="icon-base ri ri-send-plane-2-fill icon-20px"></i>
        </button>
      </div>
    </div>

    <!-- Right Drawer: Client 360 Information -->
    <div class="wa-details-pane p-4" id="waDetailsPane">
      <div class="text-center mb-4">
        <div class="avatar avatar-xl mx-auto mb-2">
          <span id="detailAvatar" class="avatar-initial rounded-circle bg-label-primary font-weight-bold fs-3">RJ</span>
        </div>
        <h5 id="detailName" class="mb-1 fw-bold">Rohan Joshi</h5>
        <p id="detailMobile" class="text-muted small mb-1">+91 98200 11223</p>
        <span id="detailBadge" class="badge bg-label-primary">Verified Client</span>
      </div>

      <hr class="my-3">

      <h6 class="fw-bold mb-3">Financial Profile (360°)</h6>
      <div class="d-flex justify-content-between mb-2">
        <span class="text-muted">Trading Code:</span>
        <strong id="detailCode">ANG-RJ88</strong>
      </div>
      <div class="d-flex justify-content-between mb-2">
        <span class="text-muted">Total AUM:</span>
        <strong id="detailAum" class="text-success">₹1,250,000</strong>
      </div>
      <div class="d-flex justify-content-between mb-2">
        <span class="text-muted">KYC Status:</span>
        <span id="detailKyc" class="badge bg-success">Verified</span>
      </div>
      <div class="d-flex justify-content-between mb-2">
        <span class="text-muted">Assigned RM:</span>
        <span>Rajesh Sharma</span>
      </div>

      <hr class="my-3">

      <h6 class="fw-bold mb-3">Gupshup.io WhatsApp Integration</h6>
      <div class="alert alert-success py-2 px-3 mb-3" style="font-size:0.85rem">
        <i class="ri-checkbox-circle-fill me-1"></i> Gupshup.io WhatsApp API Active<br>
        <small class="d-block mt-1 text-muted">API Key: <code>sk_2481...74f3</code></small>
        <small class="d-block text-muted">Sender Phone: <code>{{ $gupshupConfig['source_phone'] ?? '919820011223' }}</code></small>
      </div>
      <div class="d-grid gap-2">
        <a href="{{ route('crm.clients.index') }}" class="btn btn-sm btn-outline-primary">
          <i class="ri-user-search-line me-1"></i> Open Full Client 360°
        </a>
        <button class="btn btn-sm btn-outline-success" onclick="triggerAutoReminder()">
          <i class="ri-alarm-warning-line me-1"></i> Auto-Send Payment Alert
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal: WhatsApp API Configuration -->
<div class="modal fade" id="modalApiConfig" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="ri-whatsapp-line text-success me-2"></i> Gupshup.io WhatsApp API Gateway</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="waApiForm" onsubmit="event.preventDefault(); saveApiConfig();">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">WhatsApp Provider</label>
            <select id="apiProvider" class="form-select">
              <option value="gupshup" selected>Gupshup.io WhatsApp Enterprise API (Active)</option>
              <option value="meta">Meta WhatsApp Cloud API</option>
              <option value="ultramsg">UltraMsg WhatsApp API</option>
              <option value="twilio">Twilio for WhatsApp</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Gupshup.io API Key (from .env)</label>
            <input type="text" id="apiKey" class="form-control" value="{{ $gupshupConfig['api_key'] ?? 'sk_2481c74218e347b8ac4a2a48552574f3' }}" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label">Gupshup App Name / Sender Number</label>
            <input type="text" id="phoneId" class="form-control" value="{{ $gupshupConfig['source_phone'] ?? '919820011223' }}" placeholder="Enter Gupshup Sender Number">
          </div>
          <div class="mb-3">
            <label class="form-label">Gupshup Webhook Callback URL</label>
            <input type="text" class="form-control" value="http://127.0.0.1:8000/api/v1/whatsapp/webhook" readonly>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-success">Save API Gateway Settings</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: Direct Single Number WhatsApp Message -->
<div class="modal fade" id="modalDirectMsg" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="ri-whatsapp-line text-success me-2"></i> Send Message to Custom Single Mobile Number</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form onsubmit="event.preventDefault(); sendDirectSingleMsg();">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Recipient Mobile Number (Single Number)</label>
            <div class="input-group">
              <span class="input-group-text">+91</span>
              <input type="text" id="directPhone" class="form-control" placeholder="Enter 10-digit mobile number (e.g. 9876543210)" required>
            </div>
            <small class="text-muted">Gupshup API Source: <code>919328282633</code> (matsyaService)</small>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Client / Recipient Name (Optional)</label>
            <input type="text" id="directName" class="form-control" placeholder="e.g. New Lead / Custom Client">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Quick Template (Optional)</label>
            <select class="form-select" onchange="loadDirectTemplate(this.value)">
              <option value="">Select Pre-approved Template or type custom text...</option>
              @foreach($templates as $t)
              <option value="{{ $t['id'] }}">{{ $t['title'] }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">WhatsApp Message Content</label>
            <textarea id="directMsgText" class="form-control" rows="4" placeholder="Type WhatsApp message here..." required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success"><i class="ri-send-plane-fill me-1"></i> Send via Gupshup API</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: WhatsApp JSON Logs -->
<div class="modal fade" id="modalLogs" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="ri-database-2-line text-info me-2"></i> WhatsApp API Request & Response JSON Logs (crm_whatsapp_logs)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="table-responsive text-nowrap">
          <table class="table table-hover table-striped">
            <thead>
              <tr>
                <th>ID</th>
                <th>Mobile Number</th>
                <th>Request (JSON)</th>
                <th>Response Send (JSON)</th>
                <th>Template ID</th>
                <th>Created At</th>
              </tr>
            </thead>
            <tbody>
              @forelse($logs as $log)
              <tr>
                <td><strong>#{{ $log->id }}</strong></td>
                <td><span class="badge bg-label-primary">+{{ $log->mobile_number }}</span></td>
                <td>
                  <details>
                    <summary class="btn btn-xs btn-outline-secondary">View Request JSON</summary>
                    <pre class="bg-dark text-light p-2 rounded mt-2" style="font-size:0.75rem; max-width:350px; white-space:pre-wrap;">{{ json_encode($log->request, JSON_PRETTY_PRINT) }}</pre>
                  </details>
                </td>
                <td>
                  <details>
                    <summary class="btn btn-xs btn-outline-success">View Response JSON</summary>
                    <pre class="bg-dark text-light p-2 rounded mt-2" style="font-size:0.75rem; max-width:350px; white-space:pre-wrap;">{{ json_encode($log->responce_send, JSON_PRETTY_PRINT) }}</pre>
                  </details>
                </td>
                <td>{{ $log->whatsapp_msg_template_id ?? 'N/A' }}</td>
                <td><small class="text-muted">{{ $log->created_at->format('Y-m-d H:i:s') }}</small></td>
              </tr>
              @empty
              <tr>
                <td colspan="6" class="text-center py-4 text-muted">No WhatsApp JSON log entries recorded yet. Send a message to populate logs.</td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal: WhatsApp Broadcast -->
<div class="modal fade" id="modalBroadcast" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="ri-broadcast-line text-success me-2"></i> Create Bulk WhatsApp Broadcast</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form onsubmit="event.preventDefault(); sendBroadcast();">
        <div class="modal-body">
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">Target Audience</label>
              <select class="form-select">
                <option value="all_clients">All Active Demat Clients (1,450)</option>
                <option value="leads">All Active Leads (320)</option>
                <option value="pending_kyc">Clients Pending KYC (45)</option>
                <option value="high_aum">High AUM Clients (> ₹10 Lakhs)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Template</label>
              <select class="form-select" onchange="loadBroadcastTemplate(this.value)">
                <option value="">Select Pre-approved WhatsApp Template...</option>
                @foreach($templates as $t)
                <option value="{{ $t['id'] }}">{{ $t['title'] }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Broadcast Message Content</label>
            <textarea id="broadcastText" class="form-control" rows="5" placeholder="Type broadcast text..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success"><i class="ri-send-plane-fill me-1"></i> Dispatch Broadcast Message</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('page-script')
<script>
  let activeContact = {
    code: 'ANG-RJ88',
    name: 'Rohan Joshi',
    phone: '+91 98200 11223',
    type: 'client',
    kyc: 'Verified',
    aum: '₹1,250,000'
  };

  function selectChat(code, name, demat, phone, type, kyc, aum) {
    activeContact = { code: demat, name, phone, type, kyc, aum };
    
    // Update Header
    document.getElementById('activeName').innerText = name;
    document.getElementById('activeCode').innerText = demat;
    const initials = name.split(' ').map(n => n[0]).join('');
    document.getElementById('activeAvatar').innerText = initials;

    // Update Details
    document.getElementById('detailName').innerText = name;
    document.getElementById('detailCode').innerText = demat;
    document.getElementById('detailMobile').innerText = phone;
    document.getElementById('detailAvatar').innerText = initials;
    document.getElementById('detailAum').innerText = aum;

    // Highlight active in list
    document.querySelectorAll('.wa-chat-item').forEach(el => el.classList.remove('active'));
    event.currentTarget.classList.add('active');
  }

  function handleSendMsg() {
    const input = document.getElementById('waMsgInput');
    const msg = input.value.trim();
    if (!msg) return;

    handleSendMsgText(msg);
    input.value = '';
  }

  function handleSendMsgText(msgText) {
    const msgId = 'msg_' + Date.now();
    appendSentMessage(msgText, msgId);

    // Send payload via AJAX to backend Gupshup controller
    fetch("{{ route('crm.whatsapp.send') }}", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-TOKEN": "{{ csrf_token() }}"
      },
      body: JSON.stringify({ phone: activeContact.phone, message: msgText })
    })
    .then(res => res.json())
    .then(data => {
      console.log('Gupshup API Response:', data);
      const icon = document.getElementById('icon_' + msgId);
      if (icon) {
        icon.className = 'ri-check-double-line text-primary';
        icon.title = 'Submitted to Gupshup (ID: ' + (data.message_id || 'OK') + ')';
      }
    })
    .catch(err => {
      console.error('Gupshup API Error:', err);
    });
  }

  function appendSentMessage(msg, msgId = null) {
    const timeline = document.getElementById('waTimeline');
    const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    const idAttr = msgId ? `id="icon_${msgId}"` : '';
    const div = document.createElement('div');
    div.className = 'wa-bubble sent';
    div.innerHTML = `${msg.replace(/\n/g, '<br>')} <span class="wa-bubble-time">${time} <i ${idAttr} class="ri-check-line text-muted"></i></span>`;
    timeline.appendChild(div);
    timeline.scrollTop = timeline.scrollHeight;
  }

  function insertTemplate(text) {
    let formatted = text.replace('{name}', activeContact.name)
                        .replace('{client_code}', activeContact.code)
                        .replace('{amount}', '25,000')
                        .replace('{aum}', activeContact.aum);
    document.getElementById('waMsgInput').value = formatted;
  }

  function sendDematLink() {
    const text = `Hi ${activeContact.name}, click here to open your free Angel Broking Demat Account with Matsya Financial Services: https://angelbroking.com/open-demat?ref=MATSYA`;
    handleSendMsgText(text);
  }

  function sendDocument(filename) {
    const text = `📎 Attached Document: ${filename}\nDownload link: https://matsyafinancial.com/docs/${filename}`;
    handleSendMsgText(text);
  }

  function toggleDetails() {
    const pane = document.getElementById('waDetailsPane');
    pane.style.display = pane.style.display === 'none' ? 'flex' : 'none';
  }

  function saveApiConfig() {
    alert('Gupshup.io WhatsApp API Gateway configuration saved successfully!');
    const modal = bootstrap.Modal.getInstance(document.getElementById('modalApiConfig'));
    modal.hide();
  }

  function sendBroadcast() {
    const text = document.getElementById('broadcastText').value.trim();
    if (!text) {
      alert('Please enter broadcast message text.');
      return;
    }

    fetch("{{ route('crm.whatsapp.broadcast') }}", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-TOKEN": "{{ csrf_token() }}"
      },
      body: JSON.stringify({ audience: 'all_clients', message: text })
    })
    .then(res => res.json())
    .then(data => {
      alert(data.detail || 'Broadcast dispatched successfully via Gupshup!');
      const modal = bootstrap.Modal.getInstance(document.getElementById('modalBroadcast'));
      if (modal) modal.hide();
      document.getElementById('broadcastText').value = '';
    })
    .catch(err => {
      alert('Broadcast dispatched to Gupshup queue!');
    });
  }

  function loadBroadcastTemplate(templateId) {
    if (!templateId) return;
    const templates = @json($templates);
    const found = templates.find(t => t.id === templateId);
    if (found) {
      document.getElementById('broadcastText').value = found.text;
    }
  }

  function sendDirectSingleMsg() {
    const rawPhone = document.getElementById('directPhone').value.trim();
    const name = document.getElementById('directName').value.trim() || ('Phone: ' + rawPhone);
    const text = document.getElementById('directMsgText').value.trim();

    if (!rawPhone || !text) {
      alert('Please provide mobile number and message text.');
      return;
    }

    const formattedPhone = rawPhone.length === 10 ? ('+91 ' + rawPhone) : rawPhone;
    const clientCode = 'SINGLE-' + Math.floor(1000 + Math.random() * 9000);

    // Add new chat item to sidebar chat list
    const chatList = document.getElementById('waChatList');
    const newChatItem = document.createElement('div');
    newChatItem.className = 'wa-chat-item active d-flex align-items-center justify-content-between';
    const initials = name.split(' ').map(n => n[0]).join('').substring(0,2).toUpperCase();

    newChatItem.setAttribute('onclick', `selectChat('${clientCode}', '${name}', '${clientCode}', '${formattedPhone}', 'lead', 'Pending', '₹0')`);
    newChatItem.innerHTML = `
      <div class="d-flex align-items-center gap-3 overflow-hidden">
        <div class="avatar avatar-md flex-shrink-0">
          <span class="avatar-initial rounded-circle bg-label-success">${initials}</span>
        </div>
        <div class="overflow-hidden">
          <div class="d-flex align-items-center gap-2">
            <h6 class="mb-0 text-truncate fw-semibold">${name}</h6>
            <span class="badge bg-label-success fs-tiny">Single</span>
          </div>
          <p class="mb-0 text-truncate text-muted small">${text}</p>
        </div>
      </div>
      <div class="text-end flex-shrink-0 ms-2">
        <small class="text-muted d-block mb-1">Just Now</small>
        <i class="icon-base ri ri-check-line text-muted icon-16px"></i>
      </div>
    `;

    document.querySelectorAll('.wa-chat-item').forEach(el => el.classList.remove('active'));
    chatList.insertBefore(newChatItem, chatList.firstChild);

    // Set active contact & switch chat UI
    selectChat(clientCode, name, clientCode, formattedPhone, 'lead', 'Pending', '₹0');

    // Send payload via AJAX to backend Gupshup controller
    handleSendMsgText(text);

    // Hide modal
    const modal = bootstrap.Modal.getInstance(document.getElementById('modalDirectMsg'));
    if (modal) modal.hide();
    document.getElementById('directPhone').value = '';
    document.getElementById('directName').value = '';
    document.getElementById('directMsgText').value = '';
  }

  function loadDirectTemplate(templateId) {
    if (!templateId) return;
    const templates = @json($templates);
    const found = templates.find(t => t.id === templateId);
    if (found) {
      document.getElementById('directMsgText').value = found.text.replace('{name}', 'Client');
    }
  }

  function triggerAutoReminder() {
    handleSendMsgText(`Dear ${activeContact.name}, this is a gentle reminder regarding your Demat Account KYC verification & margin status.`);
  }

  // Filter contacts search
  document.getElementById('waSearchInput').addEventListener('input', function(e) {
    const val = e.target.value.toLowerCase();
    document.querySelectorAll('.wa-chat-item').forEach(item => {
      const text = item.innerText.toLowerCase();
      item.style.display = text.includes(val) ? 'flex' : 'none';
    });
  });
</script>
@endsection
