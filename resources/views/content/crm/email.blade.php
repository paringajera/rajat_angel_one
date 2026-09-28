@extends('layouts/layoutMaster')

@section('title', 'IMAP Email | Financial CRM & Wealth Management')

@section('vendor-style')
  @vite([
    'resources/assets/vendor/libs/quill/typography.scss',
    'resources/assets/vendor/libs/quill/editor.scss',
    'resources/assets/vendor/libs/select2/select2.scss'
  ])
@endsection

@section('page-style')
  <style>
    .email-card {
      border-radius: 12px;
      overflow: hidden;
    }

    .email-folder-item {
      border-inline-start: 3px solid transparent;
      transition: all 0.2s ease;
    }

    .email-folder-item.active {
      border-inline-start-color: var(--bs-primary);
      background-color: rgba(var(--bs-primary-rgb), 0.08);
    }

    .email-folder-item.active a {
      font-weight: 700 !important;
      color: var(--bs-primary) !important;
    }

    .email-list-item.unread {
      background-color: rgba(var(--bs-primary-rgb), 0.04);
      font-weight: 600;
    }

    .email-list-item.unread .email-list-item-username,
    .email-list-item.unread .email-list-item-subject {
      color: var(--bs-heading-color);
      font-weight: 700 !important;
    }

    .email-list-item:hover {
      background-color: rgba(0, 0, 0, 0.02);
    }

    .email-body-frame {
      width: 100%;
      min-height: 380px;
      border: 0;
    }

    .attachment-chip {
      background-color: #f8f9fa;
      border: 1px solid #e9ecef;
      border-radius: 6px;
      padding: 6px 12px;
      font-size: 0.85rem;
    }

    .preset-btn {
      font-size: 0.8rem;
      padding: 4px 10px;
    }

    .email-list-scroll {
      max-height: calc(100vh - 280px);
      min-height: 450px;
      overflow-y: auto;
    }

    .email-reading-pane {
      position: absolute;
      top: 0;
      right: -100%;
      width: 100%;
      height: 100%;
      background-color: #ffffff;
      z-index: 100;
      transition: right 0.32s cubic-bezier(0.25, 0.8, 0.25, 1);
      display: flex;
      flex-direction: column;
      box-shadow: -4px 0 15px rgba(0, 0, 0, 0.06);
    }

    .email-reading-pane.show {
      right: 0;
    }
  </style>
@endsection

@section('page-script')
@endsection

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">

    <!-- Status / Connection Header Bar -->
    <div class="card mb-4 border-0 shadow-sm">
      <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
          <div class="avatar avatar-md">
            <span class="avatar-initial rounded-circle bg-label-primary">
              <i class="icon-base ri ri-mail-line icon-24px"></i>
            </span>
          </div>
          <div>
            <h5 class="mb-0 fw-semibold">
              IMAP Email Communication
              @if($account)
                <span class="badge bg-success ms-2 fs-tiny"><i class="ri-checkbox-circle-fill me-1"></i> Connected</span>
              @else
                <span class="badge bg-secondary ms-2 fs-tiny">Not Connected</span>
              @endif
            </h5>
            <small class="text-muted">
              @if($account)
                Email: <strong>{{ $account->email }}</strong> &bull;
                <!-- Host: <code>{{ $account->imap_host }}:{{ $account->imap_port }}</code> &bull; -->
                Last Synced: {{ $account->last_synced_at ? $account->last_synced_at->diffForHumans() : 'Never' }}
              @else
                Connect your Gmail (App Password), Yahoo, Outlook, Hostinger or custom Webmail via IMAP.
              @endif
            </small>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2">
          @if($account)
            <form action="{{ route('crm.email.sync') }}" method="POST" class="d-inline">
              @csrf
              <button type="submit" class="btn btn-sm btn-outline-primary">
                <i class="icon-base ri ri-refresh-line me-1"></i> Sync Emails
              </button>
            </form>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
              data-bs-target="#modalConnectImap">
              <i class="icon-base ri ri-settings-3-line me-1"></i> Settings
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
              data-bs-target="#modalDisconnectImap">
              <i class="icon-base ri ri-logout-circle-r-line me-1"></i> Disconnect
            </button>
          @else
            <button type="button" class="btn btn-sm btn-primary shadow-sm" data-bs-toggle="modal"
              data-bs-target="#modalConnectImap">
              <i class="icon-base ri ri-add-line me-1"></i> Connect IMAP Account
            </button>
          @endif
        </div>
      </div>
    </div>

    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="ri-checkbox-circle-line me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    @if(session('error'))
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="ri-error-warning-line me-2"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    <!-- Main Email App Card -->
    <div class="card email-card shadow-sm border-0">
      <div class="row g-0" style="min-height: 550px;">

        <!-- Email Sidebar -->
        <div class="col-12 col-lg-3 border-end" style="background-color: #fafafa;">
          <div class="p-3 border-bottom text-center">
            <button class="btn btn-primary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#modalConnectImap">
              <i class="ri-add-line me-1"></i> {{ $account ? 'Manage Email Account' : 'Connect Email Account' }}
            </button>
          </div>

          <!-- Email Folders -->
          <div class="email-filters pt-3 pb-2">
            <p class="small mx-4 text-body-secondary text-uppercase fw-semibold mb-2">Folders</p>
            <ul class="email-filter-folders list-unstyled mb-3">
              <li
                class="email-folder-item {{ strtolower($folder) === 'inbox' ? 'active' : '' }} d-flex justify-content-between align-items-center mb-1 px-4 py-2">
                <a href="{{ route('crm.email.index', ['folder' => 'inbox']) }}"
                  class="d-flex align-items-center text-body text-decoration-none">
                  <i class="icon-base ri ri-inbox-archive-line me-2 text-primary"></i>
                  <span class="align-middle">Inbox</span>
                </a>
                <span id="unreadCountBadge" class="badge {{ $counts['unread'] > 0 ? 'bg-danger' : 'bg-label-secondary' }} rounded-pill">
                  {{ $counts['unread'] > 0 ? $counts['unread'] : $counts['inbox'] }}
                </span>
              </li>
              <li
                class="email-folder-item {{ strtolower($folder) === 'sent' ? 'active' : '' }} d-flex justify-content-between align-items-center mb-1 px-4 py-2">
                <a href="{{ route('crm.email.index', ['folder' => 'sent']) }}"
                  class="d-flex align-items-center text-body text-decoration-none">
                  <i class="icon-base ri ri-send-plane-line me-2 text-info"></i>
                  <span class="align-middle">Sent</span>
                </a>
                <span class="badge bg-label-secondary rounded-pill">{{ $counts['sent'] }}</span>
              </li>
              <li
                class="email-folder-item {{ strtolower($folder) === 'starred' ? 'active' : '' }} d-flex justify-content-between align-items-center mb-1 px-4 py-2">
                <a href="{{ route('crm.email.index', ['folder' => 'starred']) }}"
                  class="d-flex align-items-center text-body text-decoration-none">
                  <i class="icon-base ri ri-star-line me-2 text-warning"></i>
                  <span class="align-middle">Starred</span>
                </a>
                <span class="badge bg-label-secondary rounded-pill">{{ $counts['starred'] }}</span>
              </li>
              <li
                class="email-folder-item {{ strtolower($folder) === 'trash' ? 'active' : '' }} d-flex justify-content-between align-items-center mb-1 px-4 py-2">
                <a href="{{ route('crm.email.index', ['folder' => 'trash']) }}"
                  class="d-flex align-items-center text-body text-decoration-none">
                  <i class="icon-base ri ri-delete-bin-7-line me-2 text-muted"></i>
                  <span class="align-middle">Trash</span>
                </a>
                <span class="badge bg-label-secondary rounded-pill">{{ $counts['trash'] }}</span>
              </li>
            </ul>
          </div>
        </div>

        <!-- Emails List / Detail Reading Container -->
        <div class="col-12 col-lg-9 d-flex flex-column bg-white position-relative overflow-hidden">
          <div class="card shadow-none border-0 rounded-0 flex-grow-1 d-flex flex-column">

            <!-- Search Header -->
            <div class="card-body emails-list-header p-3 py-2 border-bottom flex-grow-0">
              <form action="{{ route('crm.email.index') }}" method="GET" class="d-flex align-items-center gap-2">
                <input type="hidden" name="folder" value="{{ $folder }}">
                <div class="input-group input-group-merge shadow-none flex-grow-1">
                  <span class="input-group-text border-0 ps-2" id="email-search-icon">
                    <i class="icon-base ri ri-search-line icon-20px text-muted"></i>
                  </span>
                  <input type="text" name="q" value="{{ $search }}" class="form-control border-0 py-1"
                    placeholder="Search subject, sender, or email text..." aria-label="Search mail" />
                </div>
                @if(!empty($search))
                  <a href="{{ route('crm.email.index', ['folder' => $folder]) }}"
                    class="btn btn-sm btn-icon btn-text-secondary rounded-circle" title="Clear Search">
                    <i class="ri-close-line"></i>
                  </a>
                @endif
                <button type="submit" class="btn btn-sm btn-primary">Search</button>
              </form>
            </div>

            <!-- Email List Items -->
            <div class="email-list-scroll flex-grow-1">
              @if(!$account)
                <div class="text-center p-5 text-muted">
                  <i class="ri-mail-unread-line icon-48px text-secondary d-block mb-3"></i>
                  <h5 class="fw-semibold">No IMAP Email Account Connected</h5>
                  <p class="mb-3 text-muted">Connect your Gmail, Yahoo, Outlook, or cPanel Webmail via IMAP to sync
                    messages.</p>
                  <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal"
                    data-bs-target="#modalConnectImap">
                    <i class="ri-add-line me-1"></i> Connect IMAP Account Now
                  </button>
                </div>
              @elseif($messages->isEmpty())
                <div class="text-center p-5 text-muted">
                  <i class="ri-mail-open-line icon-48px text-secondary d-block mb-3"></i>
                  <h5 class="fw-semibold">No emails found</h5>
                  <p class="mb-3 text-muted">No messages matched your current folder/filter criteria.</p>
                  <form action="{{ route('crm.email.sync') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-primary">
                      <i class="ri-refresh-line me-1"></i> Trigger Sync Now
                    </button>
                  </form>
                </div>
              @else
                <ul class="list-unstyled m-0">
                  @foreach($messages as $msg)
                    @php
                      $isUnread = !$msg->is_read;
                      $initials = strtoupper(substr($msg->sender_name ?: $msg->sender, 0, 2));
                      $dateFormatted = $msg->message_date ? ($msg->message_date->isToday() ? $msg->message_date->format('h:i A') : $msg->message_date->format('d M Y')) : '';
                      $hasAttachments = $msg->attachments->isNotEmpty();
                    @endphp
                    <li id="email-item-{{ $msg->id }}"
                      class="email-list-item {{ $isUnread ? 'unread' : 'email-marked-read' }} d-flex align-items-center p-3 border-bottom cursor-pointer"
                      onclick="openMessageModal({{ $msg->id }})">
                      <div class="d-flex align-items-center w-100 overflow-hidden">
                        <div class="avatar avatar-sm flex-shrink-0 me-3">
                          <span
                            class="avatar-initial rounded-circle {{ $isUnread ? 'bg-primary' : 'bg-label-secondary' }} text-white font-weight-bold"
                            style="font-size: 0.8rem;">
                            {{ $initials }}
                          </span>
                        </div>

                        <div class="email-list-item-content overflow-hidden flex-grow-1 me-2" style="min-width: 0;">
                          <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="email-list-item-username text-truncate fw-semibold" style="font-size: 0.92rem;">
                              {{ $msg->sender_name ?: $msg->sender }}
                            </span>
                            <small class="email-list-item-time text-muted flex-shrink-0 ms-2" style="font-size: 0.78rem;">
                              {{ $dateFormatted }}
                            </small>
                          </div>
                          <div class="text-truncate text-secondary" style="font-size: 0.85rem;">
                            <strong class="text-dark">{{ $msg->subject }}</strong>
                            <span class="text-muted ms-1">&ndash; {{ $msg->snippet }}</span>
                          </div>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
                          @if($hasAttachments)
                            <i class="icon-base ri ri-attachment-2 icon-18px text-muted" title="Has Attachment"></i>
                          @endif
                          @if($isUnread)
                            <span class="badge bg-primary rounded-pill p-1"></span>
                          @endif
                        </div>
                      </div>
                    </li>
                  @endforeach
                </ul>

                <!-- Pagination Links -->
                <div class="px-3 py-2 border-top">
                  {{ $messages->links('pagination::bootstrap-5') }}
                </div>
              @endif
            </div>

          </div>

          <!-- Sliding Email Reading Pane (Right-to-Left Animation, NO Page Reload) -->
          <div id="emailReadingPane" class="email-reading-pane">
            <div
              class="card-header border-bottom p-3 d-flex align-items-center justify-content-between flex-grow-0 bg-light">
              <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="closeReadingPane()">
                  <i class="ri-arrow-left-line me-1"></i> Back to {{ ucfirst($folder) }}
                </button>
              </div>
              <small class="text-muted" id="paneDate"></small>
            </div>

            <div class="card-body p-4 flex-grow-1 email-list-scroll">
              <div id="paneSpinner" class="text-center py-5 text-muted">
                <div class="spinner-border text-primary me-2" role="status"></div>
                <span>Loading email content...</span>
              </div>

              <div id="paneBody" class="d-none">
                <h4 class="fw-bold mb-3 text-dark" id="paneSubject"></h4>

                <div class="p-3 bg-light rounded border mb-3">
                  <div class="row g-2 small">
                    <div class="col-sm-6">
                      <strong>From:</strong> <span id="paneFrom"></span>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                      <strong>Date:</strong> <span id="paneMetaDate"></span>
                    </div>
                    <div class="col-12">
                      <strong>To:</strong> <span id="paneTo"></span>
                    </div>
                  </div>
                </div>

                <div id="paneAttWrapper" class="mb-4 d-none">
                  <h6 class="fw-bold mb-2"><i class="ri-attachment-line me-1"></i> Attachments (<span
                      id="paneAttCount">0</span>)</h6>
                  <div id="paneAttList" class="d-flex flex-wrap gap-2"></div>
                </div>

                <hr class="my-3">

                <div class="email-body-content">
                  <iframe id="paneFrame" class="email-body-frame" sandbox="allow-same-origin allow-popups"></iframe>
                  <div id="paneTextFallback" class="p-3 bg-light rounded font-monospace small d-none"
                    style="white-space: pre-wrap;"></div>
                </div>
              </div>
            </div>
          </div>

        </div>

      </div>
    </div>
  </div>

  <!-- Modal: Connect / Edit IMAP Account -->
  <div class="modal fade" id="modalConnectImap" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold"><i class="ri-mail-settings-line me-2 text-primary"></i> Connect IMAP Email
            Account</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="{{ route('crm.email.connect') }}" method="POST" id="formConnectImap">
          @csrf
          <div class="modal-body p-4">

            <!-- Preset Quick Fill Buttons -->
            <div class="mb-3 p-3 bg-light rounded border">
              <label class="form-label fw-bold small text-uppercase mb-2 text-muted">Quick Provider Presets:</label>
              <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-danger preset-btn" onclick="applyPreset('gmail')">
                  <i class="ri-google-fill me-1"></i> Gmail (imap.gmail.com)
                </button>
                <button type="button" class="btn btn-outline-info preset-btn" onclick="applyPreset('outlook')">
                  <i class="ri-mail-line me-1"></i> Outlook (outlook.office365.com)
                </button>
                <button type="button" class="btn btn-outline-secondary preset-btn" onclick="applyPreset('yahoo')">
                  <i class="ri-yahoo-line me-1"></i> Yahoo (imap.mail.yahoo.com)
                </button>
                <button type="button" class="btn btn-outline-success preset-btn" onclick="applyPreset('hostinger')">
                  <i class="ri-global-line me-1"></i> Hostinger Webmail
                </button>
              </div>
              <small class="text-muted d-block mt-2" style="font-size: 0.78rem;">
                * Note for Gmail / Yahoo / Outlook: Generate and enter an <strong>App Password</strong> from your email
                provider settings.
              </small>
            </div>

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Account Label Name</label>
                <input type="text" name="account_name" class="form-control" placeholder="e.g. Work Email"
                  value="{{ old('account_name', $account->account_name ?? '') }}" required>
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold">Email Address</label>
                <input type="email" name="email" id="inputEmail" class="form-control" placeholder="user@example.com"
                  value="{{ old('email', $account->email ?? '') }}" required>
              </div>

              <div class="col-md-5">
                <label class="form-label fw-semibold">IMAP Server Host</label>
                <input type="text" name="imap_host" id="inputImapHost" class="form-control" placeholder="imap.example.com"
                  value="{{ old('imap_host', $account->imap_host ?? '') }}" required>
              </div>

              <div class="col-md-3">
                <label class="form-label fw-semibold">IMAP Port</label>
                <input type="number" name="imap_port" id="inputImapPort" class="form-control" placeholder="993"
                  value="{{ old('imap_port', $account->imap_port ?? 993) }}" required>
              </div>

              <div class="col-md-4">
                <label class="form-label fw-semibold">Encryption</label>
                <select name="imap_encryption" id="inputImapEnc" class="form-select">
                  <option value="ssl" {{ (old('imap_encryption', $account->imap_encryption ?? 'ssl') === 'ssl') ? 'selected' : '' }}>SSL (Default 993)</option>
                  <option value="tls" {{ (old('imap_encryption', $account->imap_encryption ?? '') === 'tls') ? 'selected' : '' }}>TLS (Port 143)</option>
                  <option value="none" {{ (old('imap_encryption', $account->imap_encryption ?? '') === 'none') ? 'selected' : '' }}>None</option>
                </select>
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold">IMAP Username</label>
                <input type="text" name="imap_username" id="inputImapUser" class="form-control"
                  placeholder="user@example.com" value="{{ old('imap_username', $account->imap_username ?? '') }}"
                  required>
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold">Password / App Password</label>
                <input type="password" name="imap_password" id="inputImapPass" class="form-control"
                  placeholder="••••••••••••••••" required>
              </div>
            </div>

            <!-- Test Connection Result Alert -->
            <div id="testResultBox" class="mt-3 d-none"></div>

          </div>
          <div class="modal-footer border-top d-flex justify-content-between">
            <button type="button" class="btn btn-outline-info" id="btnTestConn" onclick="testImapConnection()">
              <i class="ri-flashlight-line me-1"></i> Test Connection
            </button>
            <div>
              <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i> Save & Connect
                Account</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>



  <!-- Modal: Disconnect IMAP Confirmation -->
  <div class="modal fade" id="modalDisconnectImap" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-bottom">
          <h5 class="modal-title text-danger fw-bold"><i class="ri-logout-circle-r-line me-2"></i> Disconnect IMAP Account
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p class="mb-1">Are you sure you want to disconnect <strong>{{ $account->email ?? '' }}</strong>?</p>
          <small class="text-muted">This will remove saved credentials and synchronized email records from your CRM
            database.</small>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <form action="{{ route('crm.email.disconnect') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-danger">Confirm Disconnect</button>
          </form>
        </div>
      </div>
    </div>
    <!-- Dummy container for theme JS compatibility -->
    <div id="app-email-view" class="d-none"></div>

    <script>
      function applyPreset(provider) {
        const email = document.getElementById('inputEmail').value.trim();
        if (email && !document.getElementById('inputImapUser').value) {
          document.getElementById('inputImapUser').value = email;
        }

        if (provider === 'gmail') {
          document.getElementById('inputImapHost').value = 'imap.gmail.com';
          document.getElementById('inputImapPort').value = 993;
          document.getElementById('inputImapEnc').value = 'ssl';
        } else if (provider === 'outlook') {
          document.getElementById('inputImapHost').value = 'outlook.office365.com';
          document.getElementById('inputImapPort').value = 993;
          document.getElementById('inputImapEnc').value = 'ssl';
        } else if (provider === 'yahoo') {
          document.getElementById('inputImapHost').value = 'imap.mail.yahoo.com';
          document.getElementById('inputImapPort').value = 993;
          document.getElementById('inputImapEnc').value = 'ssl';
        } else if (provider === 'hostinger') {
          document.getElementById('inputImapHost').value = 'imap.hostinger.com';
          document.getElementById('inputImapPort').value = 993;
          document.getElementById('inputImapEnc').value = 'ssl';
        }
      }

      function testImapConnection() {
        const btn = document.getElementById('btnTestConn');
        const resultBox = document.getElementById('testResultBox');

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Testing...';
        resultBox.className = 'mt-3 d-none';

        const payload = {
          _token: "{{ csrf_token() }}",
          imap_host: document.getElementById('inputImapHost').value,
          imap_port: document.getElementById('inputImapPort').value,
          imap_encryption: document.getElementById('inputImapEnc').value,
          imap_username: document.getElementById('inputImapUser').value || document.getElementById('inputEmail').value,
          imap_password: document.getElementById('inputImapPass').value,
        };

        fetch("{{ route('crm.email.test') }}", {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify(payload)
        })
          .then(res => res.json())
          .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="ri-flashlight-line me-1"></i> Test Connection';
            resultBox.classList.remove('d-none');

            if (data.success) {
              resultBox.className = 'mt-3 alert alert-success p-2 small';
              resultBox.innerHTML = `<i class="ri-checkbox-circle-fill me-1"></i> ${data.message || 'IMAP Connection Successful!'}`;
            } else {
              resultBox.className = 'mt-3 alert alert-danger p-2 small';
              resultBox.innerHTML = `<i class="ri-error-warning-fill me-1"></i> ${data.error || 'Connection Failed.'}`;
            }
          })
          .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="ri-flashlight-line me-1"></i> Test Connection';
            resultBox.classList.remove('d-none');
            resultBox.className = 'mt-3 alert alert-danger p-2 small';
            resultBox.innerHTML = `<i class="ri-error-warning-fill me-1"></i> Connection Request Error: ${err}`;
          });
      }

      function openMessageModal(messageId) {
        const pane = document.getElementById('emailReadingPane');
        const spinner = document.getElementById('paneSpinner');
        const body = document.getElementById('paneBody');

        if (!pane) return;

        spinner.classList.remove('d-none');
        body.classList.add('d-none');
        pane.classList.add('show');

        fetch("{{ url('dashboard/crm/email/message') }}/" + messageId)
          .then(res => res.json())
          .then(data => {
            if (data.status === 'success' && data.message) {
              const msg = data.message;

              // Live AJAX update for unread counter badge in sidebar
              if (typeof data.unread_count !== 'undefined') {
                const badge = document.getElementById('unreadCountBadge');
                if (badge) {
                  if (data.unread_count > 0) {
                    badge.textContent = data.unread_count;
                    badge.className = 'badge bg-danger rounded-pill';
                  } else {
                    badge.textContent = '0';
                    badge.className = 'badge bg-label-secondary rounded-pill';
                  }
                }
              }

              // Live AJAX update for clicked email list item (mark as read UI)
              const listItem = document.getElementById('email-item-' + messageId);
              if (listItem) {
                listItem.classList.remove('unread');
                listItem.classList.add('email-marked-read');

                const avatarSpan = listItem.querySelector('.avatar-initial');
                if (avatarSpan) {
                  avatarSpan.classList.remove('bg-primary');
                  avatarSpan.classList.add('bg-label-secondary');
                }

                const unreadDot = listItem.querySelector('.badge.bg-primary.rounded-pill');
                if (unreadDot) {
                  unreadDot.remove();
                }
              }

              document.getElementById('paneSubject').innerText = msg.subject || '(No Subject)';
              document.getElementById('paneFrom').innerText = (msg.sender_name ? `${msg.sender_name} <${msg.sender}>` : msg.sender);
              document.getElementById('paneTo').innerText = msg.recipients || 'N/A';
              document.getElementById('paneDate').innerText = msg.message_date ? new Date(msg.message_date).toLocaleString() : '';
              document.getElementById('paneMetaDate').innerText = msg.message_date ? new Date(msg.message_date).toLocaleString() : 'N/A';

              // Attachments
              const attWrapper = document.getElementById('paneAttWrapper');
              const attList = document.getElementById('paneAttList');
              attList.innerHTML = '';

              if (msg.attachments && msg.attachments.length > 0) {
                document.getElementById('paneAttCount').innerText = msg.attachments.length;
                attWrapper.classList.remove('d-none');

                msg.attachments.forEach(att => {
                  const chip = document.createElement('a');
                  chip.className = 'attachment-chip d-inline-flex align-items-center gap-2 text-dark text-decoration-none shadow-sm';
                  chip.href = "{{ url('dashboard/crm/email/attachment') }}/" + att.id + "/download";
                  chip.target = "_blank";
                  chip.innerHTML = `<i class="ri-file-line text-primary"></i> <span>${att.filename}</span> <small class="text-muted">(${Math.round(att.size / 1024)} KB)</small> <i class="ri-download-2-line text-secondary ms-1"></i>`;
                  attList.appendChild(chip);
                });
              } else {
                attWrapper.classList.add('d-none');
              }

              // Frame / Text
              const iframe = document.getElementById('paneFrame');
              const textFallback = document.getElementById('paneTextFallback');

              if (data.sanitized_body_html && data.sanitized_body_html.trim().length > 0) {
                iframe.classList.remove('d-none');
                textFallback.classList.add('d-none');

                const doc = iframe.contentWindow.document;
                doc.open();
                doc.write(`
                <!DOCTYPE html>
                <html>
                  <head>
                    <style>
                      body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-size: 14px; color: #333; line-height: 1.5; padding: 15px; margin: 0; background: #ffffff; }
                      img { max-width: 100%; height: auto; }
                      table { max-width: 100% !important; }
                    </style>
                  </head>
                  <body>${data.sanitized_body_html}</body>
                </html>
              `);
                doc.close();

                setTimeout(() => {
                  try {
                    const h = Math.max(doc.body.scrollHeight || 0, doc.documentElement.scrollHeight || 0, 400);
                    iframe.style.height = (h + 40) + 'px';
                  } catch (e) { }
                }, 120);
              } else {
                iframe.classList.add('d-none');
                textFallback.classList.remove('d-none');
                textFallback.innerText = msg.body_text || msg.snippet || 'No message body content available.';
              }

              spinner.classList.add('d-none');
              body.classList.remove('d-none');
            }
          })
          .catch(err => {
            console.error('Error opening email:', err);
            spinner.innerHTML = '<span class="text-danger"><i class="ri-error-warning-line me-1"></i> Error loading email content.</span>';
          });
      }

      function closeReadingPane() {
        const pane = document.getElementById('emailReadingPane');
        if (pane) {
          pane.classList.remove('show');
        }
      }
    </script>
@endsection