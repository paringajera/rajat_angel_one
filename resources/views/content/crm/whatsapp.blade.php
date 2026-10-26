@extends('layouts/layoutMaster')

@section('title', 'Matsya WhatsApp | Financial CRM & Wealth Management')

@section('page-style')
  <style>
    /* Lock layout height to viewport & eliminate full-page scroll */
    html,
    body {
      overflow: hidden !important;
      height: 100% !important;
    }

    .content-wrapper {
      padding-bottom: 0 !important;
      overflow: hidden !important;
      height: 100% !important;
    }

    .wa-app-card {
      height: calc(100vh - 128px);
      height: calc(100dvh - 128px);
      border: 1px solid #e9edef;
      border-radius: 12px;
      overflow: hidden;
      background: #ffffff;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
      display: flex;
      flex-direction: column;
    }

    .wa-container {
      height: 100%;
      min-height: 0;
      flex: 1;
      background-color: #f0f2f5;
      overflow: hidden;
    }

    .wa-sidebar {
      width: 340px;
      border-right: 1px solid #e9edef;
      background: #ffffff;
      display: flex;
      flex-direction: column;
      min-height: 0;
      height: 100%;
      flex-shrink: 0;
    }

    .wa-sidebar-header {
      background: #f0f2f5;
      padding: 10px 14px;
      border-bottom: 1px solid #e9edef;
    }

    .wa-search-box {
      background: #f0f2f5;
      padding: 8px 12px;
      border-bottom: 1px solid #e9edef;
    }

    .wa-action-toolbar {
      display: flex;
      align-items: center;
      gap: 6px;
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
      white-space: nowrap;
      max-width: 100%;
      padding-bottom: 2px;
      scrollbar-width: none;
    }

    .wa-action-toolbar::-webkit-scrollbar {
      display: none;
    }

    .wa-action-toolbar .btn {
      flex-shrink: 0 !important;
      white-space: nowrap !important;
    }

    .wa-chat-list {
      overflow-y: auto;
      flex: 1;
      min-height: 0;
    }

    .wa-chat-item {
      padding: 10px 14px;
      border-bottom: 1px solid #f5f6f8;
      cursor: pointer;
      transition: background 0.15s ease-in-out;
    }

    .wa-chat-item:hover,
    .wa-chat-item.active {
      background: #f0f2f5;
    }

    .wa-chat-item.active {
      border-left: 4px solid #00a884;
    }

    .btn-filter {
      font-weight: 500;
      transition: all 0.15s ease-in-out;
    }

    .btn-filter.active {
      background-color: #00a884 !important;
      border-color: #00a884 !important;
      color: #fff !important;
      font-weight: 600;
      box-shadow: 0 1px 3px rgba(0, 168, 132, 0.3) !important;
    }

    .wa-main-chat {
      flex: 1;
      display: flex;
      flex-direction: column;
      background: #efeae2;
      position: relative;
      min-height: 0;
      height: 100%;
    }

    .wa-chat-header {
      background: #f0f2f5;
      padding: 10px 16px;
      border-bottom: 1px solid #e9edef;
      display: flex;
      align-items: center;
      justify-content: space-between;
      z-index: 10;
    }

    .wa-timeline {
      flex: 1;
      overflow-y: auto;
      padding: 16px 24px;
      background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
      background-size: 20px 20px;
      display: flex;
      flex-direction: column;
      gap: 10px;
      min-height: 0;
    }

    .wa-bubble {
      max-width: 70%;
      padding: 8px 12px;
      border-radius: 8px;
      font-size: 0.92rem;
      line-height: 1.45;
      position: relative;
      box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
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
      padding: 10px 14px;
      border-top: 1px solid #e9edef;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .wa-details-pane {
      width: 300px;
      background: #ffffff;
      border-left: 1px solid #e9edef;
      display: flex;
      flex-direction: column;
      overflow-y: auto;
      min-height: 0;
      height: 100%;
    }

    .wa-btn-send {
      background-color: #00a884;
      color: #ffffff;
      border-radius: 50%;
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      border: none;
      flex-shrink: 0;
      transition: background 0.2s;
    }

    .wa-btn-send:hover {
      background-color: #008f6f;
      color: #ffffff;
    }

    /* Cross-browser custom scrollbars (Chrome, Safari, Firefox, Edge) */
    .wa-chat-list,
    .wa-timeline,
    .wa-details-pane {
      scrollbar-width: thin;
      scrollbar-color: #cbd5e1 transparent;
      -webkit-overflow-scrolling: touch;
    }

    .wa-chat-list::-webkit-scrollbar,
    .wa-timeline::-webkit-scrollbar,
    .wa-details-pane::-webkit-scrollbar {
      width: 5px;
      height: 5px;
    }

    .wa-chat-list::-webkit-scrollbar-thumb,
    .wa-timeline::-webkit-scrollbar-thumb,
    .wa-details-pane::-webkit-scrollbar-thumb {
      background-color: rgba(203, 213, 225, 0.8);
      border-radius: 4px;
    }

    /* Native Mobile WhatsApp App Experience (< 992px) */
    @media (max-width: 991.98px) {
      .wa-app-card {
        height: calc(100vh - 145px) !important;
        height: calc(100dvh - 145px) !important;
        border-radius: 0;
        border: none;
        box-shadow: none;
      }

      /* When active chat screen is shown on mobile, collapse page header title for max chat height */
      .wa-app-header-hide-mobile {
        display: none !important;
      }

      body.has-active-mobile-chat .wa-app-card {
        height: calc(100vh - 65px) !important;
        height: calc(100dvh - 65px) !important;
      }

      .wa-sidebar {
        width: 100% !important;
        border-right: none;
      }

      .wa-main-chat {
        width: 100% !important;
        display: none !important;
      }

      .wa-details-pane {
        display: none !important;
      }

      /* Active Mobile Chat View State */
      .wa-container.show-mobile-chat .wa-sidebar {
        display: none !important;
      }

      .wa-container.show-mobile-chat .wa-main-chat {
        display: flex !important;
        width: 100% !important;
        height: 100% !important;
      }

      .wa-bubble {
        max-width: 88% !important;
      }

      .wa-timeline {
        padding: 10px 12px;
      }

      .wa-chat-header {
        padding: 6px 10px;
      }

      .wa-input-footer {
        padding: 8px 8px;
        position: sticky;
        bottom: 0;
        background: #f0f2f5;
        z-index: 20;
        border-top: 1px solid #e9edef;
      }

      .wa-input-footer input {
        font-size: 0.9rem;
      }
    }
  </style>
@endsection

@section('content')
  <!-- Compact Page Title & Unified Action Toolbar -->
  <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2 wa-app-header">
    <div class="d-flex align-items-center gap-2">
      <h5 class="fw-bold mb-0 d-flex align-items-center gap-2 text-dark" style="font-size: 1.15rem;">
        <i class="icon-base ri ri-whatsapp-line text-success icon-24px"></i> Matsya WhatsApp Web
      </h5>
      <span class="badge bg-label-success rounded-pill px-2 py-1 fs-tiny d-none d-md-inline-flex align-items-center">
        <i class="ri-checkbox-circle-fill text-success me-1"></i> Connected
      </span>
    </div>

    <!-- Scrollable Pill Action Toolbar (No text clipping on any mobile browser) -->
    <div class="wa-action-toolbar py-1">
      <button class="btn btn-sm btn-success text-nowrap d-inline-flex align-items-center gap-1" data-bs-toggle="modal"
        data-bs-target="#modalDirectMsg">
        <i class="icon-base ri ri-send-plane-fill icon-16px"></i> Direct Message
      </button>
      <button class="btn btn-sm btn-outline-success text-nowrap d-inline-flex align-items-center gap-1"
        data-bs-toggle="modal" data-bs-target="#modalBroadcast">
        <i class="icon-base ri ri-broadcast-line icon-16px"></i> Broadcast
      </button>
      <button class="btn btn-sm btn-outline-primary text-nowrap d-inline-flex align-items-center gap-1"
        data-bs-toggle="modal" data-bs-target="#modalAutoReplies" onclick="openAutoRepliesModal()">
        <i class="icon-base ri ri-reply-all-line icon-16px"></i> Auto-Replies
        <span class="badge bg-primary text-white rounded-pill ms-1" id="autoRepliesCountBadge" style="font-size: 0.65rem;">3</span>
      </button>
      <button class="btn btn-sm btn-outline-primary text-nowrap d-inline-flex align-items-center gap-1"
        data-bs-toggle="modal" data-bs-target="#modalProfile" onclick="loadGupshupProfile()">
        <i class="icon-base ri ri-user-star-line icon-16px"></i> Profile
      </button>
      <button class="btn btn-sm btn-outline-info text-nowrap d-inline-flex align-items-center gap-1"
        data-bs-toggle="modal" data-bs-target="#modalTemplateList" onclick="loadGupshupTemplates()">
        <i class="icon-base ri ri-file-list-3-line icon-16px"></i> Templates
      </button>
      <button class="btn btn-sm btn-outline-secondary text-nowrap d-inline-flex align-items-center gap-1"
        data-bs-toggle="modal" data-bs-target="#modalApiConfig">
        <i class="icon-base ri ri-key-2-line icon-16px"></i> API
      </button>
      <button class="btn btn-sm btn-outline-warning text-nowrap d-inline-flex align-items-center gap-1"
        id="btnNotification" onclick="requestNotificationPermission()">
        <i class="icon-base ri ri-notification-3-line icon-16px"></i> Notifications
      </button>
    </div>
  </div>

  <!-- Main WhatsApp Layout -->
  <div class="wa-app-card">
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
              <small class="text-success"><i class="ri-checkbox-circle-fill"></i> Connected</small>
            </div>
          </div>
          <div class="d-flex gap-2 text-secondary">
            <i class="icon-base ri ri-refresh-line cursor-pointer icon-20px" title="Refresh Chats" onclick="window.location.reload()"></i>
            <i class="icon-base ri ri-more-2-fill cursor-pointer icon-20px" data-bs-toggle="dropdown"></i>
          </div>
        </div>

        <!-- Search & Filters -->
        <div class="wa-search-box">
          <div class="input-group input-group-merge mb-2">
            <span class="input-group-text"><i class="icon-base ri ri-search-line"></i></span>
            <input type="text" id="waSearchInput" class="form-control form-control-sm"
              placeholder="Search name, mobile or message...">
          </div>
          <div class="btn-group btn-group-sm w-100" role="group" id="waFilterButtonGroup">
            <button type="button" class="btn btn-outline-secondary active btn-filter" data-filter="all" onclick="setConversationFilter('all', this)">All</button>
            <button type="button" class="btn btn-outline-secondary btn-filter" data-filter="client" onclick="setConversationFilter('client', this)">Clients</button>
            <button type="button" class="btn btn-outline-secondary btn-filter" data-filter="lead" onclick="setConversationFilter('lead', this)">Leads</button>
            <button type="button" class="btn btn-outline-secondary btn-filter" data-filter="unread" onclick="setConversationFilter('unread', this)">Unread
              ({{ $unreadTotal ?? 0 }})</button>
          </div>
        </div>

        <!-- Contact List (Loaded in pages of 50 via AJAX with infinite scrolling) -->
        <div class="wa-chat-list" id="waChatList">
          <div id="waChatListLoader" class="text-center py-5 text-muted">
            <div class="spinner-border spinner-border-sm text-primary mb-2" role="status" style="width: 1.5rem; height: 1.5rem;"></div>
            <div class="small fw-semibold">Loading conversations...</div>
          </div>
          <div id="waChatScrollLoader" class="text-center py-3 text-muted w-100" style="display: none;">
            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
            <small class="fw-semibold">Loading next 50 conversations...</small>
          </div>
        </div>
      </div>

      @php
        $firstConv = $conversations[0] ?? null;
        $headerName = $firstConv ? $firstConv->name : 'No Chat Selected';
        $headerCode = $firstConv ? $firstConv->code : 'N/A';
        $headerInitials = $firstConv ? $firstConv->initials : 'WA';
        $headerMobile = $firstConv ? $firstConv->mobile : '';
        $headerAum = $firstConv ? $firstConv->aum : 'N/A';
        $headerKyc = $firstConv ? $firstConv->kyc : 'Pending';
        $headerType = $firstConv ? $firstConv->type : 'Contact';
        $headerBadgeClass = $firstConv ? $firstConv->badge_class : 'bg-label-secondary';
      @endphp

      <!-- Main Chat Window -->
      <div class="wa-main-chat">
        <!-- Chat Header -->
        <div class="wa-chat-header">
          <div class="d-flex align-items-center gap-2 overflow-hidden flex-grow-1" style="min-width: 0;">
            <button class="btn btn-icon btn-text-secondary rounded-circle d-lg-none p-0 flex-shrink-0"
              onclick="showMobileSidebar()" title="Back to Chat List" style="width:34px; height:34px;">
              <i class="icon-base ri ri-arrow-left-line icon-20px"></i>
            </button>
            <div class="avatar avatar-md flex-shrink-0" style="width:36px; height:36px;">
              <span id="activeAvatar" class="avatar-initial rounded-circle {{ $headerBadgeClass }} font-weight-bold"
                style="font-size:0.85rem;">{{ $headerInitials }}</span>
            </div>
            <div class="overflow-hidden flex-grow-1" style="min-width: 0;">
              <h6 id="activeName" class="mb-0 fw-bold text-truncate" style="font-size:0.92rem;">{{ $headerName }}</h6>
              <small id="activeStatus" class="text-muted d-block text-truncate" style="font-size:0.75rem;"><span
                  class="badge bg-success badge-dot me-1"></span> online |
                Code: <strong id="activeCode">{{ $headerCode }}</strong></small>
            </div>
          </div>

          <div class="d-flex align-items-center gap-1 flex-shrink-0 ms-1">
            <!-- Quick Template Selector -->
            <div class="dropdown">
              <button class="btn btn-sm btn-outline-success dropdown-toggle d-flex align-items-center gap-1 px-2 py-1"
                type="button" data-bs-toggle="dropdown" style="font-size: 0.82rem; white-space: nowrap;">
                <i class="icon-base ri ri-file-text-line"></i> <span class="d-none d-sm-inline">Templates</span>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow">
                <li>
                  <h6 class="dropdown-header">Matsya Financial Templates</h6>
                </li>
                @foreach($templates as $tmpl)
                  @if(strtoupper($tmpl['status'] ?? '') === 'APPROVED')
                    <li>
                      <a class="dropdown-item cursor-pointer" onclick="setSelectedTemplate('{{ $tmpl['id'] }}', '{{ addslashes($tmpl['title']) }}', `{{ addslashes($tmpl['text']) }}`, '{{ addslashes($tmpl['media_url'] ?? '') }}', '{{ $tmpl['type'] ?? 'TEXT' }}')">
                        <strong>{{ $tmpl['title'] }}</strong>
                        <small class="d-block text-muted">{{ $tmpl['category'] }} @if(!empty($tmpl['media_url']))<span class="badge bg-label-success ms-1 fs-tiny"><i class="ri-image-line"></i> Media</span>@endif</small>
                      </a>
                    </li>
                  @endif
                @endforeach
              </ul>
            </div>

            <!-- Compact Demat Link Button -->
            <button class="btn btn-sm btn-primary d-flex align-items-center gap-1 px-2 py-1" onclick="sendDematLink()"
              style="font-size: 0.82rem; white-space: nowrap;" title="Send Demat Account Opening Link">
              <i class="icon-base ri ri-link-m"></i> <span class="d-none d-sm-inline">Demat Link</span><span
                class="d-sm-none">Link</span>
            </button>

            <i class="icon-base ri ri-user-search-line icon-18px text-secondary cursor-pointer ms-1 d-none d-md-inline-block"
              onclick="toggleDetails()" title="Toggle Client Details"></i>
          </div>
        </div>

        <!-- Chat Timeline (Loaded dynamically from crm_whatsapp_logs database table) -->
        <div class="wa-timeline" id="waTimeline">
          <div class="text-center my-4 text-muted">
            <div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>
            Loading chat history ...
          </div>
        </div>

        <!-- Template Media Attachment Indicator -->
        <div id="activeTemplateMediaBadge" class="px-3 py-1 bg-label-success rounded-top d-flex justify-content-between align-items-center border-top border-success" style="display: none !important;">
          <small class="fw-semibold text-success d-flex align-items-center">
            <i class="icon-base ri ri-image-line me-1"></i> Attached Template Image: <span id="activeTplMediaName" class="ms-1 fw-bold"></span>
            <a href="#" id="activeTplMediaLink" target="_blank" class="ms-2 badge bg-success text-white py-0 fs-tiny"><i class="ri-eye-line me-1"></i>View Image</a>
          </small>
          <button type="button" class="btn-close btn-sm p-1" style="font-size: 0.65rem;" onclick="clearSelectedTemplate()" title="Remove Template Media"></button>
        </div>

        <!-- Input Footer -->
        <div class="wa-input-footer gap-1">
          <div class="dropup">
            <button class="btn btn-icon btn-text-secondary rounded-circle" type="button" data-bs-toggle="dropdown"
              title="Attach Document">
              <i class="icon-base ri ri-attachment-2 icon-22px"></i>
            </button>
            <ul class="dropdown-menu shadow">
              <li><a class="dropdown-item" href="javascript:;" onclick="sendDocument('Portfolio_Statement.pdf')"><i
                     class="icon-base ri ri-file-pdf-line me-2 text-danger"></i> Portfolio Statement PDF</a></li>
              <li><a class="dropdown-item" href="javascript:;" onclick="sendDocument('Demat_Account_Guide.pdf')"><i
                     class="icon-base ri ri-file-text-line me-2 text-primary"></i> Demat Opening Guide</a></li>
              <li><a class="dropdown-item" href="javascript:;" onclick="sendDocument('KYC_Form_AngelBroking.pdf')"><i
                     class="icon-base ri ri-file-user-line me-2 text-success"></i> KYC Form</a></li>
            </ul>
          </div>

          <div class="dropup">
            <button class="btn btn-icon btn-text-secondary rounded-circle" type="button" data-bs-toggle="dropdown"
              title="Pre-Approved Gupshup Templates">
              <i class="icon-base ri ri-file-list-3-line icon-22px text-info"></i>
            </button>
            <ul class="dropdown-menu shadow" style="min-width: 280px;">
              <li class="dropdown-header fw-bold text-uppercase fs-tiny">Gupshup WhatsApp Templates (Approved)</li>
              @foreach($templates as $t)
                @if(strtoupper($t['status'] ?? '') === 'APPROVED')
                  <li>
                    <a class="dropdown-item py-2" href="javascript:;"
                      onclick="setSelectedTemplate('{{ $t['id'] }}', '{{ addslashes($t['title']) }}', `{{ addslashes($t['text']) }}`, '{{ addslashes($t['media_url'] ?? '') }}', '{{ $t['type'] ?? 'TEXT' }}')">
                      <div class="fw-semibold text-truncate" style="max-width: 250px;">{{ $t['title'] }}</div>
                      <small class="text-muted d-block fs-tiny">{{ $t['category'] }} @if(!empty($t['media_url']))<span class="badge bg-label-success ms-1 fs-tiny"><i class="ri-image-line"></i> Media</span>@endif</small>
                    </a>
                  </li>
                @endif
              @endforeach
              <li>
                <hr class="dropdown-divider">
              </li>
              <li>
                <a class="dropdown-item text-primary text-center fw-semibold py-1" href="javascript:;"
                  data-bs-toggle="modal" data-bs-target="#modalTemplateList" onclick="loadGupshupTemplates()">
                  <i class="ri-external-link-line me-1"></i> Browse All Templates
                </a>
              </li>
            </ul>
          </div>

          <input type="text" id="waMsgInput" class="form-control"
            placeholder="Type a message or select a Quick Template above..."
            onkeypress="if(event.key === 'Enter') handleSendMsg()">

          <button class="wa-btn-send" onclick="handleSendMsg()">
            <i class="icon-base ri ri-send-plane-2-fill icon-20px"></i>
          </button>
        </div>
      </div>

      <!-- Right Drawer: Client 360 Information -->
      <div class="wa-details-pane p-4" id="waDetailsPane">
        <div class="text-center mb-4">
          <div class="avatar avatar-xl mx-auto mb-2">
            <span id="detailAvatar"
              class="avatar-initial rounded-circle {{ $headerBadgeClass }} font-weight-bold fs-3">{{ $headerInitials }}</span>
          </div>
          <h5 id="detailName" class="mb-1 fw-bold">{{ $headerName }}</h5>
          <p id="detailMobile" class="text-muted small mb-1">{{ $headerMobile }}</p>
          <span id="detailBadge" class="badge {{ $headerBadgeClass }}">{{ $headerType }}</span>
        </div>

        <hr class="my-3">

        <h6 class="fw-bold mb-3">Financial Profile (360°)</h6>
        <div class="d-flex justify-content-between mb-2">
          <span class="text-muted">Trading Code:</span>
          <strong id="detailCode">{{ $headerCode }}</strong>
        </div>
        <div class="d-flex justify-content-between mb-2">
          <span class="text-muted">Total AUM:</span>
          <strong id="detailAum" class="text-success">{{ $headerAum }}</strong>
        </div>
        <div class="d-flex justify-content-between mb-2">
          <span class="text-muted">KYC Status:</span>
          <span id="detailKyc" class="badge bg-success">{{ $headerKyc }}</span>
        </div>
        <div class="d-flex justify-content-between mb-2">
          <span class="text-muted">Assigned RM:</span>
          <span>Rajesh Sharma</span>
        </div>

        <hr class="my-3">

        <!-- <h6 class="fw-bold mb-3">Gupshup.io WhatsApp Integration</h6>
                            <div class="alert alert-success py-2 px-3 mb-3" style="font-size:0.85rem">
                              <i class="ri-checkbox-circle-fill me-1"></i> Gupshup.io WhatsApp API Active<br>
                              <small class="d-block mt-1 text-muted">API Key: <code>sk_2481...74f3</code></small>
                              <small class="d-block text-muted">Sender Phone: <code>{{ $gupshupConfig['source_phone'] ?? '919328282633' }}</code></small>
                            </div> -->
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
          <h5 class="modal-title fw-bold"><i class="ri-whatsapp-line text-success me-2"></i> WhatsApp API
            Gateway</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="waApiForm" onsubmit="event.preventDefault(); saveApiConfig();">
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">WhatsApp Provider</label>
              <select id="apiProvider" class="form-select">
                <option value="gupshup" selected>WhatsApp Enterprise API (Active)</option>
                <option value="meta">Meta WhatsApp Cloud API</option>
                <option value="ultramsg">UltraMsg WhatsApp API</option>
                <option value="twilio">Twilio for WhatsApp</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label"> Key (from .env)</label>
              <input type="text" id="apiKey" class="form-control"
                value="{{ $gupshupConfig['api_key'] ?? 'sk_2481c74218e347b8ac4a2a48552574f3' }}" readonly>
            </div>
            <div class="mb-3">
              <label class="form-label">Gupshup App Name / Sender Number</label>
              <input type="text" id="phoneId" class="form-control"
                value="{{ $gupshupConfig['source_phone'] ?? '919820011223' }}" placeholder="Enter Gupshup Sender Number">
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
          <h5 class="modal-title fw-bold"><i class="ri-whatsapp-line text-success me-2"></i> Send Message to Custom Single
            Mobile Number</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form onsubmit="event.preventDefault(); sendDirectSingleMsg();">
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Recipient Mobile Number (Single Number)</label>
              <div class="input-group">
                <span class="input-group-text">+91</span>
                <input type="text" id="directPhone" class="form-control"
                  placeholder="Enter 10-digit mobile number (e.g. 9876543210)" required>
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
                  @if(strtoupper($t['status'] ?? '') === 'APPROVED')
                    <option value="{{ $t['id'] }}">{{ $t['title'] }}</option>
                  @endif
                @endforeach
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">WhatsApp Message Content</label>
              <textarea id="directMsgText" class="form-control" rows="4" placeholder="Type WhatsApp message here..."
                required></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-success"><i class="ri-send-plane-fill me-1"></i> Send via Gupshup
              API</button>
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
          <h5 class="modal-title fw-bold"><i class="ri-database-2-line text-info me-2"></i> WhatsApp API Request &
            Response JSON Logs (crm_whatsapp_logs)</h5>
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
                @forelse($logs ?? [] as $log)
                  <tr>
                    <td><strong>#{{ $log->id }}</strong></td>
                    <td><span class="badge bg-label-primary">+{{ $log->mobile_number }}</span></td>
                    <td>
                      <details>
                        <summary class="btn btn-xs btn-outline-secondary">View Request JSON</summary>
                        <pre class="bg-dark text-light p-2 rounded mt-2"
                          style="font-size:0.75rem; max-width:350px; white-space:pre-wrap;">{{ json_encode($log->request, JSON_PRETTY_PRINT) }}</pre>
                      </details>
                    </td>
                    <td>
                      <details>
                        <summary class="btn btn-xs btn-outline-success">View Response JSON</summary>
                        <pre class="bg-dark text-light p-2 rounded mt-2"
                          style="font-size:0.75rem; max-width:350px; white-space:pre-wrap;">{{ json_encode($log->responce_send, JSON_PRETTY_PRINT) }}</pre>
                      </details>
                    </td>
                    <td>{{ $log->whatsapp_msg_template_id ?? 'N/A' }}</td>
                    <td><small class="text-muted">{{ $log->created_at->format('Y-m-d H:i:s') }}</small></td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="6" class="text-center py-4 text-muted">No WhatsApp JSON log entries recorded yet. Send a
                      message to populate logs.</td>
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
        <div class="modal-header bg-label-primary py-3">
          <h5 class="modal-title fw-bold text-primary">
            <i class="ri-broadcast-line text-success me-2"></i> Create Bulk WhatsApp Broadcast
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="formBulkBroadcast" onsubmit="event.preventDefault(); sendBroadcast();">
          @csrf
          <input type="hidden" id="broadcastGupshupTemplateId" name="template_id" value="">
          <div class="modal-body">
            <!-- Row: Audience and Template selectors -->
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold" for="broadcastAudienceSelect">
                  <i class="ri-group-line me-1 text-primary"></i> Target Audience <span class="text-danger">*</span>
                </label>
                <select class="form-select" id="broadcastAudienceSelect" onchange="loadAudienceRecipients(this.value)">
                  <option value="all_active_clients" selected>All Active Demat Clients (1,121)</option>
                  <option value="all_clients">All Angel One Clients (1,275)</option>
                  <option value="high_aum">High AUM Clients (> ₹5 Lakhs - 102)</option>
                  <option value="leads">All Active Leads</option>
                  <option value="all_contacts">All Contacts (Clients & Leads)</option>
                  <option value="custom_only">Custom Numbers Only (Manual Add)</option>
                </select>
                <small class="text-muted fs-tiny">Select audience to dynamically view & select phone numbers</small>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold" for="broadcastTemplateSelect">
                  <i class="ri-layout-masonry-line me-1 text-primary"></i> WhatsApp Template <span class="text-danger">*</span>
                </label>
                <select class="form-select" id="broadcastTemplateSelect" onchange="onBroadcastTemplateChange(this.value)" required>
                  <option value="">-- Select Pre-Approved Template --</option>
                  @foreach($templates as $t)
                    @if(strtoupper($t['status'] ?? '') === 'APPROVED')
                      <option value="{{ $t['id'] }}">
                        {{ $t['title'] }} [{{ $t['category'] ?? 'UTILITY' }}]
                      </option>
                    @endif
                  @endforeach
                </select>
                <small class="text-muted fs-tiny">Only approved Meta/Gupshup templates are dispatched</small>
              </div>
            </div>

            <!-- COLLAPSIBLE AUDIENCE PHONE NUMBERS CARD (COLLEBS MODE) -->
            <div class="card border border-primary-subtle shadow-xs mb-3" id="audienceRecipientsCard">
              <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                  <span class="fw-semibold text-primary">
                    <i class="ri-phone-line me-1"></i> Target Audience Phone Numbers
                  </span>
                  <span class="badge bg-primary" id="broadcastRecipientsBadge">0 Numbers</span>
                </div>
                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#collapseRecipientsList" aria-expanded="true" aria-controls="collapseRecipientsList" id="btnToggleRecipientsCollapse">
                  <i class="ri-arrow-down-s-line me-1"></i> Toggle Numbers (<span id="recipientCountShort">0</span>)
                </button>
              </div>
              <div class="collapse show" id="collapseRecipientsList">
                <div class="card-body p-2 bg-white border-top">
                  <!-- Checklist Header Bar: Select All & Search -->
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 px-1">
                    <div class="form-check mb-0">
                      <input class="form-check-input" type="checkbox" id="checkSelectAllRecipients" checked onchange="toggleSelectAllRecipients(this.checked)">
                      <label class="form-check-label fw-semibold fs-tiny cursor-pointer" for="checkSelectAllRecipients">
                        Select All (<span id="selectedCountText">0 selected</span>)
                      </label>
                    </div>
                    <div style="min-width: 220px;" class="ms-auto">
                      <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted border-end-0 py-0"><i class="ri-search-line"></i></span>
                        <input type="text" id="filterRecipientsInput" class="form-control form-control-sm border-start-0 ps-1" placeholder="Search name, code, or number..." oninput="filterRecipientsList(this.value)">
                      </div>
                    </div>
                  </div>

                  <!-- Scrollable Recipients Checklist -->
                  <div id="recipientsListContainer" class="list-group list-group-flush border rounded" style="max-height: 180px; overflow-y: auto;">
                    <div class="text-center py-3 text-muted fs-tiny">
                      <span class="spinner-border spinner-border-sm me-1"></span> Loading numbers for audience...
                    </div>
                  </div>

                  <!-- Add Custom / Test Number or Client Code (Single or Comma-separated) -->
                  <div class="mt-2 pt-2 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <label class="form-label fw-semibold text-dark mb-0 fs-tiny" for="addCustomRecipientInput">
                        <i class="icon-base ri ri-user-add-line text-primary me-1"></i> Add Custom Mobile Number(s) / Client Code(s)
                      </label>
                      <span id="customMobileCountBadge" class="badge bg-label-info fs-tiny" style="display: none;"></span>
                    </div>
                    <div class="d-flex gap-2">
                      <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted fw-semibold"><i class="icon-base ri ri-search-line"></i></span>
                        <input type="text" id="addCustomRecipientInput" class="form-control" placeholder="Enter Mobile (e.g. 9876543210) or Client Code (e.g. A530505, JOJMA1298)...">
                      </div>
                      <button type="button" id="btnAddCustomRecipients" class="btn btn-sm btn-primary text-nowrap" onclick="addCustomRecipientNumber()">
                        <i class="icon-base ri ri-add-line me-1"></i> Add Number / Code
                      </button>
                    </div>
                    <small class="text-muted fs-tiny d-block mt-1">
                      <i class="icon-base ri ri-information-line text-primary me-1"></i> Enter 10-digit mobile number(s) or Angel One client code(s). Multiple items can be separated by comma (e.g. <code>9876543210, A530505, JOJMA1298</code>).
                    </small>
                    <div id="customRecipientFeedback" class="alert py-1 px-2 fs-tiny mt-1 mb-0" style="display: none;"></div>
                  </div>
                </div>
              </div>
            </div>

            <!-- LIVE TEMPLATE PREVIEW & VARIABLES (LIKE SEND TEST MSG UI) -->
            <div id="broadcastPreviewCard" class="card border border-info-subtle mb-3" style="display: none;">
              <div class="card-header bg-label-info py-2 px-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-info">
                  <i class="ri-message-2-line me-1"></i> WhatsApp Message Preview
                </h6>
                <div>
                  <span class="badge bg-success me-1" id="broadcastPreviewBadge">APPROVED</span>
                  <small class="text-muted">Gupshup ID: <code id="broadcastPreviewGupshupId">-</code></small>
                </div>
              </div>
              <div class="card-body py-3">
                <!-- Media Preview if applicable -->
                <div id="broadcastPreviewMedia" class="mb-2 text-center" style="display: none;">
                  <img id="broadcastPreviewImg" src="" class="img-fluid rounded border shadow-sm" style="max-height: 160px; max-width: 100%; object-fit: contain;" alt="Template Sample Image">
                </div>

                <!-- Template Message Text Bubble -->
                <div class="p-3 bg-light rounded border mb-2 font-monospace fs-small text-dark" style="white-space: pre-wrap; line-height: 1.6;" id="broadcastPreviewBody">
                  -
                </div>

                <!-- Template Variables Inputs -->
                <div id="broadcastVarsWrapper" class="mt-3 pt-3 border-top" style="display: none;">
                  <label class="form-label fw-semibold text-dark mb-1">
                    <i class="ri-brackets-line me-1 text-primary"></i> Template Variables Values (Auto-Mapped)
                  </label>
                  <small class="text-muted d-block mb-2 fs-tiny">Enter parameter values for the template placeholders. You can use <code>{name}</code> to dynamically substitute each contact's real name.</small>
                  <div id="broadcastVarsFields" class="row g-2">
                    <!-- Populated dynamically -->
                  </div>
                </div>
              </div>
            </div>

            <!-- Live Alert Box -->
            <div id="broadcastAlertBox" class="alert py-2 px-3 fs-tiny mb-2" style="display: none;"></div>
          </div>
          <div class="modal-footer d-flex justify-content-between align-items-center">
            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" id="btnDispatchBroadcast" class="btn btn-success">
              <i class="ri-send-plane-fill me-1"></i> Dispatch Broadcast Message (<span id="btnDispatchCount">0</span>)
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal: Gupshup Business Profile -->
  <div class="modal fade" id="modalProfile" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white py-3">
          <h5 class="modal-title text-white fw-bold d-flex align-items-center gap-2">
            <i class="ri-user-star-line fs-4"></i> Gupshup WhatsApp Business Profile Data
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4">
          <div id="profileLoading" class="text-center py-4">
            <div class="spinner-border text-primary me-2" role="status"></div>
            <span>Fetching live profile data from Gupshup Enterprise API...</span>
          </div>
          <div id="profileContent" style="display: none;">
            <div class="d-flex align-items-center gap-3 p-3 rounded bg-label-primary mb-4">
              <div class="avatar avatar-xl">
                <span class="avatar-initial rounded-circle bg-primary text-white fs-3 font-weight-bold">MF</span>
              </div>
              <div>
                <div class="d-flex align-items-center gap-2">
                  <h5 class="mb-0 fw-bold">Matsya Financial Services</h5>
                  <span class="badge bg-success"><i class="ri-checkbox-circle-fill me-1"></i> Connected</span>
                </div>
                <small class="text-muted font-monospace d-block mt-1">App ID: <strong
                    id="profileAppId">fd370ea6-9f66-49dd-b578-6673edbf1985</strong></small>
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <div class="card card-border-shadow-primary h-100 p-3">
                  <small class="text-muted text-uppercase fw-semibold fs-tiny mb-1">Official WhatsApp Sender
                    Number</small>
                  <div class="d-flex align-items-center gap-2">
                    <i class="ri-whatsapp-fill text-success fs-4"></i>
                    <span class="fs-5 fw-bold font-monospace" id="profilePhone">+91 93282 82633</span>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="card card-border-shadow-info h-100 p-3">
                  <small class="text-muted text-uppercase fw-semibold fs-tiny mb-1">Gupshup App Name</small>
                  <div class="d-flex align-items-center gap-2">
                    <i class="ri-apps-2-fill text-info fs-4"></i>
                    <span class="fs-5 fw-bold font-monospace" id="profileAppName">matsyaService</span>
                  </div>
                </div>
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label text-muted fw-semibold">Business Vertical (Category)</label>
                <input type="text" class="form-control fw-bold" id="profileCategory" readonly style="background:#f8f9fa;">
              </div>
              <div class="col-md-6">
                <label class="form-label text-muted fw-semibold">Profile Email</label>
                <input type="text" class="form-control" id="profileEmail" readonly style="background:#f8f9fa;">
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label text-muted fw-semibold">Business Description (About)</label>
              <textarea class="form-control" id="profileDesc" rows="3" readonly style="background:#f8f9fa;"></textarea>
            </div>

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label text-muted fw-semibold">Website</label>
                <input type="text" class="form-control" id="profileWebsite" readonly style="background:#f8f9fa;">
              </div>
              <div class="col-md-6">
                <label class="form-label text-muted fw-semibold">Gupshup Inbound Webhook URL</label>
                <div class="input-group">
                  <input type="text" class="form-control font-monospace" id="profileWebhook" readonly
                    style="background:#f8f9fa;">
                  <button class="btn btn-outline-secondary" type="button"
                    onclick="navigator.clipboard.writeText(document.getElementById('profileWebhook').value); alert('Webhook URL copied!');">Copy</button>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Gupshup Pre-approved Template System -->
  <div class="modal fade" id="modalTemplateList" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-info text-white py-3">
          <h5 class="modal-title text-white fw-bold d-flex align-items-center gap-2">
            <i class="ri-file-list-3-line fs-4"></i> Gupshup Pre-Approved WhatsApp Template System
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4">
          <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div class="btn-group btn-group-sm" role="group" id="tplCategoryFilter">
              <button type="button" class="btn btn-outline-primary active" onclick="filterTemplates('all', this)">All
                Templates</button>
              <button type="button" class="btn btn-outline-primary"
                onclick="filterTemplates('Account Opening', this)">Account Opening</button>
              <button type="button" class="btn btn-outline-primary"
                onclick="filterTemplates('KYC & Compliance', this)">KYC</button>
              <button type="button" class="btn btn-outline-primary"
                onclick="filterTemplates('Trading Alerts', this)">Margin Calls</button>
              <button type="button" class="btn btn-outline-primary"
                onclick="filterTemplates('Portfolio & Reports', this)">AUM Reports</button>
              <button type="button" class="btn btn-outline-primary"
                onclick="filterTemplates('Investments', this)">SIP</button>
            </div>
            <small class="text-muted"><i class="ri-checkbox-circle-line text-success"></i> Pre-Approved </small>
          </div>

          <div id="tplLoading" class="text-center py-4">
            <div class="spinner-border text-info me-2" role="status"></div>
            <span>Loading template library from Gupshup Gateway...</span>
          </div>

          <div class="row g-3" id="templatesContainer" style="display: none;">
            <!-- Template cards will be dynamically rendered via JS -->
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Dynamic WhatsApp Auto-Replies & Bot Rules Manager -->
  <div class="modal fade" id="modalAutoReplies" tabindex="-1" aria-hidden="true">
    <style>
      #modalAutoReplies [class*="ri-"],
      #modalAutoReplies .ri {
        display: inline-block;
        width: 1em;
        height: 1em;
        vertical-align: -0.15em;
        background-color: currentColor;
        -webkit-mask-image: var(--svg);
        mask-image: var(--svg);
        -webkit-mask-repeat: no-repeat;
        mask-repeat: no-repeat;
        -webkit-mask-size: 100% 100%;
        mask-size: 100% 100%;
      }
    </style>
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white py-3">
          <div>
            <h5 class="modal-title text-white fw-bold d-flex align-items-center gap-2 mb-0">
              <i class="icon-base ri ri-reply-all-line fs-4"></i> WhatsApp Dynamic Auto-Replies & Bot Rules
            </h5>
            <small class="text-white-50">Set dynamic incoming trigger keywords and automatic reply messages</small>
          </div>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4">
          <!-- Live Alert Box -->
          <div id="autoReplyAlert" class="alert py-2 px-3 fs-tiny mb-3" style="display: none;"></div>

          <div class="row g-4">
            <!-- Left Column: Add / Edit Form -->
            <div class="col-lg-5 col-md-12">
              <div class="card border shadow-sm">
                <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                  <span class="fw-bold text-dark fs-small" id="autoReplyFormTitle">
                    <i class="icon-base ri ri-add-circle-line me-1 text-primary"></i> Add Auto-Reply Rule
                  </span>
                  <button type="button" class="btn btn-xs btn-outline-secondary" onclick="resetAutoReplyForm()">
                    <i class="icon-base ri ri-refresh-line me-1"></i> New
                  </button>
                </div>
                <div class="card-body p-3">
                  <form id="formAutoReply" onsubmit="event.preventDefault(); saveAutoReply();">
                    <input type="hidden" id="autoReplyId" value="">

                    <!-- Quick Suggestions Chips -->
                    <div class="mb-3">
                      <label class="form-label fs-tiny text-muted mb-1">Quick Templates / Examples:</label>
                      <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-xs btn-label-primary py-0 px-2"
                          onclick="fillAutoReplyQuick('more info', 'contains', 'Matsya finance will contact you soon..\nor you can call on +91 8866044154 for more information')">
                          more info
                        </button>
                        <button type="button" class="btn btn-xs btn-label-success py-0 px-2"
                          onclick="fillAutoReplyQuick('hiii', 'contains', 'Hello! How are you? How can Matsya Financial Services assist you today?')">
                          hiii
                        </button>
                        <button type="button" class="btn btn-xs btn-label-info py-0 px-2"
                          onclick="fillAutoReplyQuick('demat', 'contains', 'Open a Free Angel One Demat Account with zero AMC for 1st year! Visit: https://angelbroking.com')">
                          demat
                        </button>
                        <button type="button" class="btn btn-xs btn-label-warning py-0 px-2"
                          onclick="fillAutoReplyQuick('call me', 'contains', 'Thank you! Our relationship manager will call you back within 15 minutes.')">
                          call me
                        </button>
                      </div>
                    </div>

                    <!-- Keyword -->
                    <div class="mb-3">
                      <label class="form-label fw-bold fs-tiny text-dark" for="autoReplyKeyword">
                        Incoming Keyword / Trigger Phrase <span class="text-danger">*</span>
                      </label>
                      <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="ri-chat-voice-line"></i></span>
                        <input type="text" id="autoReplyKeyword" class="form-control"
                          placeholder="e.g. more info, hiii, account opening" required>
                      </div>
                      <small class="text-muted fs-tiny">Case-insensitive. Matches customer's incoming WhatsApp message.</small>
                    </div>

                    <!-- Match Condition -->
                    <div class="mb-3">
                      <label class="form-label fw-bold fs-tiny text-dark" for="autoReplyMatchType">
                        Match Condition <span class="text-danger">*</span>
                      </label>
                      <select id="autoReplyMatchType" class="form-select form-select-sm">
                        <option value="contains">Contains (Keyword anywhere in message) - Recommended</option>
                        <option value="exact">Exact Match (Whole message must equal keyword)</option>
                        <option value="starts_with">Starts With / Prefix (Message starts with keyword)</option>
                      </select>
                    </div>

                    <!-- Reply Message -->
                    <div class="mb-3">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold fs-tiny text-dark mb-0" for="autoReplyMessage">
                          Automatic Reply Message <span class="text-danger">*</span>
                        </label>
                        <span id="autoReplyCharCount" class="badge bg-label-secondary fs-tiny">0 chars</span>
                      </div>
                      <textarea id="autoReplyMessage" class="form-control" rows="4"
                        placeholder="Type reply sent to customer via WhatsApp..." required
                        oninput="document.getElementById('autoReplyCharCount').textContent = this.value.length + ' chars'"></textarea>
                      <small class="text-muted fs-tiny">Supports multi-line text and emojis.</small>
                    </div>

                    <!-- Priority & Active Switch -->
                    <div class="row g-2 mb-3 align-items-center">
                      <div class="col-6">
                        <label class="form-label fs-tiny text-muted mb-0" for="autoReplyPriority">Priority</label>
                        <input type="number" id="autoReplyPriority" class="form-control form-control-sm" value="0" min="0" max="999" placeholder="0">
                      </div>
                      <div class="col-6 pt-3">
                        <div class="form-check form-switch">
                          <input class="form-check-input" type="checkbox" id="autoReplyIsActive" checked>
                          <label class="form-check-label fs-small fw-semibold" for="autoReplyIsActive">Active Rule</label>
                        </div>
                      </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="d-flex gap-2">
                      <button type="submit" id="btnSaveAutoReply" class="btn btn-primary btn-sm flex-grow-1">
                        <i class="ri-save-line me-1"></i> Save Auto-Reply Rule
                      </button>
                      <button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetAutoReplyForm()">
                        Clear
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <!-- Right Column: Rules List Table -->
            <div class="col-lg-7 col-md-12">
              <div class="card border shadow-sm">
                <div class="card-header bg-light py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold text-dark fs-small"><i class="icon-base ri ri-list-settings-line me-1 text-primary"></i> Configured Rules</span>
                    <!-- Active vs Trash Tabs -->
                    <div class="btn-group btn-group-sm ms-1" role="group" aria-label="Rule View Filter">
                      <button type="button" class="btn btn-xs btn-primary" id="btnTabActiveRules" onclick="switchAutoReplyTab('active')">
                        Active <span class="badge bg-white text-primary rounded-pill ms-1" id="autoRepliesTableCount">0</span>
                      </button>
                      <button type="button" class="btn btn-xs btn-outline-secondary" id="btnTabTrashRules" onclick="switchAutoReplyTab('trash')" title="View soft-deleted rules in Trash">
                        <i class="icon-base ri ri-delete-bin-line me-1"></i> Trash <span class="badge bg-secondary rounded-pill ms-1" id="autoRepliesTrashCount">0</span>
                      </button>
                    </div>
                  </div>
                  <button type="button" class="btn btn-xs btn-outline-primary" onclick="loadAutoReplies()">
                    <i class="icon-base ri ri-refresh-line me-1"></i> Refresh
                  </button>
                </div>

                <div class="p-2 border-bottom bg-white">
                  <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="icon-base ri ri-search-line"></i></span>
                    <input type="text" id="autoReplySearchInput" class="form-control" placeholder="Search rules by keyword or message..."
                      oninput="filterAutoRepliesTable(this.value)">
                  </div>
                </div>

                <div class="card-body p-0" style="max-height: 480px; overflow-y: auto;">
                  <div id="autoRepliesLoading" class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                    <span class="fs-small text-muted">Loading auto-reply rules...</span>
                  </div>

                  <div id="autoRepliesEmpty" class="text-center py-5 text-muted" style="display: none;">
                    <i class="icon-base ri ri-reply-line fs-1 text-muted d-block mb-2"></i>
                    <p class="mb-1 fw-semibold" id="autoRepliesEmptyTitle">No auto-reply rules found.</p>
                    <small id="autoRepliesEmptySubtitle">Create your first rule on the left to start automating WhatsApp replies!</small>
                  </div>

                  <div class="table-responsive" id="autoRepliesTableWrapper" style="display: none;">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.82rem;">
                      <thead class="table-light sticky-top shadow-xs" style="z-index: 2;">
                        <tr>
                          <th style="min-width: 130px;">Keyword / Condition</th>
                          <th>Reply Message</th>
                          <th class="text-center" style="width: 50px;">Hits</th>
                          <th class="text-center" id="thAutoReplyStatus" style="width: 70px;">Status</th>
                          <th class="text-end" id="thAutoReplyAction" style="width: 95px; min-width: 95px;">Action</th>
                        </tr>
                      </thead>
                      <tbody id="autoRepliesTableBody">
                        <!-- Rendered dynamically -->
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Floating In-App WhatsApp Notification Toast Banner (100% Mobile & Desktop Compatible) -->
  <div id="waInAppToast" class="position-fixed top-0 start-50 translate-middle-x p-3" style="z-index: 9999; max-width: 95%; width: 420px; display: none; transition: all 0.3s ease;">
    <div class="card bg-dark text-white shadow-lg border border-success rounded-3 p-3">
      <div class="d-flex align-items-center justify-content-between mb-1">
        <div class="d-flex align-items-center gap-2">
          <span class="badge bg-success rounded-circle p-1"><i class="ri-whatsapp-line text-white"></i></span>
          <strong id="toastTitle" class="text-truncate" style="max-width: 240px;">New WhatsApp Message</strong>
        </div>
        <button type="button" class="btn-close btn-close-white btn-sm" onclick="hideInAppToast()"></button>
      </div>
      <p id="toastBody" class="small mb-2 text-white-50 text-truncate"></p>
      <div class="text-end">
        <button id="toastActionBtn" class="btn btn-sm btn-success py-1 px-3 fs-tiny">
          <i class="ri-chat-1-line me-1"></i> Open Chat
        </button>
      </div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    let activeContact = {
      code: 'WA-0000',
      name: 'No Chat Selected',
      phone: '',
      type: 'contact',
      kyc: 'Pending',
      aum: 'N/A'
    };

    document.addEventListener('DOMContentLoaded', function () {
      initChatListInfiniteScroll();
      // Load top 50 conversations via AJAX on page load
      loadConversations(1, false);
    });

    function updateHeaderAndDetails(contact) {
      if (!contact) return;

      const activeName = document.getElementById('activeName');
      const activeCode = document.getElementById('activeCode');
      const activeAvatar = document.getElementById('activeAvatar');

      if (activeName) activeName.innerText = contact.name || contact.phone;
      if (activeCode) activeCode.innerText = contact.code || 'N/A';

      let initials = 'WA';
      if (contact.name && !contact.name.startsWith('+')) {
        const parts = contact.name.trim().split(' ');
        initials = (parts[0][0] + (parts[1] ? parts[1][0] : (parts[0][1] || ''))).toUpperCase();
      }
      if (activeAvatar) activeAvatar.innerText = initials;

      // Right Drawer Details
      const detailName = document.getElementById('detailName');
      const detailCode = document.getElementById('detailCode');
      const detailMobile = document.getElementById('detailMobile');
      const detailAvatar = document.getElementById('detailAvatar');
      const detailAum = document.getElementById('detailAum');
      const detailKyc = document.getElementById('detailKyc');
      const detailBadge = document.getElementById('detailBadge');

      if (detailName) detailName.innerText = contact.name || contact.phone;
      if (detailCode) detailCode.innerText = contact.code || 'N/A';
      if (detailMobile) {
        if (contact.name && (contact.name === contact.phone || contact.name.replace(/[^0-9]/g, '') === contact.phone.replace(/[^0-9]/g, ''))) {
          detailMobile.innerText = '';
          detailMobile.style.display = 'none';
        } else {
          detailMobile.innerText = contact.phone || '';
          detailMobile.style.display = 'block';
        }
      }
      if (detailAvatar) detailAvatar.innerText = initials;
      if (detailAum) detailAum.innerText = contact.aum || 'N/A';
      if (detailKyc) detailKyc.innerText = contact.kyc || 'Pending';
      if (detailBadge) {
        const rawType = (contact.type || 'WHATSAPP').toUpperCase();
        detailBadge.innerText = rawType;
        detailBadge.className = 'badge ' + (contact.badge_class || 'bg-label-success');
      }
    }

    function selectChat(code, name, demat, phone, type, kyc, aum) {
      activeContact = { code: demat, name, phone, type, kyc, aum };
      updateHeaderAndDetails(activeContact);

      // Instantly mark clicked chat item as ACTIVE and READ in sidebar UI
      const cleanPhone = (phone || '').replace(/[^0-9]/g, '');
      const last10 = cleanPhone.length >= 10 ? cleanPhone.slice(-10) : cleanPhone;
      let wasItemUnread = false;

      document.querySelectorAll('.wa-chat-item').forEach(item => {
        item.classList.remove('active');
        const searchVal = item.getAttribute('data-search') || '';
        if (cleanPhone && (searchVal.includes(cleanPhone) || (last10 && searchVal.includes(last10)))) {
          item.classList.add('active');
          if (item.getAttribute('data-unread') === '1') {
            wasItemUnread = true;
          }
          item.setAttribute('data-unread', '0');
          const badge = item.querySelector('.badge.bg-danger');
          if (badge) {
            badge.outerHTML = '<i class="icon-base ri ri-check-double-line text-primary icon-16px"></i>';
          }
        }
      });

      // Only decrement unread total if this chat was actually unread
      if (wasItemUnread) {
        updateUnreadFilterCount();
      }

      // Slide to chat screen on mobile screens
      const container = document.querySelector('.wa-container');
      const header = document.querySelector('.wa-app-header');
      if (container) {
        container.classList.add('show-mobile-chat');
        document.body.classList.add('has-active-mobile-chat');
      }
      if (header) {
        header.classList.add('wa-app-header-hide-mobile');
      }

      // Load chat timeline from crm_whatsapp_logs table!
      loadChatMessagesFromDb(phone);
    }

    function updateUnreadFilterCount(newTotal) {
      const filterBtn = document.querySelector('.btn-filter[data-filter="unread"]');
      if (!filterBtn) return;

      if (typeof newTotal === 'number') {
        filterBtn.innerText = `Unread (${newTotal})`;
        return;
      }

      const match = filterBtn.innerText.match(/\((\d+)\)/);
      if (match) {
        const currentCount = parseInt(match[1], 10);
        const newCount = Math.max(0, currentCount - 1);
        filterBtn.innerText = `Unread (${newCount})`;
      }
    }

    function showMobileSidebar() {
      const container = document.querySelector('.wa-container');
      const header = document.querySelector('.wa-app-header');
      if (container) {
        container.classList.remove('show-mobile-chat');
        document.body.classList.remove('has-active-mobile-chat');
      }
      if (header) {
        header.classList.remove('wa-app-header-hide-mobile');
      }
    }

    function renderMessageBubbleContent(msg) {
      const isSent = (msg.direction === 'sent');
      const checkIcon = isSent ? `<i class="ri-check-double-line text-primary ms-1" title="Status: ${msg.status || 'submitted'}"></i>` : '';
      const escapeHtml = (str) => String(str || '').replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/\n/g, '<br>');

      let text = (msg.text || '').trim();
      let mediaUrl = msg.media_url || null;
      let mediaType = msg.media_type || null;
      let filename = msg.filename || null;

      // Extract URL from text if media_url wasn't passed directly
      if (!mediaUrl && text) {
        const urlMatch = text.match(/(?:\[Media\/Document\]:|\[Image\]:|\[Document\]:)?\s*(https?:\/\/[^\s]+)/i);
        if (urlMatch) {
          mediaUrl = urlMatch[1];
        }
      }

      // Always strip out raw media URL tags & raw URLs from message text
      if (text) {
        text = text.replace(/\[Media\/Document\]:\s*https?:\/\/[^\s]+/gi, '')
          .replace(/\[(Image|Document|Video|Audio|File)\]:\s*https?:\/\/[^\s]+/gi, '')
          .trim();
        if (mediaUrl) {
          text = text.replace(mediaUrl, '').trim();
        }
      }

      // Determine media type if not set
      if (mediaUrl && !mediaType) {
        const cleanUrl = mediaUrl.split('?')[0].toLowerCase();
        if (/\.(jpg|jpeg|png|gif|webp|bmp|svg)$/i.test(cleanUrl) || mediaUrl.includes('filemanager.gupshup.io')) {
          mediaType = 'image';
        } else if (/\.(mp4|webm|mov)$/i.test(cleanUrl)) {
          mediaType = 'video';
        } else if (/\.(mp3|ogg|wav|m4a)$/i.test(cleanUrl)) {
          mediaType = 'audio';
        } else {
          mediaType = 'document';
        }
      }

      let mediaHtml = '';

      if (mediaUrl) {
        if (mediaType === 'image') {
          mediaHtml = `
                      <div class="wa-media-preview mb-2 text-center">
                        <a href="${mediaUrl}" target="_blank" rel="noopener noreferrer" class="d-inline-block position-relative">
                          <img src="${mediaUrl}" class="img-fluid rounded border shadow-sm" style="max-height: 260px; max-width: 100%; object-fit: cover; cursor: pointer;" alt="WhatsApp Image" onerror="this.onerror=null; this.parentNode.innerHTML='<div class=\\'p-2 bg-light border rounded d-flex align-items-center\\'><i class=\\'ri-image-line me-2 text-primary ri-xl\\'></i><span class=\\'text-primary fw-medium text-decoration-underline\\'>View Image Attachment</span></div>';">
                        </a>
                      </div>
                    `;
        } else if (mediaType === 'video') {
          mediaHtml = `
                      <div class="wa-media-preview mb-2">
                        <video controls class="rounded border w-100" style="max-height: 250px;">
                          <source src="${mediaUrl}">
                          Your browser does not support video. <a href="${mediaUrl}" target="_blank">Download Video</a>
                        </video>
                      </div>
                    `;
        } else if (mediaType === 'audio') {
          mediaHtml = `
                      <div class="wa-media-preview mb-2">
                        <audio controls style="max-width: 100%;">
                          <source src="${mediaUrl}">
                        </audio>
                      </div>
                    `;
        } else {
          const docName = filename || (mediaUrl.split('/').pop().split('?')[0] || 'WhatsApp Document');
          const isPdf = docName.toLowerCase().endsWith('.pdf');
          const docIcon = isPdf ? 'ri-file-pdf-line text-danger' : 'ri-file-text-line text-primary';
          const docTypeLabel = isPdf ? 'PDF Document' : 'Attachment File';
          mediaHtml = `
                      <div class="wa-doc-card d-flex align-items-center p-2 rounded bg-white bg-opacity-75 border shadow-sm mb-2" style="max-width: 320px;">
                        <div class="avatar avatar-md me-2 bg-label-secondary rounded d-flex align-items-center justify-content-center flex-shrink-0">
                          <i class="icon-base ri ${docIcon} icon-24px"></i>
                        </div>
                        <div class="flex-grow-1 text-truncate me-2" style="min-width: 0;">
                          <span class="fw-semibold text-dark d-block text-truncate" style="font-size: 0.85rem;" title="${escapeHtml(docName)}">${escapeHtml(docName)}</span>
                          <small class="text-muted" style="font-size: 0.75rem;">${docTypeLabel}</small>
                        </div>
                        <a href="${mediaUrl}" target="_blank" rel="noopener noreferrer" download class="btn btn-sm btn-icon btn-primary rounded-circle shadow-sm flex-shrink-0" title="View / Download Document">
                          <i class="icon-base ri ri-download-2-line icon-18px"></i>
                        </a>
                      </div>
                    `;
        }
      }

      const formattedText = text ? `<div class="wa-bubble-text mb-1">${escapeHtml(text)}</div>` : '';

      return `${mediaHtml}${formattedText} <span class="wa-bubble-time">${msg.time} ${checkIcon}</span>`;
    }

    function loadChatMessagesFromDb(phone) {
      const timeline = document.getElementById('waTimeline');
      timeline.innerHTML = `
                            <div class="text-center my-4 text-muted">
                              <div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>
                              Loading chat history ...
                            </div>
                          `;

      const cleanPhone = phone.replace(/[^0-9]/g, '');

      fetch("{{ url('dashboard/crm/whatsapp/messages') }}/" + cleanPhone)
        .then(res => res.json())
        .then(data => {
          timeline.innerHTML = '';

          if (data.sender_name && activeContact) {
            if (!activeContact.name || activeContact.name.startsWith('+') || activeContact.name === activeContact.phone) {
              activeContact.name = data.sender_name;
              updateHeaderAndDetails(activeContact);
            }
          }

          if (!data.messages || data.messages.length === 0) {
            timeline.innerHTML = `
                                  <div class="text-center my-4">
                                    <span class="badge bg-white text-secondary shadow-sm px-3 py-2 rounded-pill">
                                      No previous messages found in database for +${cleanPhone}. Send a message below to start logging.
                                    </span>
                                  </div>
                                `;
            return;
          }

          let currentDate = '';

          data.messages.forEach(msg => {
            if (msg.date !== currentDate) {
              currentDate = msg.date;
              const dateBadge = document.createElement('div');
              dateBadge.className = 'text-center my-2';
              dateBadge.innerHTML = `<span class="badge bg-white text-secondary shadow-sm px-3 py-1 rounded-pill">${currentDate}</span>`;
              timeline.appendChild(dateBadge);
            }

            const bubble = document.createElement('div');
            const isSent = (msg.direction === 'sent');
            bubble.className = `wa-bubble ${isSent ? 'sent' : 'received'}`;
            bubble.innerHTML = renderMessageBubbleContent(msg);
            timeline.appendChild(bubble);
          });

          timeline.scrollTop = timeline.scrollHeight;
        })
        .catch(err => {
          console.error('Error fetching logs for chat UI:', err);
          timeline.innerHTML = `
                                <div class="text-center my-4 text-danger">
                                  <i class="ri-error-warning-line me-1"></i> Failed to load message log .
                                </div>
                              `;
        });
    }

    function handleSendMsg() {
      const input = document.getElementById('waMsgInput');
      const msg = input.value.trim();
      if (!msg) return;

      handleSendMsgText(msg);
      input.value = '';
    }

    window.selectedTemplateAttachment = null;

    function setSelectedTemplate(id, name, text, mediaUrl, type) {
      window.selectedTemplateAttachment = {
        id: id,
        name: name,
        text: text,
        media_url: mediaUrl,
        type: type || 'TEXT'
      };

      insertTemplate(text);

      const badge = document.getElementById('activeTemplateMediaBadge');
      const nameEl = document.getElementById('activeTplMediaName');
      const linkEl = document.getElementById('activeTplMediaLink');

      if (badge) {
        if (mediaUrl) {
          nameEl.textContent = name || id;
          linkEl.href = mediaUrl;
          badge.style.removeProperty('display');
          badge.style.display = 'flex';
        } else {
          badge.style.display = 'none';
        }
      }
    }

    function clearSelectedTemplate() {
      window.selectedTemplateAttachment = null;
      const badge = document.getElementById('activeTemplateMediaBadge');
      if (badge) {
        badge.style.display = 'none';
      }
    }

    function handleSendMsgText(msgText) {
      const msgId = 'msg_' + Date.now();
      const attachedTpl = window.selectedTemplateAttachment;
      const mediaUrl = attachedTpl ? attachedTpl.media_url : null;
      const templateId = attachedTpl ? (attachedTpl.id || attachedTpl.name) : null;

      appendSentMessage(msgText, msgId, mediaUrl);

      const payload = {
        phone: activeContact.phone,
        message: msgText
      };
      if (templateId) {
        payload.template_id = templateId;
      }
      if (mediaUrl) {
        payload.media_url = mediaUrl;
      }

      // Reset active template indicator
      clearSelectedTemplate();

      // Send payload via AJAX to backend Gupshup controller
      fetch("{{ route('crm.whatsapp.send') }}", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": "{{ csrf_token() }}"
        },
        body: JSON.stringify(payload)
      })
        .then(res => res.json())
        .then(data => {
          console.log('Gupshup API Response & DB Log Saved:', data);
          const icon = document.getElementById('icon_' + msgId);
          if (icon) {
            icon.className = 'ri-check-double-line text-primary';
            icon.title = 'Saved to DB (ID: #' + (data.log_id || 'OK') + ')';
          }
          // Re-query database table to sync exact timeline state
          setTimeout(() => {
            loadChatMessagesFromDb(activeContact.phone);
          }, 400);
        })
        .catch(err => {
          console.error('Gupshup API Error:', err);
        });
    }

    function appendSentMessage(msg, msgId = null, mediaUrl = null) {
      const timeline = document.getElementById('waTimeline');
      const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
      const idAttr = msgId ? `id="icon_${msgId}"` : '';
      const div = document.createElement('div');
      div.className = 'wa-bubble sent';

      let mediaHtml = '';
      if (mediaUrl) {
        mediaHtml = `
          <div class="wa-media-preview mb-2 text-center">
            <img src="${mediaUrl}" class="img-fluid rounded border shadow-sm" style="max-height: 220px; max-width: 100%; object-fit: cover;" alt="WhatsApp Media">
          </div>
        `;
      }

      div.innerHTML = `${mediaHtml}${msg.replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/\n/g, '<br>')} <span class="wa-bubble-time">${time} <i ${idAttr} class="ri-check-line text-muted"></i></span>`;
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
      alert('WhatsApp API Gateway configuration saved successfully!');
      const modal = bootstrap.Modal.getInstance(document.getElementById('modalApiConfig'));
      if (modal) modal.hide();
    }

    // ==========================================
    // BULK WHATSAPP BROADCAST LOGIC (TEMPLATE-BASED)
    // ==========================================

    function loadAudienceRecipients(audience) {
      const container = document.getElementById('recipientsListContainer');
      const countBadge = document.getElementById('broadcastRecipientsBadge');
      const countShort = document.getElementById('recipientCountShort');
      const selectedCountText = document.getElementById('selectedCountText');

      if (!container) return;

      const filterInput = document.getElementById('filterRecipientsInput');
      if (filterInput) filterInput.value = '';

      if (audience === 'custom_only') {
        container.innerHTML = '<div class="text-center py-3 text-muted fs-tiny"><i class="ri-phone-line me-1 text-primary"></i> Target audience is set to <strong>Custom Numbers</strong>. Enter numbers in the box below and click <strong>Add Number(s)</strong>.</div>';
        updateRecipientCount();
        return;
      }

      container.innerHTML = '<div class="text-center py-3 text-muted fs-tiny"><span class="spinner-border spinner-border-sm me-1" role="status"></span> Loading recipient numbers...</div>';

      fetch(`{{ route('crm.whatsapp.broadcast.recipients') }}?audience=${audience}`, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success' && Array.isArray(data.recipients)) {
          renderRecipientsList(data.recipients);
        } else {
          container.innerHTML = '<div class="text-center py-3 text-danger fs-tiny">Unable to load recipients list.</div>';
          updateRecipientCount();
        }
      })
      .catch(err => {
        console.error('Recipients load error:', err);
        container.innerHTML = '<div class="text-center py-3 text-danger fs-tiny">Error fetching recipient numbers from server.</div>';
        updateRecipientCount();
      });
    }

    function renderRecipientsList(recipients) {
      const container = document.getElementById('recipientsListContainer');
      if (!container) return;

      if (!recipients || recipients.length === 0) {
        container.innerHTML = '<div class="text-center py-3 text-muted fs-tiny"><i class="ri-information-line me-1"></i>No contact numbers found for this audience.</div>';
        updateRecipientCount();
        return;
      }

      const rowsHtml = recipients.map(r => {
        const safeName = (r.name || 'Unnamed').replace(/"/g, '&quot;');
        const safePhone = r.phone || '';
        const raw10Digits = safePhone.replace(/^91/, '');
        const safeType = r.type || 'Client';
        const safeCode = r.code ? `Code: ${r.code}` : '';
        const rawCode = r.code || '';
        const safeStatus = r.status ? `&bull; ${r.status}` : '';
        const isClient = safeType.includes('Client') || safeType.includes('Angel');
        const searchIndex = `${safeName} +${safePhone} ${safePhone} ${raw10Digits} ${rawCode}`.toLowerCase().replace(/"/g, '&quot;');

        return `
          <label class="list-group-item list-group-item-action d-flex align-items-center py-2 px-3 recipient-row cursor-pointer" data-search="${searchIndex}">
            <input class="form-check-input me-3 recipient-checkbox" type="checkbox" checked value="${safePhone}" data-name="${safeName}" data-type="${safeType}" onchange="updateRecipientCount()">
            <div class="flex-grow-1">
              <div class="d-flex align-items-center justify-content-between">
                <span class="fw-semibold text-dark">${safeName}</span>
                <span class="badge ${isClient ? 'bg-label-primary' : 'bg-label-info'} fs-tiny">${safeType}</span>
              </div>
              <div class="d-flex align-items-center justify-content-between mt-1">
                <code class="text-primary fw-bold">+${safePhone}</code>
                <small class="text-muted fs-tiny">${safeCode} ${safeStatus}</small>
              </div>
            </div>
          </label>
        `;
      }).join('');

      container.innerHTML = rowsHtml;
      updateRecipientCount();
    }

    function filterRecipientsList(query) {
      const q = (query || '').toLowerCase().trim();
      const qClean = q.replace(/[^a-z0-9]/g, '');
      const container = document.getElementById('recipientsListContainer');
      if (!container) return;

      const rows = container.querySelectorAll('.recipient-row');
      let visibleCount = 0;

      rows.forEach(row => {
        const searchTarget = (row.getAttribute('data-search') || row.textContent).toLowerCase();
        const searchClean = searchTarget.replace(/[^a-z0-9]/g, '');
        const matches = !q 
          || searchTarget.includes(q) 
          || (qClean.length > 0 && searchClean.includes(qClean));

        if (matches) {
          row.classList.remove('d-none');
          row.classList.add('d-flex');
          row.style.removeProperty('display');
          visibleCount++;
        } else {
          row.classList.remove('d-flex');
          row.classList.add('d-none');
          row.style.setProperty('display', 'none', 'important');
        }
      });

      // Show/update empty search notice if 0 matches
      let emptyNotice = document.getElementById('recipientsFilterEmptyNotice');
      if (visibleCount === 0 && q) {
        if (!emptyNotice) {
          emptyNotice = document.createElement('div');
          emptyNotice.id = 'recipientsFilterEmptyNotice';
          emptyNotice.className = 'text-center py-4 text-muted fs-tiny';
          emptyNotice.innerHTML = `<i class="ri-search-line me-1 text-primary"></i> No contacts found matching "<strong>${q}</strong>"`;
          container.appendChild(emptyNotice);
        } else {
          emptyNotice.style.display = 'block';
          emptyNotice.innerHTML = `<i class="ri-search-line me-1 text-primary"></i> No contacts found matching "<strong>${q}</strong>"`;
        }
      } else if (emptyNotice) {
        emptyNotice.style.display = 'none';
      }

      // Update count text when searching
      const selectedCountText = document.getElementById('selectedCountText');
      if (selectedCountText) {
        const total = rows.length;
        const checked = container.querySelectorAll('.recipient-checkbox:checked').length;
        if (q) {
          selectedCountText.textContent = `${checked} selected (${visibleCount} matching)`;
        } else {
          selectedCountText.textContent = `${checked} of ${total} selected`;
        }
      }
    }

    function toggleSelectAllRecipients(checked) {
      const filterInput = document.getElementById('filterRecipientsInput');
      const isFiltered = filterInput && filterInput.value.trim().length > 0;

      const targetBoxes = isFiltered
        ? document.querySelectorAll('#recipientsListContainer .recipient-row:not(.d-none) .recipient-checkbox')
        : document.querySelectorAll('#recipientsListContainer .recipient-checkbox');

      targetBoxes.forEach(cb => {
        cb.checked = checked;
      });
      updateRecipientCount();
    }

    function updateRecipientCount() {
      const all = document.querySelectorAll('#recipientsListContainer .recipient-checkbox');
      const checked = document.querySelectorAll('#recipientsListContainer .recipient-checkbox:checked');
      const total = all.length;
      const selected = checked.length;

      const countBadge = document.getElementById('broadcastRecipientsBadge');
      const countShort = document.getElementById('recipientCountShort');
      const selectedCountText = document.getElementById('selectedCountText');
      const btnDispatchCount = document.getElementById('btnDispatchCount');

      if (countBadge) countBadge.textContent = `${selected} of ${total} Numbers`;
      if (countShort) countShort.textContent = `${selected}/${total}`;
      if (selectedCountText) selectedCountText.textContent = `${selected} of ${total} selected`;
      if (btnDispatchCount) btnDispatchCount.textContent = `${selected}`;

      const selectAll = document.getElementById('checkSelectAllRecipients');
      if (selectAll) {
        selectAll.checked = total > 0 && selected === total;
        selectAll.indeterminate = selected > 0 && selected < total;
      }
    }

    let isDeletingCustomMobile = false;

    // Formats custom recipient input preserving client codes and auto-separating mobile numbers
    function formatCustomMobileDigits(rawVal) {
      if (!rawVal) return '';

      // Split existing string by commas, newlines, or semicolons
      const rawParts = rawVal.split(/[,;\n\r]+/);
      const formattedParts = [];

      for (let i = 0; i < rawParts.length; i++) {
        let part = rawParts[i].trim();
        if (!part) continue;

        // If part contains letters, it's a Client Code (e.g. A530505, JOJMA1298) -> preserve code in uppercase
        if (/[a-zA-Z]/.test(part)) {
          formattedParts.push(part.toUpperCase());
          continue;
        }

        // Otherwise numeric (Mobile Number)
        let digits = part.replace(/[^0-9]/g, '');
        if (!digits) continue;

        // If part starts with 91 and has 12 digits, strip 91
        if (digits.length === 12 && digits.startsWith('91')) {
          digits = digits.substring(2);
        }

        // Break any segment longer than 10 digits into 10-digit chunks
        while (digits.length > 10) {
          formattedParts.push(digits.substring(0, 10));
          digits = digits.substring(10);
        }

        if (digits.length > 0) {
          formattedParts.push(digits);
        }
      }

      let result = formattedParts.join(', ');

      // If user explicitly typed a comma at the end, preserve it so they can type the next item smoothly
      if (rawVal.trim().endsWith(',') && formattedParts.length > 0 && !result.endsWith(', ')) {
        result += ', ';
      }

      return result;
    }

    function onCustomMobileInputEvent(input, isPaste = false) {
      if (!input) return;
      const rawVal = input.value;

      if (!rawVal) {
        updateCustomMobileBadge('');
        return;
      }

      // If user is actively pressing backspace/delete, skip auto-reformatting to allow normal character deletion
      if (isDeletingCustomMobile && !isPaste) {
        updateCustomMobileBadge(rawVal);
        return;
      }

      const formatted = formatCustomMobileDigits(rawVal);
      if (formatted !== rawVal) {
        const prevPos = input.selectionEnd;
        input.value = formatted;
        if (prevPos >= rawVal.length - 1) {
          input.setSelectionRange(formatted.length, formatted.length);
        }
      }

      updateCustomMobileBadge(input.value);
    }

    function updateCustomMobileBadge(val) {
      const badge = document.getElementById('customMobileCountBadge');
      if (!badge) return;

      if (!val || !val.trim()) {
        badge.style.display = 'none';
        return;
      }

      const parts = val.split(',').map(s => s.trim()).filter(Boolean);
      const total = parts.length;

      if (total === 0) {
        badge.style.display = 'none';
        return;
      }

      badge.style.display = 'inline-block';
      let codesCount = 0;
      let phonesCount = 0;

      parts.forEach(p => {
        if (/[a-zA-Z]/.test(p)) {
          codesCount++;
        } else if (p.replace(/[^0-9]/g, '').length === 10) {
          phonesCount++;
        }
      });

      if (total === 1) {
        if (codesCount === 1) {
          badge.className = 'badge bg-label-info fs-tiny';
          badge.innerHTML = '<i class="ri-user-line me-1"></i>Client Code: ' + escapeHtml(parts[0].toUpperCase());
        } else if (phonesCount === 1) {
          badge.className = 'badge bg-label-success fs-tiny';
          badge.innerHTML = '<i class="ri-check-line me-1"></i>1 Complete Number (10 Digits)';
        } else {
          badge.className = 'badge bg-label-secondary fs-tiny';
          badge.textContent = parts[0].length + ' chars entered';
        }
      } else {
        const readyCount = codesCount + phonesCount;
        if (readyCount === total) {
          badge.className = 'badge bg-label-success fs-tiny';
          badge.innerHTML = '<i class="ri-check-line me-1"></i>' + total + ' items ready to add';
        } else {
          badge.className = 'badge bg-label-primary fs-tiny';
          badge.textContent = readyCount + ' of ' + total + ' valid (' + total + ' entered)';
        }
      }
    }

    function initCustomMobileInput() {
      const input = document.getElementById('addCustomRecipientInput');
      if (!input || input.dataset.initialized === 'true') return;
      input.dataset.initialized = 'true';

      input.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace' || e.key === 'Delete') {
          isDeletingCustomMobile = true;
        } else {
          isDeletingCustomMobile = false;
        }
        if (e.key === 'Enter') {
          e.preventDefault();
          addCustomRecipientNumber();
        }
      });

      input.addEventListener('input', function() {
        onCustomMobileInputEvent(input, false);
      });

      input.addEventListener('paste', function() {
        isDeletingCustomMobile = false;
        setTimeout(() => {
          onCustomMobileInputEvent(input, true);
        }, 10);
      });
    }

    // Look up and add recipients by mobile number or client code via AJAX
    function addCustomRecipientNumber() {
      const input = document.getElementById('addCustomRecipientInput');
      const feedback = document.getElementById('customRecipientFeedback');
      const addBtn = document.getElementById('btnAddCustomRecipients');
      if (!input) return Promise.resolve(null);

      const rawVal = input.value.trim();
      if (!rawVal) {
        if (feedback) {
          feedback.className = 'alert alert-warning py-1 px-2 fs-tiny mt-1 mb-0';
          feedback.innerHTML = '<i class="ri-alert-line me-1"></i> Please enter at least one mobile number or client code.';
          feedback.style.display = 'block';
        }
        return Promise.resolve(null);
      }

      if (addBtn) {
        addBtn.disabled = true;
        addBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Searching...';
      }

      return fetch("{{ route('crm.whatsapp.broadcast.lookup') }}", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json",
          "X-CSRF-TOKEN": "{{ csrf_token() }}",
          "X-Requested-With": "XMLHttpRequest"
        },
        body: JSON.stringify({ query: rawVal })
      })
      .then(res => res.json())
      .then(data => {
        if (addBtn) {
          addBtn.disabled = false;
          addBtn.innerHTML = '<i class="ri-add-line me-1"></i> Add Number / Code';
        }

        if (data.status !== 'success') {
          if (feedback) {
            feedback.className = 'alert alert-danger py-1 px-2 fs-tiny mt-1 mb-0';
            feedback.innerHTML = '<i class="ri-error-warning-fill me-1"></i> ' + (data.message || 'Lookup failed.');
            feedback.style.display = 'block';
          }
          return;
        }

        const container = document.getElementById('recipientsListContainer');
        const emptyState = container.querySelector('.text-muted, .text-center');
        if (emptyState && container.querySelectorAll('.recipient-row').length === 0) {
          container.innerHTML = '';
        }

        const foundList = data.found || [];
        const notFoundList = data.not_found || [];

        let addedCount = 0;
        let alreadySelected = [];
        let addedNames = [];

        foundList.forEach(item => {
          const phoneWith91 = item.phone;
          const raw10 = phoneWith91.replace(/^91/, '');
          const existing = container.querySelector(`input[value="${phoneWith91}"]`);

          if (existing) {
            existing.checked = true;
            alreadySelected.push(item.name || raw10);
            return;
          }

          const label = document.createElement('label');
          label.className = 'list-group-item list-group-item-action d-flex align-items-center justify-content-between py-2 px-3 recipient-row bg-label-primary cursor-pointer border-primary-subtle';
          const searchMeta = `${item.name} +${phoneWith91} ${phoneWith91} ${raw10} ${item.code || ''}`.toLowerCase();
          label.setAttribute('data-search', searchMeta);

          const isClientMatch = item.source === 'client_code_match' || (item.code && item.code.length > 0);

          label.innerHTML = `
            <div class="d-flex align-items-center flex-grow-1">
              <input class="form-check-input me-3 recipient-checkbox" type="checkbox" checked value="${phoneWith91}" data-name="${escapeHtml(item.name)}" data-type="${escapeHtml(item.type)}" onchange="updateRecipientCount()">
              <div>
                <div class="d-flex align-items-center gap-2">
                  <span class="fw-bold text-dark">${escapeHtml(item.name)}</span>
                  ${item.code ? `<span class="badge bg-primary fs-tiny font-monospace">Code: ${escapeHtml(item.code)}</span>` : ''}
                  <span class="badge bg-label-info fs-tiny">${escapeHtml(item.type)}</span>
                </div>
                <div class="mt-1 d-flex align-items-center gap-2">
                  <code class="text-primary fw-bold">+91 ${raw10}</code>
                  <span class="badge bg-success-subtle text-success fs-tiny">&bull; ${escapeHtml(item.status || 'Active')}</span>
                </div>
              </div>
            </div>
            <button type="button" class="btn btn-sm btn-icon btn-text-danger p-0 ms-2" onclick="event.preventDefault(); event.stopPropagation(); this.closest('label').remove(); updateRecipientCount();" title="Remove this recipient">
              <i class="icon-base ri ri-delete-bin-line fs-small"></i>
            </button>
          `;

          container.prepend(label);
          addedCount++;
          addedNames.push(item.name + (item.code ? ` (${item.code})` : ''));
        });

        // Clear input box and update counts
        input.value = '';
        updateCustomMobileBadge('');
        updateRecipientCount();

        // Feedback message
        if (feedback) {
          let fbHtml = '';
          if (addedCount > 0) {
            fbHtml += `<div class="text-success fw-semibold"><i class="ri-checkbox-circle-fill me-1"></i> Successfully added <strong>${addedCount}</strong> recipient(s): ${escapeHtml(addedNames.join(', '))}</div>`;
          }
          if (alreadySelected.length > 0) {
            fbHtml += `<div class="text-info fs-tiny mt-1"><i class="ri-information-line me-1"></i> ${alreadySelected.length} already in list & selected: ${escapeHtml(alreadySelected.join(', '))}</div>`;
          }
          if (notFoundList.length > 0) {
            const notFoundTokens = notFoundList.map(nf => nf.token || nf).join(', ');
            fbHtml += `<div class="text-danger fs-tiny mt-1"><i class="ri-error-warning-line me-1"></i> Not found: <code>${escapeHtml(notFoundTokens)}</code>. Verify client code or 10-digit mobile number.</div>`;
          }

          feedback.className = 'alert ' + (addedCount > 0 ? 'alert-success' : 'alert-danger') + ' py-1 px-2 fs-tiny mt-1 mb-0';
          feedback.innerHTML = fbHtml;
          feedback.style.display = 'block';

          setTimeout(() => {
            feedback.style.display = 'none';
          }, 7000);
        }
        return data;
      })
      .catch(err => {
        if (addBtn) {
          addBtn.disabled = false;
          addBtn.innerHTML = '<i class="ri-add-line me-1"></i> Add Number / Code';
        }
        console.error('Lookup recipients error:', err);
        if (feedback) {
          feedback.className = 'alert alert-danger py-1 px-2 fs-tiny mt-1 mb-0';
          feedback.innerHTML = '<i class="ri-error-warning-fill me-1"></i> Network error while looking up recipient. Please try again.';
          feedback.style.display = 'block';
        }
        return null;
      });
    }

    function onBroadcastTemplateChange(templateId) {
      const previewCard = document.getElementById('broadcastPreviewCard');
      const varsWrapper = document.getElementById('broadcastVarsWrapper');
      const varsFields = document.getElementById('broadcastVarsFields');
      const previewBody = document.getElementById('broadcastPreviewBody');
      const previewMedia = document.getElementById('broadcastPreviewMedia');
      const previewImg = document.getElementById('broadcastPreviewImg');
      const previewGupshupId = document.getElementById('broadcastPreviewGupshupId');
      const previewBadge = document.getElementById('broadcastPreviewBadge');
      const hiddenGupshupId = document.getElementById('broadcastGupshupTemplateId');

      if (!templateId) {
        if (previewCard) previewCard.style.display = 'none';
        if (varsWrapper) varsWrapper.style.display = 'none';
        if (hiddenGupshupId) hiddenGupshupId.value = '';
        return;
      }

      const templates = @json($templates);
      const found = templates.find(t => t.id === templateId || t.gupshup_id === templateId || String(t.db_id) === String(templateId));

      if (!found) {
        if (previewCard) previewCard.style.display = 'none';
        if (varsWrapper) varsWrapper.style.display = 'none';
        return;
      }

      const gupshupId = found.gupshup_id || found.id;
      if (hiddenGupshupId) hiddenGupshupId.value = gupshupId;

      if (previewCard) previewCard.style.display = 'block';
      if (previewGupshupId) previewGupshupId.textContent = gupshupId;

      // Status badge
      const status = (found.status || 'APPROVED').toUpperCase();
      if (previewBadge) {
        previewBadge.textContent = status;
        previewBadge.className = `badge ${status === 'APPROVED' ? 'bg-success' : 'bg-warning text-dark'}`;
      }

      // Media preview
      const mediaUrl = found.media_url;
      const tplType = (found.type || 'TEXT').toUpperCase();
      if (previewMedia && previewImg) {
        if (mediaUrl && ['IMAGE', 'VIDEO', 'DOCUMENT'].includes(tplType)) {
          previewMedia.style.display = 'block';
          if (tplType === 'IMAGE') {
            previewImg.src = mediaUrl;
            previewImg.style.display = 'block';
          } else {
            previewImg.style.display = 'none';
          }
        } else {
          previewMedia.style.display = 'none';
        }
      }

      // Body text
      const bodyStr = found.text || found.body || '';
      if (previewBody) previewBody.textContent = bodyStr;

      // Variables detection & inputs rendering
      let varsList = [];
      if (Array.isArray(found.variables) && found.variables.length > 0) {
        varsList = found.variables;
      } else if (bodyStr) {
        const matches = bodyStr.match(/\{\{(\d+)\}\}/g);
        if (matches) {
          varsList = [...new Set(matches.map(m => m.replace(/[\{\}]/g, '').trim()))];
        }
      }

      if (varsFields) {
        varsFields.innerHTML = '';
        if (varsList.length > 0) {
          if (varsWrapper) varsWrapper.style.display = 'block';
          varsList.forEach(v => {
            const col = document.createElement('div');
            col.className = 'col-md-6';
            col.innerHTML = `
              <div class="input-group input-group-sm">
                <span class="input-group-text bg-white fw-bold text-primary">\{\{${v}\}\}</span>
                <input type="text" class="form-control broadcast-var-input" data-var="${v}" placeholder="Value for variable \{\{${v}\}\}" value="{name}">
              </div>
              <small class="text-muted fs-tiny ms-1">Use <code>{name}</code> to insert recipient's name</small>
            `;
            varsFields.appendChild(col);
          });
        } else {
          if (varsWrapper) varsWrapper.style.display = 'block';
          varsFields.innerHTML = '<div class="col-12 text-muted fs-tiny fst-italic"><i class="ri-check-line text-success me-1"></i>No variable placeholders required for this template.</div>';
        }
      }
    }

    async function sendBroadcast() {
      // Auto-add any numbers or client codes typed in custom input box before validating and sending
      const customMobileIn = document.getElementById('addCustomRecipientInput');
      if (customMobileIn && customMobileIn.value.trim().length >= 2) {
        await addCustomRecipientNumber();
      }

      const gupshupTemplateId = document.getElementById('broadcastGupshupTemplateId').value.trim();
      const alertBox = document.getElementById('broadcastAlertBox');
      const btnSubmit = document.getElementById('btnDispatchBroadcast');

      if (!gupshupTemplateId) {
        alertBox.className = 'alert alert-warning py-2 px-3 fs-tiny mb-3';
        alertBox.innerHTML = '<i class="ri-alert-line me-1"></i> Please select a valid pre-approved WhatsApp template before dispatching.';
        alertBox.style.display = 'block';
        return;
      }

      // Gather checked recipient numbers
      const checkedBoxes = document.querySelectorAll('#recipientsListContainer .recipient-checkbox:checked');
      if (checkedBoxes.length === 0) {
        alertBox.className = 'alert alert-warning py-2 px-3 fs-tiny mb-3';
        alertBox.innerHTML = '<i class="ri-alert-line me-1"></i> Please select at least one recipient number from the target audience list.';
        alertBox.style.display = 'block';
        return;
      }

      const recipients = [];
      checkedBoxes.forEach(cb => {
        recipients.push({
          phone: cb.value,
          name: cb.getAttribute('data-name') || ''
        });
      });

      // Gather variable parameters
      const varInputs = document.querySelectorAll('.broadcast-var-input');
      const params = {};
      varInputs.forEach(input => {
        const vKey = input.getAttribute('data-var');
        params[vKey] = input.value.trim();
      });

      btnSubmit.disabled = true;
      const originalBtnHtml = btnSubmit.innerHTML;
      btnSubmit.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status"></span> Dispatching to ${recipients.length} recipients...`;
      alertBox.style.display = 'none';

      fetch("{{ route('crm.whatsapp.broadcast') }}", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json",
          "X-CSRF-TOKEN": "{{ csrf_token() }}",
          "X-Requested-With": "XMLHttpRequest"
        },
        body: JSON.stringify({
          template_id: gupshupTemplateId,
          recipients: recipients,
          params: params,
          audience: document.getElementById('broadcastAudienceSelect').value
        })
      })
      .then(res => res.json())
      .then(data => {
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = originalBtnHtml;

        if (data.status === 'success') {
          alertBox.className = 'alert alert-success py-2 px-3 fs-tiny mb-3';
          alertBox.innerHTML = `<strong><i class="ri-checkbox-circle-fill me-1"></i> Broadcast Sent!</strong> ${data.detail || 'Messages submitted successfully via Gupshup Template API!'}`;
          alertBox.style.display = 'block';
          setTimeout(() => {
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalBroadcast'));
            if (modal) modal.hide();
            alertBox.style.display = 'none';
            if (activeContact && activeContact.phone) {
              loadChatMessagesFromDb(activeContact.phone);
            }
          }, 3000);
        } else {
          alertBox.className = 'alert alert-danger py-2 px-3 fs-tiny mb-3';
          alertBox.innerHTML = `<strong><i class="ri-error-warning-fill me-1"></i> Gateway Notice:</strong> ${data.detail || data.message || 'Dispatch failed.'}`;
          alertBox.style.display = 'block';
        }
      })
      .catch(err => {
        console.error('Broadcast error:', err);
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = originalBtnHtml;
        alertBox.className = 'alert alert-danger py-2 px-3 fs-tiny mb-3';
        alertBox.innerHTML = '<strong><i class="ri-wifi-off-line me-1"></i> Network Error:</strong> Could not reach broadcast dispatch endpoint.';
        alertBox.style.display = 'block';
      });
    }

    // Modal show event to initialize audience recipients and custom mobile inputs
    const modalBroadcastEl = document.getElementById('modalBroadcast');
    if (modalBroadcastEl) {
      modalBroadcastEl.addEventListener('show.bs.modal', function() {
        initCustomMobileInput();
        const customIn = document.getElementById('addCustomRecipientInput');
        if (customIn) customIn.value = '';
        const fb = document.getElementById('customRecipientFeedback');
        if (fb) fb.style.display = 'none';
        const bg = document.getElementById('customMobileCountBadge');
        if (bg) bg.style.display = 'none';

        const audSelect = document.getElementById('broadcastAudienceSelect');
        if (audSelect) {
          loadAudienceRecipients(audSelect.value);
        }
      });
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
      const initials = name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();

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

    // ========================================================
    // AJAX WhatsApp Chat List: Top 50, Infinite Scroll & Search
    // ========================================================
    let chatPage = 1;
    let isLoadingChats = false;
    let hasMoreChats = true;
    let activeTabFilter = 'all';
    let currentSearchQuery = '';
    let searchDebounceTimer = null;

    function initChatListInfiniteScroll() {
      const chatList = document.getElementById('waChatList');
      if (!chatList) return;

      chatList.addEventListener('scroll', function () {
        // When user scrolls near bottom (approaching 50th item)
        if (this.scrollTop + this.clientHeight >= this.scrollHeight - 120) {
          if (!isLoadingChats && hasMoreChats) {
            loadConversations(chatPage + 1, true);
          }
        }
      });
    }

    function setConversationFilter(filter, el) {
      activeTabFilter = filter || 'all';
      document.querySelectorAll('.btn-filter').forEach(b => {
        b.classList.remove('active');
      });
      if (el) {
        el.classList.add('active');
      } else {
        const target = document.querySelector(`.btn-filter[data-filter="${activeTabFilter}"]`);
        if (target) target.classList.add('active');
      }
      chatPage = 1;
      hasMoreChats = true;
      loadConversations(1, false);
    }

    document.querySelectorAll('.btn-filter').forEach(btn => {
      btn.addEventListener('click', function () {
        setConversationFilter(this.getAttribute('data-filter'), this);
      });
    });

    document.getElementById('waSearchInput').addEventListener('input', function () {
      const query = this.value.trim();
      currentSearchQuery = query;
      clearTimeout(searchDebounceTimer);
      searchDebounceTimer = setTimeout(() => {
        chatPage = 1;
        hasMoreChats = true;
        loadConversations(1, false);
      }, 350);
    });

    function loadConversations(page = 1, isAppend = false) {
      if (isLoadingChats) return;
      isLoadingChats = true;

      const chatList = document.getElementById('waChatList');
      if (!chatList) {
        isLoadingChats = false;
        return;
      }

      const scrollLoader = document.getElementById('waChatScrollLoader');

      if (isAppend) {
        if (scrollLoader) scrollLoader.style.display = 'block';
      } else {
        chatPage = 1;
        chatList.innerHTML = `
          <div id="waChatListLoader" class="text-center py-5 text-muted">
            <div class="spinner-border spinner-border-sm text-primary mb-2" role="status" style="width: 1.5rem; height: 1.5rem;"></div>
            <div class="small fw-semibold">Loading conversations...</div>
          </div>
          <div id="waChatScrollLoader" class="text-center py-3 text-muted w-100" style="display: none;">
            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
            <small class="fw-semibold">Loading next 50 conversations...</small>
          </div>
        `;
      }

      const params = new URLSearchParams({
        page: page,
        limit: 50,
        filter: activeTabFilter,
        q: currentSearchQuery
      });

      fetch("{{ route('crm.whatsapp.conversations') }}?" + params.toString())
        .then(res => res.json())
        .then(data => {
          isLoadingChats = false;
          const currentScrollLoader = document.getElementById('waChatScrollLoader');
          if (currentScrollLoader) currentScrollLoader.style.display = 'none';

          if (data.status !== 'success') {
            if (!isAppend) {
              chatList.innerHTML = `
                <div class="text-center p-4 text-danger">
                  <i class="ri-error-warning-line icon-32px d-block mb-2"></i>
                  <p class="mb-1 fw-semibold">Failed to load conversations</p>
                  <small class="text-muted">Please refresh the page or try again.</small>
                </div>
              `;
            }
            return;
          }

          chatPage = data.page;
          hasMoreChats = Boolean(data.has_more);

          // Update unread count in Tab button
          const unreadBtn = document.querySelector('.btn-filter[data-filter="unread"]');
          if (unreadBtn) {
            unreadBtn.innerText = `Unread (${data.unread_total || 0})`;
          }

          const convs = data.conversations || [];

          if (!isAppend) {
            const initialLoader = document.getElementById('waChatListLoader');
            if (initialLoader) initialLoader.remove();

            if (convs.length === 0) {
              let emptyMsg = 'No message logs in database';
              let emptySub = 'Send a direct message to create an entry.';
              let emptyIcon = 'ri-chat-delete-line';

              if (currentSearchQuery) {
                emptyMsg = `No results found for "${escapeHtml(currentSearchQuery)}"`;
                emptySub = 'Try searching by a different name, phone number or client code.';
                emptyIcon = 'ri-user-search-line';
              } else if (activeTabFilter === 'unread') {
                emptyMsg = 'No Unread Conversations';
                emptySub = 'All received WhatsApp messages have been read.';
                emptyIcon = 'ri-mail-check-line';
              } else if (activeTabFilter === 'client') {
                emptyMsg = 'No Client Conversations';
                emptySub = 'No WhatsApp chats matched registered clients.';
                emptyIcon = 'ri-user-shared-line';
              } else if (activeTabFilter === 'lead') {
                emptyMsg = 'No Lead Conversations';
                emptySub = 'No WhatsApp chats matched leads or enquiries.';
                emptyIcon = 'ri-user-follow-line';
              }

              chatList.innerHTML = `
                <div class="text-center p-4 text-muted">
                  <i class="${emptyIcon} icon-32px text-secondary d-block mb-2"></i>
                  <p class="mb-1 fw-semibold text-dark">${emptyMsg}</p>
                  <small class="d-block mb-3 text-muted">${emptySub}</small>
                  ${!currentSearchQuery && activeTabFilter === 'all' ? `
                    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalDirectMsg">
                      <i class="ri-send-plane-fill me-1"></i> Send First WhatsApp Message
                    </button>
                  ` : ''}
                </div>
              `;
              return;
            }
          }

          // Active clean phone for highlighting
          const activeCleanPhone = (activeContact && activeContact.phone) ? activeContact.phone.replace(/[^0-9]/g, '') : '';
          const activeLast10 = activeCleanPhone.length >= 10 ? activeCleanPhone.slice(-10) : activeCleanPhone;

          const fragment = document.createDocumentFragment();

          convs.forEach((conv, index) => {
            const convCleanPhone = (conv.mobile || conv.raw_mobile || '').replace(/[^0-9]/g, '');
            const isSelected = activeCleanPhone
              ? (convCleanPhone.includes(activeCleanPhone) || (activeLast10 && convCleanPhone.includes(activeLast10)))
              : (!isAppend && index === 0);

            const item = createConversationElement(conv, isSelected);
            fragment.appendChild(item);
          });

          const currentLoader = document.getElementById('waChatScrollLoader');
          if (currentLoader) {
            chatList.insertBefore(fragment, currentLoader);
          } else {
            chatList.appendChild(fragment);
          }

          // If first load and no contact selected yet, auto-select first conversation
          if (!isAppend && (!activeContact || !activeContact.phone) && convs.length > 0) {
            const first = convs[0];
            selectChat(first.code, first.name, first.code, first.mobile, first.type_filter || (first.type || 'contact').toLowerCase(), first.kyc, first.aum);
          }
        })
        .catch(err => {
          isLoadingChats = false;
          console.error('Error loading conversations:', err);
          const currentScrollLoader = document.getElementById('waChatScrollLoader');
          if (currentScrollLoader) currentScrollLoader.style.display = 'none';
        });
    }

    function createConversationElement(conv, isSelected) {
      const item = document.createElement('div');
      const rawMobile = conv.raw_mobile || (conv.mobile || '').replace(/[^0-9]/g, '');
      const cleanPhone = (conv.mobile || '').replace(/[^0-9]/g, '');
      const last10 = cleanPhone.length >= 10 ? cleanPhone.slice(-10) : cleanPhone;

      item.className = `wa-chat-item ${isSelected ? 'active' : ''} d-flex align-items-center justify-content-between`;
      item.setAttribute('data-type', conv.type_filter || 'lead');
      item.setAttribute('data-unread', conv.is_unread ? '1' : '0');
      item.setAttribute('data-phone', last10);
      item.setAttribute('data-search', (conv.name + ' ' + conv.mobile + ' ' + rawMobile + ' ' + conv.code + ' ' + (conv.last_msg_snippet || '')).toLowerCase());

      const safeName = escapeHtml(conv.name);
      const safeCode = escapeHtml(conv.code);
      const safeMobile = escapeHtml(conv.mobile);
      const safeType = escapeHtml(conv.type_filter || (conv.type || 'contact').toLowerCase());
      const safeKyc = escapeHtml(conv.kyc || 'Pending');
      const safeAum = escapeHtml(conv.aum || 'N/A');

      item.onclick = function () {
        selectChat(conv.code, conv.name, conv.code, conv.mobile, conv.type_filter || (conv.type || 'contact').toLowerCase(), conv.kyc, conv.aum);
      };

      const typeBadge = (conv.type && !['whatsapp', 'contact'].includes(conv.type.toLowerCase()))
        ? `<span class="badge ${conv.badge_class || 'bg-label-primary'} fs-tiny flex-shrink-0">${escapeHtml(conv.type)}</span>`
        : '';

      const customSub = conv.is_custom_name
        ? `<small class="text-muted d-block font-monospace mb-1" style="font-size: 0.78rem;">${safeMobile}</small>`
        : '';

      const checkOrBadge = conv.is_unread
        ? `<span class="badge bg-danger rounded-pill">1</span>`
        : `<i class="icon-base ri ri-check-double-line text-primary icon-16px"></i>`;

      item.innerHTML = `
        <div class="d-flex align-items-center gap-3 overflow-hidden" style="min-width: 0;">
          <div class="avatar avatar-md flex-shrink-0">
            <span class="avatar-initial rounded-circle ${conv.badge_class || 'bg-label-secondary'} font-weight-bold">${escapeHtml(conv.initials || 'WA')}</span>
          </div>
          <div class="overflow-hidden" style="min-width: 0;">
            <div class="d-flex align-items-center gap-2 mb-1">
              <h6 class="mb-0 text-truncate fw-semibold" style="font-size: 0.93rem;">${safeName}</h6>
              ${typeBadge}
            </div>
            ${customSub}
            <p class="mb-0 text-truncate text-muted small">${escapeHtml(conv.last_msg_snippet || 'WhatsApp Conversation')}</p>
          </div>
        </div>
        <div class="text-end flex-shrink-0 ms-2">
          <small class="text-muted d-block mb-1" style="font-size: 0.72rem;">${escapeHtml(conv.last_msg_time || 'Just now')}</small>
          ${checkOrBadge}
        </div>
      `;

      return item;
    }

    function escapeHtml(str) {
      return String(str || '').replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    }

    // Gupshup Profile Modal Fetch (Pure Live API Data)
    function loadGupshupProfile() {
      const loading = document.getElementById('profileLoading');
      const content = document.getElementById('profileContent');

      loading.style.display = 'block';
      content.style.display = 'none';

      fetch("{{ route('crm.whatsapp.profile') }}")
        .then(res => res.json())
        .then(data => {
          loading.style.display = 'none';
          content.style.display = 'block';

          if (data.status === 'success' && data.profile) {
            const p = data.profile;
            document.getElementById('profileAppId').innerText = p.app_id || 'fd370ea6-9f66-49dd-b578-6673edbf1985';
            document.getElementById('profilePhone').innerText = p.phone_number || '+919328282633';
            document.getElementById('profileAppName').innerText = p.app_name || 'matsyaService';
            document.getElementById('profileCategory').value = p.category || 'N/A';
            document.getElementById('profileEmail').value = p.email || 'N/A';
            document.getElementById('profileDesc').value = p.description || 'N/A';
            document.getElementById('profileWebsite').value = p.website || 'N/A';
            document.getElementById('profileWebhook').value = p.webhook_url || '{{ url("/api/gupshup/webhook") }}';
          }
        })
        .catch(err => {
          console.error('Error fetching live profile:', err);
          loading.style.display = 'none';
          content.style.display = 'block';
        });
    }

    // Gupshup Templates Modal Fetch
    let allLoadedTemplates = [];

    function loadGupshupTemplates() {
      const loading = document.getElementById('tplLoading');
      const container = document.getElementById('templatesContainer');

      loading.style.display = 'block';
      container.style.display = 'none';

      fetch("{{ route('crm.whatsapp.templates') }}")
        .then(res => res.json())
        .then(data => {
          loading.style.display = 'none';
          container.style.display = 'flex';

          const rawList = data.templates || @json($templates);
          allLoadedTemplates = (rawList || []).filter(t => (t.status || '').toUpperCase() === 'APPROVED');
          renderTemplatesGrid(allLoadedTemplates);
        })
        .catch(err => {
          loading.style.display = 'none';
          container.style.display = 'flex';
          const rawFallback = @json($templates);
          allLoadedTemplates = (rawFallback || []).filter(t => (t.status || '').toUpperCase() === 'APPROVED');
          renderTemplatesGrid(allLoadedTemplates);
        });
    }

    function renderTemplatesGrid(templates) {
      const container = document.getElementById('templatesContainer');
      container.innerHTML = '';

      if (!templates || templates.length === 0) {
        container.innerHTML = `<div class="col-12 text-center text-muted py-4">No templates found.</div>`;
        return;
      }

      templates.forEach(t => {
        const col = document.createElement('div');
        col.className = 'col-md-6 tpl-card-item';
        col.setAttribute('data-category', t.category || 'General');

        const rawText = t.text || (t.templateText || '');
        const formattedPreview = escapeHtml(rawText)
          .replace(/{name}/g, '<span class="badge bg-label-primary">{name}</span>')
          .replace(/{client_code}/g, '<span class="badge bg-label-info">{client_code}</span>')
          .replace(/{amount}/g, '<span class="badge bg-label-warning">{amount}</span>')
          .replace(/{aum}/g, '<span class="badge bg-label-success">{aum}</span>');

        const mediaPreviewHtml = t.media_url ? `
          <div class="mb-2 text-center bg-white p-1 rounded border">
            <img src="${escapeHtml(t.media_url)}" class="rounded img-fluid" style="max-height: 120px; max-width: 100%; object-fit: contain;" alt="Sample Image">
            <small class="d-block text-success fw-semibold mt-1 fs-tiny"><i class="ri-image-line me-1"></i>Sample Image Attached</small>
          </div>
        ` : '';

        const typeBadge = t.template_type && t.template_type !== 'TEXT'
          ? `<span class="badge bg-label-info ms-1 fs-tiny">${escapeHtml(t.template_type)}</span>`
          : '';

        col.innerHTML = `
          <div class="card h-100 border shadow-none">
            <div class="card-header pb-2 d-flex justify-content-between align-items-center bg-light">
              <h6 class="mb-0 fw-bold text-truncate" style="max-width: 70%;">${escapeHtml(t.title || t.elementName || 'WhatsApp Template')} ${typeBadge}</h6>
              <span class="badge bg-success fs-tiny"><i class="ri-checkbox-circle-fill me-1"></i> ${t.status || 'APPROVED'}</span>
            </div>
            <div class="card-body py-3">
              <div class="d-flex justify-content-between mb-2">
                <span class="badge bg-label-secondary fs-tiny">${escapeHtml(t.category || 'General')}</span>
                <small class="text-muted font-monospace">${escapeHtml(t.elementName || t.id)}</small>
              </div>
              ${mediaPreviewHtml}
              <div class="p-2 rounded bg-body font-monospace text-dark mb-3" style="font-size:0.82rem; white-space:pre-wrap; border:1px solid #e2e8f0;">${formattedPreview}</div>
            </div>
            <div class="card-footer pt-0 border-0 text-end">
              <button class="btn btn-sm btn-primary w-100 btn-use-tpl" type="button">
                <i class="ri-send-plane-fill me-1"></i> Use Template in Active Chat
              </button>
            </div>
          </div>
        `;

        const btnUse = col.querySelector('.btn-use-tpl');
        btnUse.addEventListener('click', function() {
          useTemplateFromModal(t.id || t.elementName, t.elementName || t.title, rawText, t.media_url, t.template_type);
        });

        container.appendChild(col);
      });
    }

    function filterTemplates(category, btnEl) {
      if (btnEl) {
        document.querySelectorAll('#tplCategoryFilter button').forEach(b => b.classList.remove('active'));
        btnEl.classList.add('active');
      }

      document.querySelectorAll('.tpl-card-item').forEach(card => {
        const cardCat = card.getAttribute('data-category');
        if (category === 'all' || cardCat === category) {
          card.style.display = 'block';
        } else {
          card.style.display = 'none';
        }
      });
    }

    function useTemplateFromModal(id, name, rawText, mediaUrl, type) {
      setSelectedTemplate(id, name, rawText, mediaUrl, type);
      const modal = bootstrap.Modal.getInstance(document.getElementById('modalTemplateList'));
      if (modal) modal.hide();
    }

    // Global Mobile Audio Context & User Gesture Tracker
    let globalAudioCtx = null;
    let userInteracted = false;
    let toastTimer = null;

    function unlockAudioOnMobile() {
      if (!userInteracted) {
        userInteracted = true;
        try {
          const AudioContextClass = window.AudioContext || window.webkitAudioContext;
          if (AudioContextClass) {
            if (!globalAudioCtx) {
              globalAudioCtx = new AudioContextClass();
            }
            if (globalAudioCtx.state === 'suspended') {
              globalAudioCtx.resume();
            }
          }
        } catch (e) {
          console.log('Mobile audio unlock exception:', e);
        }
      }
    }

    // Attach silent unlock listeners on first user gesture anywhere on mobile screen
    document.addEventListener('touchstart', unlockAudioOnMobile, { once: true, passive: true });
    document.addEventListener('click', unlockAudioOnMobile, { once: true, passive: true });

    function playNotificationChime() {
      try {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) return;
        if (!globalAudioCtx) {
          globalAudioCtx = new AudioContextClass();
        }
        if (globalAudioCtx.state === 'suspended') {
          globalAudioCtx.resume();
        }
        const ctx = globalAudioCtx;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5 note
        osc.frequency.setValueAtTime(880, ctx.currentTime + 0.1); // A5 note
        gain.gain.setValueAtTime(0.2, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 0.35);
      } catch (e) {
        console.log('Audio chime note error:', e);
      }
    }

    function showInAppNotificationBanner(title, bodyText, convData) {
      const toast = document.getElementById('waInAppToast');
      const titleEl = document.getElementById('toastTitle');
      const bodyEl = document.getElementById('toastBody');
      const actionBtn = document.getElementById('toastActionBtn');

      if (!toast || !titleEl || !bodyEl) return;

      titleEl.innerText = title;
      bodyEl.innerText = bodyText;

      if (actionBtn && convData) {
        actionBtn.style.display = 'inline-block';
        actionBtn.onclick = function() {
          hideInAppToast();
          selectChat(convData.code || convData.mobile, convData.name, convData.code || convData.mobile, convData.mobile, (convData.type || 'whatsapp').toLowerCase(), convData.kyc || 'Verified', convData.aum || 'N/A');
        };
      } else if (actionBtn) {
        actionBtn.style.display = 'none';
      }

      toast.style.display = 'block';
      clearTimeout(toastTimer);
      toastTimer = setTimeout(hideInAppToast, 6000);
    }

    function hideInAppToast() {
      const toast = document.getElementById('waInAppToast');
      if (toast) {
        toast.style.display = 'none';
      }
    }

    function updateNotificationBtnUI() {
      const btn = document.getElementById('btnNotification');
      if (!btn) return;
      if ("Notification" in window && Notification.permission === "granted") {
        btn.className = "btn btn-outline-success d-flex align-items-center gap-1";
        btn.innerHTML = '<i class="icon-base ri ri-notification-fill icon-18px"></i> Notifications Active';
      } else if ("Notification" in window && Notification.permission === "denied") {
        btn.className = "btn btn-outline-secondary d-flex align-items-center gap-1";
        btn.innerHTML = '<i class="icon-base ri ri-notification-off-line icon-18px"></i> Notifications Blocked';
      } else {
        btn.className = "btn btn-outline-warning d-flex align-items-center gap-1";
        btn.innerHTML = '<i class="icon-base ri ri-notification-3-line icon-18px"></i> Notifications';
      }
    }

    let swRegistration = null;
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register("{{ asset('sw.js') }}").then(reg => {
          swRegistration = reg;
          console.log('WhatsApp CRM Service Worker Registered successfully:', reg);
        }).catch(err => {
          console.log('Service Worker Registration error:', err);
        });
      });

      navigator.serviceWorker.addEventListener('message', event => {
        if (event.data && event.data.type === 'SELECT_CONVERSATION' && event.data.convData) {
          const convData = event.data.convData;
          selectChat(convData.code || convData.mobile, convData.name, convData.code || convData.mobile, convData.mobile, (convData.type || 'whatsapp').toLowerCase(), convData.kyc || 'Verified', convData.aum || 'N/A');
        }
      });
    }

    function requestNotificationPermission() {
      unlockAudioOnMobile();
      playNotificationChime();

      if ("vibrate" in navigator) {
        try { navigator.vibrate([200, 100, 200]); } catch (e) {}
      }

      if ("Notification" in window) {
        Notification.requestPermission().then(permission => {
          updateNotificationBtnUI();
          if (permission === 'granted' && swRegistration && swRegistration.showNotification) {
            swRegistration.showNotification("WhatsApp Notifications Activated!", {
              body: "System & background mobile notifications enabled for new messages.",
              icon: "https://cdn-icons-png.flaticon.com/512/733/733585.png",
              badge: "https://cdn-icons-png.flaticon.com/512/733/733585.png",
              vibrate: [200, 100, 200]
            });
          } else {
            showInAppNotificationBanner(
              "WhatsApp Notifications Activated!",
              "Live sound, vibration, and top alert banners are enabled for new WhatsApp messages.",
              null
            );
          }
        });
      } else {
        showInAppNotificationBanner(
          "WhatsApp Notifications Active",
          "Live sound and in-app alert banners are enabled.",
          null
        );
        updateNotificationBtnUI();
      }
    }

    function fireDesktopNotification(title, bodyText, convData) {
      // 1. In-App Mobile Toast Banner (Always visible when tab is active)
      showInAppNotificationBanner(title, bodyText, convData);

      // 2. Mobile Haptic Vibration
      if ("vibrate" in navigator) {
        try { navigator.vibrate([200, 100, 200]); } catch (e) {}
      }

      // 3. System & Mobile Background/Minimized OS Notification (via Service Worker)
      if ("Notification" in window && Notification.permission === "granted") {
        const notifOptions = {
          body: bodyText,
          icon: "https://cdn-icons-png.flaticon.com/512/733/733585.png",
          badge: "https://cdn-icons-png.flaticon.com/512/733/733585.png",
          tag: convData ? (convData.raw_mobile || convData.mobile) : 'wa_msg',
          renotify: true,
          vibrate: [200, 100, 200],
          data: {
            url: window.location.href,
            convData: convData
          }
        };

        if (swRegistration && swRegistration.showNotification) {
          swRegistration.showNotification(title, notifOptions);
        } else if (navigator.serviceWorker && navigator.serviceWorker.ready) {
          navigator.serviceWorker.ready.then(reg => {
            reg.showNotification(title, notifOptions);
          }).catch(() => {
            tryFallbackNotification(title, notifOptions, convData);
          });
        } else {
          tryFallbackNotification(title, notifOptions, convData);
        }
      }
    }

    function tryFallbackNotification(title, notifOptions, convData) {
      try {
        const notif = new Notification(title, notifOptions);
        notif.onclick = function () {
          window.focus();
          if (convData) {
            selectChat(convData.code || convData.mobile, convData.name, convData.code || convData.mobile, convData.mobile, (convData.type || 'whatsapp').toLowerCase(), convData.kyc || 'Verified', convData.aum || 'N/A');
          }
        };
      } catch (err) {
        console.log('Mobile system notification fallback error:', err);
      }
    }

    const knownConversationsMap = new Map();
    let isInitialPollDone = false;

    function pollGlobalConversations() {
      fetch("{{ route('crm.whatsapp.conversations') }}?page=1&limit=15")
        .then(res => res.json())
        .then(data => {
          if (data.status === 'success' && data.conversations) {
            let hasNewIncoming = false;

            data.conversations.forEach(conv => {
              const mobile = conv.raw_mobile || conv.mobile;
              const currentKey = `${mobile}_${conv.last_msg_snippet}_${conv.updated_at}`;

              if (isInitialPollDone && !knownConversationsMap.has(mobile)) {
                // Brand new contact message
                hasNewIncoming = true;
                fireDesktopNotification(`New WhatsApp Contact (${conv.name})`, conv.last_msg_snippet || 'New conversation started', conv);
              } else if (isInitialPollDone && knownConversationsMap.has(mobile)) {
                const prevKey = knownConversationsMap.get(mobile);
                if (prevKey !== currentKey && conv.is_unread) {
                  hasNewIncoming = true;
                  fireDesktopNotification(`New WhatsApp Message from ${conv.name}`, conv.last_msg_snippet || 'New message received', conv);
                }
              }

              knownConversationsMap.set(mobile, currentKey);
            });

            if (!isInitialPollDone) {
              isInitialPollDone = true;
            }

            if (hasNewIncoming) {
              playNotificationChime();
              // Auto-refresh active chat timeline if an active chat is open
              if (typeof activeContact !== 'undefined' && activeContact && activeContact.phone) {
                const cleanPhone = activeContact.phone.replace(/[^0-9]/g, '');
                if (cleanPhone && cleanPhone.length >= 10) {
                  loadChatMessagesFromDb(cleanPhone);
                }
              }
            }
          }
        })
        .catch(e => console.log('Global poll error:', e));
    }

    // ==========================================
    // Dynamic WhatsApp Auto-Replies Rules System
    // ==========================================
    let autoRepliesCache = [];
    let currentAutoReplyTab = 'active';

    function openAutoRepliesModal() {
      resetAutoReplyForm();
      switchAutoReplyTab('active', false);
      loadAutoReplies();
    }

    function switchAutoReplyTab(tab, reload = true) {
      currentAutoReplyTab = tab;
      const btnActive = document.getElementById('btnTabActiveRules');
      const btnTrash = document.getElementById('btnTabTrashRules');
      const searchInput = document.getElementById('autoReplySearchInput');
      const thStatus = document.getElementById('thAutoReplyStatus');
      const thAction = document.getElementById('thAutoReplyAction');

      if (tab === 'active') {
        if (btnActive) {
          btnActive.className = 'btn btn-xs btn-primary';
        }
        if (btnTrash) {
          btnTrash.className = 'btn btn-xs btn-outline-secondary';
        }
        if (searchInput) {
          searchInput.placeholder = 'Search active rules by keyword or message...';
        }
        if (thStatus) thStatus.textContent = 'Status';
        if (thAction) thAction.textContent = 'Action';
      } else {
        if (btnActive) {
          btnActive.className = 'btn btn-xs btn-outline-secondary';
        }
        if (btnTrash) {
          btnTrash.className = 'btn btn-xs btn-danger text-white';
        }
        if (searchInput) {
          searchInput.placeholder = 'Search trash rules by keyword or message...';
        }
        if (thStatus) thStatus.textContent = 'Deleted';
        if (thAction) thAction.textContent = 'Restore / Delete';
      }

      if (searchInput) searchInput.value = '';
      if (reload) {
        loadAutoReplies();
      }
    }

    function loadAutoReplies() {
      const loading = document.getElementById('autoRepliesLoading');
      const emptyState = document.getElementById('autoRepliesEmpty');
      const emptyTitle = document.getElementById('autoRepliesEmptyTitle');
      const emptySubtitle = document.getElementById('autoRepliesEmptySubtitle');
      const tableWrapper = document.getElementById('autoRepliesTableWrapper');
      const countEl = document.getElementById('autoRepliesTableCount');
      const trashCountEl = document.getElementById('autoRepliesTrashCount');
      const badgeEl = document.getElementById('autoRepliesCountBadge');

      if (loading) loading.style.display = 'block';
      if (emptyState) emptyState.style.display = 'none';
      if (tableWrapper) tableWrapper.style.display = 'none';

      const url = `{{ route('crm.whatsapp.auto_replies.index') }}?status=${currentAutoReplyTab}`;

      fetch(url)
        .then(res => res.json())
        .then(data => {
          if (loading) loading.style.display = 'none';
          if (data.status === 'success') {
            autoRepliesCache = data.rules || [];
            const activeTotal = data.total ?? 0;
            const trashedTotal = data.trashed_count ?? 0;

            if (countEl) countEl.textContent = activeTotal;
            if (badgeEl) badgeEl.textContent = activeTotal;
            if (trashCountEl) {
              trashCountEl.textContent = trashedTotal;
              trashCountEl.className = trashedTotal > 0 ? 'badge bg-danger rounded-pill ms-1' : 'badge bg-secondary rounded-pill ms-1';
            }

            if (autoRepliesCache.length === 0) {
              if (currentAutoReplyTab === 'trash') {
                if (emptyTitle) emptyTitle.textContent = 'Trash is empty';
                if (emptySubtitle) emptySubtitle.textContent = 'No soft-deleted rules found. Rules you soft-delete will appear here and can be restored anytime.';
              } else {
                if (emptyTitle) emptyTitle.textContent = 'No auto-reply rules found.';
                if (emptySubtitle) emptySubtitle.textContent = 'Create your first rule on the left to start automating WhatsApp replies!';
              }
              if (emptyState) emptyState.style.display = 'block';
            } else {
              renderAutoRepliesTable(autoRepliesCache);
              if (tableWrapper) tableWrapper.style.display = 'block';
            }
          } else {
            showAutoReplyAlert('danger', data.message || 'Failed to load rules.');
          }
        })
        .catch(err => {
          if (loading) loading.style.display = 'none';
          console.error('Error loading auto-replies:', err);
          showAutoReplyAlert('danger', 'Network error while fetching auto-reply rules.');
        });
    }

    function renderAutoRepliesTable(rules) {
      const tbody = document.getElementById('autoRepliesTableBody');
      if (!tbody) return;
      tbody.innerHTML = '';

      const isTrash = (currentAutoReplyTab === 'trash');

      rules.forEach(rule => {
        const tr = document.createElement('tr');
        tr.id = `autoReplyRow_${rule.id}`;
        if (isTrash) {
          tr.className = 'table-light text-muted';
        }

        let matchBadgeClass = 'bg-label-primary';
        let matchLabel = 'Contains';
        if (rule.match_type === 'exact') {
          matchBadgeClass = 'bg-label-secondary text-dark';
          matchLabel = 'Exact';
        } else if (rule.match_type === 'starts_with') {
          matchBadgeClass = 'bg-label-info';
          matchLabel = 'Starts With';
        }

        const cleanReply = rule.reply_message || '';
        const shortReply = cleanReply.length > 50 ? cleanReply.substring(0, 50) + '...' : cleanReply;

        let statusHtml = '';
        let actionHtml = '';

        if (!isTrash) {
          statusHtml = `
            <div class="form-check form-switch d-inline-block">
              <input class="form-check-input" type="checkbox" ${rule.is_active ? 'checked' : ''} onchange="toggleAutoReply(${rule.id})" title="Toggle Active Status">
            </div>
          `;
          actionHtml = `
            <button type="button" class="btn btn-sm btn-icon btn-text-primary" onclick="editAutoReply(${rule.id})" title="Edit Rule">
              <i class="icon-base ri ri-edit-line icon-18px"></i>
            </button>
            <button type="button" class="btn btn-sm btn-icon btn-text-danger ms-1" onclick="deleteAutoReply(${rule.id}, '${escapeHtml(rule.keyword || '').replace(/'/g, "\\'")}')" title="Soft Delete Rule">
              <i class="icon-base ri ri-delete-bin-line icon-18px text-danger"></i>
            </button>
          `;
        } else {
          statusHtml = `
            <span class="badge bg-label-danger fs-tiny" title="Soft-deleted on ${escapeHtml(rule.deleted_at || '')}">Deleted</span>
          `;
          actionHtml = `
            <button type="button" class="btn btn-xs btn-outline-success py-1 px-2 me-1" onclick="restoreAutoReply(${rule.id}, '${escapeHtml(rule.keyword || '').replace(/'/g, "\\'")}')" title="Restore Rule">
              <i class="icon-base ri ri-restart-line me-1"></i> Restore
            </button>
            <button type="button" class="btn btn-sm btn-icon btn-text-danger" onclick="forceDeleteAutoReply(${rule.id}, '${escapeHtml(rule.keyword || '').replace(/'/g, "\\'")}')" title="Permanently Delete Rule">
              <i class="icon-base ri ri-delete-bin-2-line icon-18px text-danger"></i>
            </button>
          `;
        }

        tr.innerHTML = `
          <td>
            <div class="d-flex flex-column">
              <strong class="text-dark font-monospace ${isTrash ? 'text-decoration-line-through text-muted' : ''}">${escapeHtml(rule.keyword)}</strong>
              <div><span class="badge ${matchBadgeClass} fs-tiny mt-1">${matchLabel}</span></div>
            </div>
          </td>
          <td>
            <span class="text-truncate d-inline-block" style="max-width: 200px;" title="${escapeHtml(cleanReply)}">
              ${escapeHtml(shortReply)}
            </span>
          </td>
          <td class="text-center">
            <span class="badge bg-label-secondary fs-tiny">${rule.hits_count || 0}</span>
          </td>
          <td class="text-center">
            ${statusHtml}
          </td>
          <td class="text-end text-nowrap">
            ${actionHtml}
          </td>
        `;

        tbody.appendChild(tr);
      });
    }

    function filterAutoRepliesTable(query) {
      const q = (query || '').toLowerCase().trim();
      const filtered = autoRepliesCache.filter(r => {
        return (r.keyword || '').toLowerCase().includes(q) ||
               (r.reply_message || '').toLowerCase().includes(q) ||
               (r.match_type || '').toLowerCase().includes(q);
      });
      renderAutoRepliesTable(filtered);
    }

    function fillAutoReplyQuick(keyword, matchType, replyMsg) {
      document.getElementById('autoReplyKeyword').value = keyword;
      document.getElementById('autoReplyMatchType').value = matchType;
      document.getElementById('autoReplyMessage').value = replyMsg;
      document.getElementById('autoReplyCharCount').textContent = replyMsg.length + ' chars';
    }

    function saveAutoReply() {
      const id = document.getElementById('autoReplyId').value;
      const keyword = document.getElementById('autoReplyKeyword').value.trim();
      const matchType = document.getElementById('autoReplyMatchType').value;
      const message = document.getElementById('autoReplyMessage').value.trim();
      const priority = document.getElementById('autoReplyPriority').value || 0;
      const isActive = document.getElementById('autoReplyIsActive').checked ? 1 : 0;
      const submitBtn = document.getElementById('btnSaveAutoReply');

      if (!keyword || !message) {
        showAutoReplyAlert('warning', 'Please fill in both the trigger keyword and reply message.');
        return;
      }

      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving...';
      }

      fetch("{{ route('crm.whatsapp.auto_replies.save') }}", {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': "{{ csrf_token() }}",
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          id: id ? id : null,
          keyword: keyword,
          match_type: matchType,
          reply_message: message,
          priority: priority,
          is_active: isActive
        })
      })
      .then(res => res.json())
      .then(data => {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i class="icon-base ri ri-save-line me-1"></i> Save Auto-Reply Rule';
        }

        if (data.status === 'success') {
          showAutoReplyAlert('success', data.message);
          resetAutoReplyForm();
          if (currentAutoReplyTab !== 'active') {
            switchAutoReplyTab('active', false);
          }
          loadAutoReplies();
        } else {
          showAutoReplyAlert('danger', data.message || 'Validation failed. Check your inputs.');
        }
      })
      .catch(err => {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i class="icon-base ri ri-save-line me-1"></i> Save Auto-Reply Rule';
        }
        console.error('Save auto-reply error:', err);
        showAutoReplyAlert('danger', 'Failed to save rule. Please try again.');
      });
    }

    function editAutoReply(id) {
      const rule = autoRepliesCache.find(r => r.id === id);
      if (!rule) return;

      document.getElementById('autoReplyId').value = rule.id;
      document.getElementById('autoReplyKeyword').value = rule.keyword;
      document.getElementById('autoReplyMatchType').value = rule.match_type;
      document.getElementById('autoReplyMessage').value = rule.reply_message;
      document.getElementById('autoReplyPriority').value = rule.priority || 0;
      document.getElementById('autoReplyIsActive').checked = !!rule.is_active;
      document.getElementById('autoReplyCharCount').textContent = (rule.reply_message || '').length + ' chars';

      const titleEl = document.getElementById('autoReplyFormTitle');
      if (titleEl) {
        titleEl.innerHTML = `<i class="icon-base ri ri-edit-line me-1 text-warning"></i> Edit Rule #${rule.id} ("${escapeHtml(rule.keyword)}")`;
      }
      const submitBtn = document.getElementById('btnSaveAutoReply');
      if (submitBtn) {
        submitBtn.innerHTML = '<i class="icon-base ri ri-check-line me-1"></i> Update Auto-Reply Rule';
      }

      document.getElementById('autoReplyKeyword').focus();
    }

    function resetAutoReplyForm() {
      document.getElementById('formAutoReply').reset();
      document.getElementById('autoReplyId').value = '';
      document.getElementById('autoReplyIsActive').checked = true;
      document.getElementById('autoReplyCharCount').textContent = '0 chars';
      const titleEl = document.getElementById('autoReplyFormTitle');
      if (titleEl) {
        titleEl.innerHTML = '<i class="icon-base ri ri-add-circle-line me-1 text-primary"></i> Add Auto-Reply Rule';
      }
      const submitBtn = document.getElementById('btnSaveAutoReply');
      if (submitBtn) {
        submitBtn.innerHTML = '<i class="icon-base ri ri-save-line me-1"></i> Save Auto-Reply Rule';
      }
    }

    function toggleAutoReply(id) {
      fetch(`/dashboard/crm/whatsapp/auto-replies/${id}/toggle`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': "{{ csrf_token() }}",
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          showAutoReplyAlert('info', data.message);
        } else {
          showAutoReplyAlert('danger', data.message || 'Toggle failed');
          loadAutoReplies();
        }
      })
      .catch(err => {
        console.error('Toggle rule error:', err);
        loadAutoReplies();
      });
    }

    function deleteAutoReply(id, keyword) {
      const displayKw = keyword || 'this';
      if (!confirm(`Are you sure you want to soft delete the rule "${displayKw}"?\n\nIt will be moved to Trash and stop triggering automatic replies. You can restore it anytime.`)) return;

      fetch(`/dashboard/crm/whatsapp/auto-replies/${id}`, {
        method: 'DELETE',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': "{{ csrf_token() }}",
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          showAutoReplyAlert('warning', data.message || `Rule "${displayKw}" soft-deleted and moved to Trash.`);
          loadAutoReplies();
          if (document.getElementById('autoReplyId').value == id) {
            resetAutoReplyForm();
          }
        } else {
          showAutoReplyAlert('danger', data.message || 'Soft delete failed.');
        }
      })
      .catch(err => {
        console.error('Delete rule error:', err);
        showAutoReplyAlert('danger', 'Network error while soft-deleting rule.');
      });
    }

    function restoreAutoReply(id, keyword) {
      const displayKw = keyword || 'this';
      fetch(`/dashboard/crm/whatsapp/auto-replies/${id}/restore`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': "{{ csrf_token() }}",
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          showAutoReplyAlert('success', data.message || `Rule "${displayKw}" restored successfully.`);
          loadAutoReplies();
        } else {
          showAutoReplyAlert('danger', data.message || 'Restore failed.');
        }
      })
      .catch(err => {
        console.error('Restore rule error:', err);
        showAutoReplyAlert('danger', 'Network error while restoring rule.');
      });
    }

    function forceDeleteAutoReply(id, keyword) {
      const displayKw = keyword || 'this';
      if (!confirm(`PERMANENT DELETE: Are you sure you want to permanently delete rule "${displayKw}"?\n\nThis action cannot be undone.`)) return;

      fetch(`/dashboard/crm/whatsapp/auto-replies/${id}/force`, {
        method: 'DELETE',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': "{{ csrf_token() }}",
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          showAutoReplyAlert('danger', data.message || `Rule "${displayKw}" permanently deleted.`);
          loadAutoReplies();
        } else {
          showAutoReplyAlert('danger', data.message || 'Permanent delete failed.');
        }
      })
      .catch(err => {
        console.error('Force delete rule error:', err);
        showAutoReplyAlert('danger', 'Network error while permanently deleting rule.');
      });
    }

    function showAutoReplyAlert(type, msg) {
      const box = document.getElementById('autoReplyAlert');
      if (!box) return;
      box.className = `alert alert-${type} py-2 px-3 fs-tiny mb-3`;
      box.innerHTML = `<i class="icon-base ri ri-information-line me-1"></i> ${escapeHtml(msg)}`;
      box.style.display = 'block';
      setTimeout(() => {
        box.style.display = 'none';
      }, 5000);
    }

    document.addEventListener('DOMContentLoaded', () => {
      initCustomMobileInput();
      updateNotificationBtnUI();
      // Fetch initial auto-replies count
      fetch("{{ route('crm.whatsapp.auto_replies.index') }}")
        .then(res => res.json())
        .then(data => {
          if (data && data.status === 'success') {
            const badge = document.getElementById('autoRepliesCountBadge');
            if (badge) badge.textContent = data.total || 0;
          }
        })
        .catch(e => console.log('Auto-replies badge error:', e));

      // Run initial global poll after 1 second
      setTimeout(pollGlobalConversations, 1000);
      // Run global poll every 4 seconds
      setInterval(pollGlobalConversations, 4000);
    });
  </script>
@endsection