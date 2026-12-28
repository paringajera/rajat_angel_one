@php
$configData = Helper::appClasses();
@endphp
@extends('layouts/layoutMaster')

@section('title', 'Client Profile - ' . ($client->client_name ?? $client->client_code))

@section('vendor-style')
  @vite(['resources/assets/vendor/scss/pages/page-profile.scss'])
@endsection

@section('content')
<!-- Header Card -->
<div class="row">
  <div class="col-12">
    <div class="card mb-6 shadow-sm">
      <div class="user-profile-header-banner">
        <img src="{{ asset('assets/img/pages/profile-banner.png') }}" alt="Banner image" class="rounded-top w-100" style="max-height: 180px; object-fit: cover;" />
      </div>
      <div class="user-profile-header d-flex flex-column flex-sm-row text-sm-start text-center mb-4">
        <div class="flex-shrink-0 mt-n5 mx-sm-0 mx-auto ms-sm-5">
          <div class="avatar avatar-xl rounded-4 border border-4 border-white shadow-sm bg-primary text-white d-flex align-items-center justify-content-center" style="width: 100px; height: 100px; font-size: 2.5rem; font-weight: bold;">
            {{ strtoupper(substr($client->client_name ?? $client->client_code, 0, 1)) }}
          </div>
        </div>
        <div class="flex-grow-1 mt-3 mt-sm-8 px-4">
          <div class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start flex-md-row flex-column gap-4">
            <div class="user-profile-info">
              <div class="d-flex align-items-center gap-2 mb-1 justify-content-sm-start justify-content-center">
                <h4 class="mb-0 fw-bold">{{ $client->client_name ?? 'N/A' }}</h4>
                <span class="badge bg-dark font-monospace fs-6 px-3 py-1">
                  <i class="ri-lock-line me-1 text-warning"></i>{{ $client->client_code }}
                </span>
              </div>
              <ul class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-3 text-muted small">
                <li class="list-inline-item">
                  <i class="ri-shield-user-line me-1 text-primary"></i>
                  Status: 
                  @if(strtolower((string)$client->status) === 'active' || strtolower((string)$client->status) === 'a')
                    <span class="badge bg-label-success">Active</span>
                  @elseif(strtolower((string)$client->status) === 'deactive' || strtolower((string)$client->status) === 'inactive')
                    <span class="badge bg-label-danger">Inactive</span>
                  @else
                    <span class="badge bg-label-info">{{ $client->status ?? 'Active' }}</span>
                  @endif
                </li>
                @if($client->mobile)
                <li class="list-inline-item">
                  <i class="ri-phone-line me-1 text-success"></i> Mobile: 
                  <a href="https://wa.me/91{{ preg_replace('/[^\d]/', '', $client->mobile) }}" target="_blank" class="badge bg-label-success text-success font-monospace me-1 text-decoration-none">
                    <i class="ri-whatsapp-line me-1"></i>{{ $client->mobile }}
                  </a>
                  <a href="tel:{{ $client->mobile }}" class="badge bg-label-secondary text-secondary text-decoration-none">
                    <i class="ri-phone-line"></i> Call
                  </a>
                </li>
                @endif
                <li class="list-inline-item">
                  <i class="ri-bank-card-line me-1 text-info"></i> Account: <strong>{{ $client->account_type ?? 'Individual' }}</strong>
                </li>
                <li class="list-inline-item">
                  <i class="ri-calendar-line me-1 text-secondary"></i> Created: 
                  <strong>{{ $client->client_code_generation_date ? date('d M Y', strtotime($client->client_code_generation_date)) : 'N/A' }}</strong>
                </li>
                <li class="list-inline-item">
                  <i class="ri-whatsapp-fill me-1 text-success"></i> Welcome WhatsApp: 
                  @if($client->welcome_whatsapp_sent_at)
                    <span class="badge bg-label-success" id="welcomeStatusBadge" title="Sent at {{ $client->welcome_whatsapp_sent_at->format('d M Y, h:i A') }}">
                      <i class="ri-checkbox-circle-fill me-1"></i>Sent ({{ $client->welcome_whatsapp_sent_at->format('d M Y') }})
                    </span>
                  @else
                    <span class="badge bg-label-secondary" id="welcomeStatusBadge">Not Sent</span>
                  @endif
                </li>
              </ul>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <a href="{{ route('angel.clients.profile-pdf', ['id' => $client->id, 'print' => 1]) }}" target="_blank" class="btn btn-primary">
                <i class="ri-file-pdf-line me-1"></i> Download PDF
              </a>
              @if($client->mobile)
              <button type="button" class="btn btn-success" id="btnSendWelcomeWa" onclick="sendWelcomeWhatsApp('{{ $client->id }}')">
                <i class="ri-whatsapp-line me-1" id="iconSendWelcomeWa"></i>
                <span id="textSendWelcomeWa">{{ $client->welcome_whatsapp_sent_at ? 'Resend Welcome WhatsApp' : 'Send Welcome WhatsApp' }}</span>
              </button>
              @endif
              <a href="{{ route('angel.clients') }}" class="btn btn-outline-secondary">
                <i class="ri-arrow-left-line me-1"></i> Back to Clients List
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Success / Error Feedback Alert -->
@php
  $isFollowupTab = session('active_tab') === 'followup-note'
    || request()->get('tab') === 'followup-note'
    || $errors->hasAny(['entry_type', 'title', 'note', 'followup_date', 'followup_time', 'next_followup_date', 'status']);
@endphp

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
  <i class="ri-checkbox-circle-fill me-2 fs-4"></i>
  <div>{{ session('success') }}</div>
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
  <div class="d-flex align-items-center mb-1">
    <i class="ri-error-warning-fill me-2 fs-4"></i>
    <strong>Please fix the following errors:</strong>
  </div>
  <ul class="mb-0 ps-4">
    @foreach($errors->all() as $error)
      <li>{{ $error }}</li>
    @endforeach
  </ul>
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- Nav Tabs -->
<div class="row mb-4">
  <div class="col-12">
    <ul class="nav nav-pills flex-column flex-sm-row row-gap-2" id="clientTabs" role="tablist">
      <li class="nav-item">
        <button class="nav-link {{ !$isFollowupTab ? 'active' : '' }}" id="profile-tab" data-bs-toggle="tab" data-bs-target="#tab-profile" type="button" role="tab">
          <i class="ri-user-3-line me-1"></i> Profile & Edit Form
        </button>
      </li>
      <li class="nav-item">
        <button class="nav-link" id="holdings-tab" data-bs-toggle="tab" data-bs-target="#tab-holdings" type="button" role="tab">
          <i class="ri-stock-line me-1"></i> Stock DP Holdings ({{ count($dpHoldings) }})
        </button>
      </li>
      <li class="nav-item">
        <button class="nav-link" id="mf-tab" data-bs-toggle="tab" data-bs-target="#tab-mf" type="button" role="tab">
          <i class="ri-pie-chart-line me-1"></i> Mutual Fund Holdings ({{ count($mfHoldings) }})
        </button>
      </li>
      <li class="nav-item">
        <button class="nav-link" id="revenue-tab" data-bs-toggle="tab" data-bs-target="#tab-revenue" type="button" role="tab">
          <i class="ri-money-rupee-circle-line me-1"></i> Revenue Drilldown ({{ count($revenues) }})
        </button>
      </li>
      <li class="nav-item">
        <button class="nav-link {{ $clientProfile ? 'text-success' : '' }}" id="questionnaire-tab" data-bs-toggle="tab" data-bs-target="#tab-questionnaire" type="button" role="tab">
          <i class="ri-survey-line me-1"></i> Client Questionnaire
          @if($clientProfile)
            <span class="badge bg-label-success ms-1" style="font-size:0.65rem;">Filled</span>
          @else
            <span class="badge bg-label-warning ms-1" style="font-size:0.65rem;">Pending</span>
          @endif
        </button>
      </li>
      <li class="nav-item">
        <button class="nav-link {{ $isFollowupTab ? 'active' : '' }}" id="followup-note-tab" data-bs-toggle="tab" data-bs-target="#tab-followup-note" type="button" role="tab">
          <i class="icon-base ri ri-sticky-note-line me-1"></i> Followup / Note ({{ count($followups) }})
        </button>
      </li>
      @if($mtf)
      <li class="nav-item">
        <button class="nav-link" id="mtf-tab" data-bs-toggle="tab" data-bs-target="#tab-mtf" type="button" role="tab">
          <i class="ri-line-chart-line me-1 text-warning"></i> MTF Account
        </button>
      </li>
      @endif
    </ul>
  </div>
</div>

<!-- Tab Contents -->
<div class="tab-content p-0">
  <!-- TAB 1: PROFILE & EDIT FORM -->
  <div class="tab-pane fade {{ !$isFollowupTab ? 'show active' : '' }}" id="tab-profile" role="tabpanel">
    <div class="row g-4">
      <!-- Left Sidebar Information Card -->
      <div class="col-xl-4 col-lg-5">
        <!-- Client Profile Details -->
        <div class="card mb-4 shadow-sm">
          <div class="card-body">
            <small class="card-text text-uppercase text-muted fw-bold">Overview</small>
            <ul class="list-unstyled my-3">
              <li class="d-flex align-items-center mb-3">
                <i class="ri-key-2-line me-2 fs-5 text-primary"></i>
                <span class="fw-medium me-2">Client Code:</span>
                <span class="badge bg-dark font-monospace">{{ $client->client_code }}</span>
                <span class="ms-auto badge bg-label-warning text-dark"><i class="ri-lock-line me-1"></i>Locked</span>
              </li>
              <li class="d-flex align-items-center mb-3">
                <i class="ri-user-line me-2 fs-5 text-primary"></i>
                <span class="fw-medium me-2">Full Name:</span>
                <span class="text-dark fw-bold">{{ $client->client_name ?? 'N/A' }}</span>
              </li>
              <li class="d-flex align-items-center mb-3">
                <i class="ri-phone-line me-2 fs-5 text-success"></i>
                <span class="fw-medium me-2">Mobile Number:</span>
                @if($client->mobile)
                  <a href="https://wa.me/91{{ preg_replace('/[^\d]/', '', $client->mobile) }}" target="_blank" class="fw-bold text-success font-monospace text-decoration-none">
                    <i class="ri-whatsapp-line me-1"></i>{{ $client->mobile }}
                  </a>
                @else
                  <span class="text-muted">N/A</span>
                @endif
              </li>
              <li class="d-flex align-items-center mb-3">
                <i class="ri-checkbox-circle-line me-2 fs-5 text-primary"></i>
                <span class="fw-medium me-2">Status:</span>
                <span>{{ $client->status ?? 'Active' }}</span>
              </li>
              <li class="d-flex align-items-center mb-3">
                <i class="ri-id-card-line me-2 fs-5 text-primary"></i>
                <span class="fw-medium me-2">Account Type:</span>
                <span>{{ $client->account_type ?? 'Individual' }}</span>
              </li>
              <li class="d-flex align-items-center mb-3">
                <i class="ri-fingerprint-line me-2 fs-5 text-primary"></i>
                <span class="fw-medium me-2">PAN/Aadhaar:</span>
                <span>{{ $client->pan_aadhaar_seeded ?? 'N/A' }}</span>
              </li>
              <li class="d-flex align-items-center mb-3">
                <i class="ri-user-follow-line me-2 fs-5 text-primary"></i>
                <span class="fw-medium me-2">Nominee Added:</span>
                <span>{{ $client->nominee_added ?? 'N/A' }}</span>
              </li>
            </ul>

            <hr class="my-4">

            <small class="card-text text-uppercase text-muted fw-bold">Portfolio Summary</small>
            <div class="p-3 bg-light rounded my-3 border">
              <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Total AUM:</span>
                <span class="fw-bold text-success">₹{{ number_format($client->equity_aum + $client->mf_aum, 2) }}</span>
              </div>
              <div class="d-flex justify-content-between mb-2 small">
                <span class="text-muted">Equity AUM:</span>
                <span class="fw-semibold">₹{{ number_format($client->equity_aum, 2) }}</span>
              </div>
              <div class="d-flex justify-content-between mb-2 small">
                <span class="text-muted">MF AUM:</span>
                <span class="fw-semibold">₹{{ number_format($client->mf_aum, 2) }}</span>
              </div>
              <div class="d-flex justify-content-between mb-2 small">
                <span class="text-muted">Ledger Balance:</span>
                <span class="fw-semibold">₹{{ number_format($client->ledger_balance, 2) }}</span>
              </div>
              <div class="d-flex justify-content-between small">
                <span class="text-muted">Accrual Charges:</span>
                <span class="fw-semibold text-danger">₹{{ number_format($client->accrual_charges, 2) }}</span>
              </div>
            </div>

            <hr class="my-4">

            <small class="card-text text-uppercase text-muted fw-bold">Trading Mandates</small>
            <ul class="list-unstyled my-3 small">
              <li class="d-flex justify-content-between mb-2">
                <span class="text-muted">Exchange:</span> <strong>{{ $client->exchange ?? 'NSE/BSE' }}</strong>
              </li>
              <li class="d-flex justify-content-between mb-2">
                <span class="text-muted">Segment:</span> <strong>{{ $client->segment ?? 'NSE_FO' }}</strong>
              </li>
              <li class="d-flex justify-content-between mb-2">
                <span class="text-muted">Intraday:</span> <strong>{{ $client->intraday ?? 'N/A' }}</strong>
              </li>
              <li class="d-flex justify-content-between mb-2">
                <span class="text-muted">New POA:</span> <strong>{{ $client->new_poa ?? 'N/A' }}</strong>
              </li>
              <li class="d-flex justify-content-between mb-2">
                <span class="text-muted">DDPI Status:</span> <strong>{{ $client->ddpi_status ?? 'N/A' }}</strong>
              </li>
              <li class="d-flex justify-content-between">
                <span class="text-muted">AMC Scheme:</span> <strong>{{ $client->amc_scheme ?? 'N/A' }}</strong>
              </li>
            </ul>

          </div>
        </div>
      </div>

      <!-- Right Main Form: Edit Client Profile -->
      <div class="col-xl-8 col-lg-7">
        <div class="card shadow-sm">
          <div class="card-header border-bottom bg-light">
            <h5 class="card-title mb-0 d-flex align-items-center">
              <i class="ri-edit-box-line me-2 text-primary"></i> Edit Client Profile Information
            </h5>
          </div>
          <div class="card-body pt-4">
            <form action="{{ route('angel.clients.update', $client->id) }}" method="POST">
              @csrf

              <!-- Demographics Section -->
              <h6 class="fw-bold text-primary mb-3"><i class="ri-user-line me-1"></i> Demographics & Status</h6>
              <div class="row g-3 mb-4">
                <div class="col-md-6">
                  <label for="client_code" class="form-label fw-bold text-muted">
                    Client Code <span class="badge bg-label-warning ms-1"><i class="ri-lock-line"></i> Uneditable</span>
                  </label>
                  <div class="input-group">
                    <span class="input-group-text bg-light"><i class="ri-lock-line text-muted"></i></span>
                    <input type="text" id="client_code" class="form-control bg-light font-monospace fw-bold text-dark" value="{{ $client->client_code }}" readonly disabled>
                  </div>
                  <div class="form-text">Client Code cannot be updated.</div>
                </div>
                <div class="col-md-6">
                  <label for="client_name" class="form-label fw-bold">Client Full Name</label>
                  <input type="text" name="client_name" id="client_name" class="form-control" value="{{ old('client_name', $client->client_name) }}">
                </div>
                <div class="col-md-4">
                  <label for="mobile" class="form-label fw-bold">Mobile Number</label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="ri-phone-line text-success"></i></span>
                    <input type="text" name="mobile" id="mobile" class="form-control font-monospace" value="{{ old('mobile', $client->mobile) }}" placeholder="e.g. 9876543210">
                  </div>
                </div>
                <div class="col-md-4">
                  <label for="status" class="form-label fw-bold">Account Status</label>
                  <select name="status" id="status" class="form-select">
                    <option value="Active" {{ strtolower((string)$client->status) === 'active' || strtolower((string)$client->status) === 'a' ? 'selected' : '' }}>Active</option>
                    <option value="Inactive" {{ strtolower((string)$client->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="Deactive" {{ strtolower((string)$client->status) === 'deactive' ? 'selected' : '' }}>Deactive</option>
                    <option value="Suspended" {{ strtolower((string)$client->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                  </select>
                </div>
                <div class="col-md-4">
                  <label for="account_type" class="form-label fw-bold">Account Type</label>
                  <input type="text" name="account_type" id="account_type" class="form-control" value="{{ old('account_type', $client->account_type) }}" placeholder="e.g. Individual, HNI">
                </div>
                <div class="col-md-4">
                  <label for="pan_aadhaar_seeded" class="form-label fw-bold">PAN/Aadhaar Seeded</label>
                  <select name="pan_aadhaar_seeded" id="pan_aadhaar_seeded" class="form-select">
                    <option value="Yes" {{ strtolower((string)$client->pan_aadhaar_seeded) === 'yes' || strtolower((string)$client->pan_aadhaar_seeded) === 'y' ? 'selected' : '' }}>Yes / Seeded</option>
                    <option value="No" {{ strtolower((string)$client->pan_aadhaar_seeded) === 'no' || strtolower((string)$client->pan_aadhaar_seeded) === 'n' ? 'selected' : '' }}>No / Unseeded</option>
                    <option value="N/A" {{ !$client->pan_aadhaar_seeded || strtolower((string)$client->pan_aadhaar_seeded) === 'n/a' ? 'selected' : '' }}>N/A</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label for="nominee_added" class="form-label fw-bold">Nominee Added</label>
                  <select name="nominee_added" id="nominee_added" class="form-select">
                    <option value="Yes" {{ strtolower((string)$client->nominee_added) === 'yes' || strtolower((string)$client->nominee_added) === 'y' ? 'selected' : '' }}>Yes</option>
                    <option value="No" {{ strtolower((string)$client->nominee_added) === 'no' || strtolower((string)$client->nominee_added) === 'n' ? 'selected' : '' }}>No</option>
                    <option value="N/A" {{ !$client->nominee_added || strtolower((string)$client->nominee_added) === 'n/a' ? 'selected' : '' }}>N/A</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label for="subscriptions" class="form-label fw-bold">Subscriptions</label>
                  <input type="text" name="subscriptions" id="subscriptions" class="form-control" value="{{ old('subscriptions', $client->subscriptions) }}">
                </div>
              </div>

              <hr class="my-4">

              <!-- Financial & AUM Balances -->
              <h6 class="fw-bold text-success mb-3"><i class="ri-money-rupee-circle-line me-1"></i> Portfolio & AUM Balances</h6>
              <div class="row g-3 mb-4">
                <div class="col-md-3">
                  <label for="equity_aum" class="form-label fw-bold">Equity AUM (₹)</label>
                  <input type="number" step="0.01" name="equity_aum" id="equity_aum" class="form-control text-end fw-semibold" value="{{ old('equity_aum', $client->equity_aum) }}">
                </div>
                <div class="col-md-3">
                  <label for="mf_aum" class="form-label fw-bold">Mutual Fund AUM (₹)</label>
                  <input type="number" step="0.01" name="mf_aum" id="mf_aum" class="form-control text-end fw-semibold" value="{{ old('mf_aum', $client->mf_aum) }}">
                </div>
                <div class="col-md-3">
                  <label for="ledger_balance" class="form-label fw-bold">Ledger Balance (₹)</label>
                  <input type="number" step="0.01" name="ledger_balance" id="ledger_balance" class="form-control text-end" value="{{ old('ledger_balance', $client->ledger_balance) }}">
                </div>
                <div class="col-md-3">
                  <label for="accrual_charges" class="form-label fw-bold">Accrual Charges (₹)</label>
                  <input type="number" step="0.01" name="accrual_charges" id="accrual_charges" class="form-control text-end" value="{{ old('accrual_charges', $client->accrual_charges) }}">
                </div>
              </div>

              <hr class="my-4">

              <!-- Exchanges & Segments -->
              <h6 class="fw-bold text-info mb-3"><i class="ri-exchange-box-line me-1"></i> Exchanges, Segments & Mandates</h6>
              <div class="row g-3 mb-4">
                <div class="col-md-4">
                  <label for="exchange" class="form-label fw-bold">Exchange</label>
                  <input type="text" name="exchange" id="exchange" class="form-control" value="{{ old('exchange', $client->exchange) }}" placeholder="e.g. NSE/BSE">
                </div>
                <div class="col-md-4">
                  <label for="segment" class="form-label fw-bold">Segment</label>
                  <input type="text" name="segment" id="segment" class="form-control" value="{{ old('segment', $client->segment) }}" placeholder="e.g. NSE_FO">
                </div>
                <div class="col-md-4">
                  <label for="intraday" class="form-label fw-bold">Intraday Trading</label>
                  <input type="text" name="intraday" id="intraday" class="form-control" value="{{ old('intraday', $client->intraday) }}">
                </div>
                <div class="col-md-4">
                  <label for="new_poa" class="form-label fw-bold">POA / New POA Status</label>
                  <input type="text" name="new_poa" id="new_poa" class="form-control" value="{{ old('new_poa', $client->new_poa) }}">
                </div>
                <div class="col-md-4">
                  <label for="ddpi_status" class="form-label fw-bold">DDPI Status</label>
                  <input type="text" name="ddpi_status" id="ddpi_status" class="form-control" value="{{ old('ddpi_status', $client->ddpi_status) }}">
                </div>
                <div class="col-md-4">
                  <label for="amc_scheme" class="form-label fw-bold">AMC Scheme</label>
                  <input type="text" name="amc_scheme" id="amc_scheme" class="form-control" value="{{ old('amc_scheme', $client->amc_scheme) }}">
                </div>
              </div>

              <hr class="my-4">

              <!-- Dates & Remarks -->
              <h6 class="fw-bold text-secondary mb-3"><i class="ri-calendar-line me-1"></i> Trading Dates & Remarks</h6>
              <div class="row g-3 mb-4">
                <div class="col-md-4">
                  <label for="first_traded_date" class="form-label fw-bold">First Traded Date</label>
                  <input type="date" name="first_traded_date" id="first_traded_date" class="form-control" value="{{ old('first_traded_date', $client->first_traded_date ? date('Y-m-d', strtotime($client->first_traded_date)) : '') }}">
                </div>
                <div class="col-md-4">
                  <label for="last_traded_date" class="form-label fw-bold">Last Traded Date</label>
                  <input type="date" name="last_traded_date" id="last_traded_date" class="form-control" value="{{ old('last_traded_date', $client->last_traded_date ? date('Y-m-d', strtotime($client->last_traded_date)) : '') }}">
                </div>
                <div class="col-md-4">
                  <label for="client_code_generation_date" class="form-label fw-bold">Code Generation Date</label>
                  <input type="datetime-local" name="client_code_generation_date" id="client_code_generation_date" class="form-control" value="{{ old('client_code_generation_date', $client->client_code_generation_date ? date('Y-m-d\TH:i', strtotime($client->client_code_generation_date)) : '') }}">
                </div>
                <div class="col-12">
                  <label for="deactivation_reason" class="form-label fw-bold">Deactivation Reason / Notes</label>
                  <textarea name="deactivation_reason" id="deactivation_reason" class="form-control" rows="3" placeholder="Remarks or reasons for deactivation...">{{ old('deactivation_reason', $client->deactivation_reason) }}</textarea>
                </div>
              </div>

              <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                <a href="{{ route('angel.clients') }}" class="btn btn-label-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">
                  <i class="ri-save-line me-1"></i> Save Profile Changes
                </button>
              </div>

            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 2: STOCK DP HOLDINGS -->
  <div class="tab-pane fade" id="tab-holdings" role="tabpanel">
    <div class="card shadow-sm">
      <div class="card-header border-bottom">
        <h5 class="card-title mb-0"><i class="ri-stock-line me-2 text-primary"></i> Demat Stock Holdings</h5>
      </div>
      <div class="table-responsive text-nowrap">
        <table class="table table-hover align-middle">
          <thead class="table-light">
            <tr>
              <th>Scrip Name</th>
              <th>ISIN</th>
              <th>Depository ID</th>
              <th>Holding Qty</th>
              <th>Free Qty</th>
              <th>Holding Value</th>
            </tr>
          </thead>
          <tbody>
            @forelse($dpHoldings as $dp)
            <tr>
              <td class="fw-bold">{{ $dp->scrip_name ?? 'N/A' }}</td>
              <td><span class="badge bg-label-dark font-monospace">{{ $dp->isin }}</span></td>
              <td>{{ $dp->depository_id ?? 'N/A' }}</td>
              <td class="text-end fw-semibold">{{ number_format($dp->holding_quantity, 2) }}</td>
              <td class="text-end text-success">{{ number_format($dp->free_quantity, 2) }}</td>
              <td class="text-end fw-bold">₹{{ number_format($dp->holding_value, 2) }}</td>
            </tr>
            @empty
            <tr>
              <td colspan="6" class="text-center py-5 text-muted">No stock DP holdings found for this client.</td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TAB 3: MUTUAL FUND HOLDINGS -->
  <div class="tab-pane fade" id="tab-mf" role="tabpanel">
    <div class="card shadow-sm">
      <div class="card-header border-bottom">
        <h5 class="card-title mb-0"><i class="ri-pie-chart-line me-2 text-success"></i> Mutual Fund Portfolio</h5>
      </div>
      <div class="table-responsive text-nowrap">
        <table class="table table-hover align-middle">
          <thead class="table-light">
            <tr>
              <th>Fund / Scheme Name</th>
              <th>Scheme Code</th>
              <th>Folio Number</th>
              <th>Invested Value</th>
              <th>Current Value</th>
              <th>Unrealized PnL</th>
            </tr>
          </thead>
          <tbody>
            @forelse($mfHoldings as $mf)
            <tr>
              <td class="fw-bold">{{ $mf->fund_name ?? 'N/A' }}</td>
              <td><span class="badge bg-label-dark font-monospace">{{ $mf->scheme_code }}</span></td>
              <td>{{ $mf->folio_number ?? 'N/A' }}</td>
              <td class="text-end">₹{{ number_format($mf->invested_value, 2) }}</td>
              <td class="text-end fw-semibold">₹{{ number_format($mf->current_value, 2) }}</td>
              <td class="text-end fw-bold {{ $mf->unrealized_pnl >= 0 ? 'text-success' : 'text-danger' }}">
                ₹{{ number_format($mf->unrealized_pnl, 2) }}
              </td>
            </tr>
            @empty
            <tr>
              <td colspan="6" class="text-center py-5 text-muted">No mutual fund holdings found for this client.</td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TAB: REVENUE DRILLDOWN -->
  <div class="tab-pane fade" id="tab-revenue" role="tabpanel">
    <div class="card shadow-sm">
      <div class="card-header border-bottom">
        <h5 class="card-title mb-0"><i class="ri-money-rupee-circle-line me-2 text-warning"></i> Revenue & Commission History</h5>
      </div>
      <div class="table-responsive text-nowrap">
        <table class="table table-hover align-middle">
          <thead class="table-light">
            <tr>
              <th>Report Date</th>
              <th>Gross Revenue</th>
              <th>Your Share (Sub-broker)</th>
              <th>Angel Share</th>
              <th>Normal Brokerage</th>
              <th>Additional Brokerage</th>
            </tr>
          </thead>
          <tbody>
            @forelse($revenues as $rev)
            <tr>
              <td><i class="ri-calendar-line me-1 text-muted"></i>{{ date('d M Y', strtotime($rev->report_date)) }}</td>
              <td class="text-end fw-bold">₹{{ number_format($rev->gross_revenue, 2) }}</td>
              <td class="text-end fw-bold text-success">₹{{ number_format($rev->your_share, 2) }}</td>
              <td class="text-end text-muted">₹{{ number_format($rev->angels_share, 2) }}</td>
              <td class="text-end">₹{{ number_format($rev->normal_brokerage, 2) }}</td>
              <td class="text-end">₹{{ number_format($rev->additional_brokerage, 2) }}</td>
            </tr>
            @empty
            <tr>
              <td colspan="6" class="text-center py-5 text-muted">No revenue drilldown history found for this client.</td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TAB: CLIENT QUESTIONNAIRE (25 Questions) -->
  <div class="tab-pane fade" id="tab-questionnaire" role="tabpanel">
    <div class="card shadow-sm">
      <div class="card-header border-bottom bg-light d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h5 class="card-title mb-0 d-flex align-items-center">
          <i class="ri-survey-line me-2 text-primary"></i>
          Client Profiling – 25 Questions
          <span class="badge bg-label-secondary ms-2 fw-normal small">New Client Onboarding · 5–7 Minutes</span>
        </h5>
        <div class="d-flex align-items-center gap-2">
          @if($clientProfile)
            <span class="badge bg-success"><i class="ri-checkbox-circle-fill me-1"></i>Profile Saved on {{ $clientProfile->updated_at->format('d M Y') }}</span>
          @else
            <span class="badge bg-label-warning"><i class="ri-time-line me-1"></i>Form Not Filled</span>
          @endif
          <a href="{{ route('angel.clients.profile-pdf', ['id' => $client->id, 'print' => 1]) }}" target="_blank" class="btn btn-sm btn-primary">
            <i class="ri-file-pdf-line me-1"></i> Download Profile PDF
          </a>
        </div>
      </div>
      <div class="card-body pt-4">
        <form action="{{ route('angel.clients.save-profile', $client->id) }}" method="POST">
          @csrf

          {{-- SECTION 1 --}}
          <div class="mb-5">
            <h6 class="fw-bold text-primary mb-3 border-bottom pb-2">
              <i class="ri-user-3-line me-1"></i> Section 1: Personal & Professional Details
            </h6>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-semibold">1. Date of Birth</label>
                <input type="date" name="date_of_birth" class="form-control"
                  value="{{ old('date_of_birth', $clientProfile?->date_of_birth?->format('Y-m-d')) }}">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">2. Occupation</label>
                <select name="occupation" class="form-select">
                  <option value="">— Select —</option>
                  @foreach(['Salaried','Business Owner','Professional','Self-employed','Retired','Student','Other'] as $opt)
                    <option value="{{ $opt }}" {{ old('occupation', $clientProfile?->occupation) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">3. Company / Business Name</label>
                <input type="text" name="company_name" class="form-control" placeholder="e.g. ABC Pvt Ltd"
                  value="{{ old('company_name', $clientProfile?->company_name) }}">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">4. Marital Status</label>
                <select name="marital_status" class="form-select">
                  <option value="">— Select —</option>
                  @foreach(['Single','Married','Divorced','Widowed'] as $opt)
                    <option value="{{ $opt }}" {{ old('marital_status', $clientProfile?->marital_status) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">5. Number of Financial Dependents</label>
                <input type="number" name="dependents" class="form-control" min="0" max="20" placeholder="e.g. 2"
                  value="{{ old('dependents', $clientProfile?->dependents) }}">
              </div>
            </div>
          </div>

          {{-- SECTION 2 --}}
          <div class="mb-5">
            <h6 class="fw-bold text-success mb-3 border-bottom pb-2">
              <i class="ri-money-rupee-circle-line me-1"></i> Section 2: Income & Financial Position
            </h6>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-semibold">6. Approximate Annual Income</label>
                <select name="annual_income" class="form-select">
                  <option value="">— Select —</option>
                  @foreach(['Below ₹5L','₹5–10L','₹10–15L','₹15–25L','₹25–50L','₹50L–₹1Cr','Above ₹1Cr'] as $opt)
                    <option value="{{ $opt }}" {{ old('annual_income', $clientProfile?->annual_income) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">7. Avg Monthly Household Expense (₹)</label>
                <input type="number" name="monthly_expense" class="form-control text-end" min="0" step="100" placeholder="e.g. 30000"
                  value="{{ old('monthly_expense', $clientProfile?->monthly_expense) }}">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">8. Ongoing Loans / EMIs?</label>
                <select name="has_loans" class="form-select">
                  <option value="">— Select —</option>
                  <option value="1" {{ old('has_loans', $clientProfile?->has_loans) == true ? 'selected' : '' }}>Yes</option>
                  <option value="0" {{ old('has_loans', $clientProfile?->has_loans) === false && $clientProfile !== null ? 'selected' : '' }}>No</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">9. Monthly Savings (₹)</label>
                <input type="number" name="monthly_savings" class="form-control text-end" min="0" step="100" placeholder="e.g. 10000"
                  value="{{ old('monthly_savings', $clientProfile?->monthly_savings) }}">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">10. Monthly Investment Amount (₹)</label>
                <input type="number" name="monthly_investment" class="form-control text-end" min="0" step="100" placeholder="e.g. 5000"
                  value="{{ old('monthly_investment', $clientProfile?->monthly_investment) }}">
              </div>
            </div>
          </div>

          {{-- SECTION 3 --}}
          <div class="mb-5">
            <h6 class="fw-bold text-info mb-3 border-bottom pb-2">
              <i class="ri-funds-line me-1"></i> Section 3: Existing Investments
            </h6>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-semibold">11. Invests in Stock Market?</label>
                <select name="invests_in_stocks" class="form-select">
                  <option value="">— Select —</option>
                  <option value="1" {{ old('invests_in_stocks', $clientProfile?->invests_in_stocks) == true ? 'selected' : '' }}>Yes</option>
                  <option value="0" {{ old('invests_in_stocks', $clientProfile?->invests_in_stocks) === false && $clientProfile !== null ? 'selected' : '' }}>No</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">12. Approx. Equity Portfolio Value (₹)</label>
                <input type="number" name="equity_portfolio_value" class="form-control text-end" min="0" step="1000" placeholder="e.g. 500000"
                  value="{{ old('equity_portfolio_value', $clientProfile?->equity_portfolio_value) }}">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">13. Invests in Mutual Funds?</label>
                <select name="invests_in_mf" class="form-select">
                  <option value="">— Select —</option>
                  <option value="1" {{ old('invests_in_mf', $clientProfile?->invests_in_mf) == true ? 'selected' : '' }}>Yes</option>
                  <option value="0" {{ old('invests_in_mf', $clientProfile?->invests_in_mf) === false && $clientProfile !== null ? 'selected' : '' }}>No</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">14. Current Monthly SIP Amount (₹)</label>
                <input type="number" name="monthly_sip_amount" class="form-control text-end" min="0" step="100" placeholder="e.g. 5000"
                  value="{{ old('monthly_sip_amount', $clientProfile?->monthly_sip_amount) }}">
              </div>
              <div class="col-md-8">
                <label class="form-label fw-semibold">15. Where else do you invest? <small class="text-muted">(Select all that apply)</small></label>
                @php $otherInvs = old('other_investments', $clientProfile?->other_investments ?? []); @endphp
                <div class="d-flex flex-wrap gap-3 mt-1">
                  @foreach(['Fixed Deposits','PPF / EPF','NPS','Gold','Real Estate','Bonds','Insurance Policies','Other'] as $inv)
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="other_investments[]"
                        value="{{ $inv }}" id="inv_{{ $loop->index }}"
                        {{ in_array($inv, (array)$otherInvs) ? 'checked' : '' }}>
                      <label class="form-check-label" for="inv_{{ $loop->index }}">{{ $inv }}</label>
                    </div>
                  @endforeach
                </div>
              </div>
            </div>
          </div>

          {{-- SECTION 4 --}}
          <div class="mb-5">
            <h6 class="fw-bold text-warning mb-3 border-bottom pb-2">
              <i class="ri-line-chart-line me-1"></i> Section 4: Trading & Investment Behaviour
            </h6>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-semibold">16. Preferred Trading Style</label>
                <select name="trading_style" class="form-select">
                  <option value="">— Select —</option>
                  @foreach(['Intraday','Options Trading','Swing Trading','Positional Trading','Long-term Investing','Not Active'] as $opt)
                    <option value="{{ $opt }}" {{ old('trading_style', $clientProfile?->trading_style) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-8">
                <label class="form-label fw-semibold">17. Segments you trade in <small class="text-muted">(Select all that apply)</small></label>
                @php $segs = old('trading_segments', $clientProfile?->trading_segments ?? []); @endphp
                <div class="d-flex flex-wrap gap-3 mt-1">
                  @foreach(['Equity Cash','Futures & Options','Commodity','Currency'] as $seg)
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="trading_segments[]"
                        value="{{ $seg }}" id="seg_{{ $loop->index }}"
                        {{ in_array($seg, (array)$segs) ? 'checked' : '' }}>
                      <label class="form-check-label" for="seg_{{ $loop->index }}">{{ $seg }}</label>
                    </div>
                  @endforeach
                </div>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">18. Uses Margin Trading Facility (MTF)?</label>
                <select name="uses_mtf" class="form-select">
                  <option value="">— Select —</option>
                  <option value="1" {{ old('uses_mtf', $clientProfile?->uses_mtf) == true ? 'selected' : '' }}>Yes</option>
                  <option value="0" {{ old('uses_mtf', $clientProfile?->uses_mtf) === false && $clientProfile !== null ? 'selected' : '' }}>No</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">19. Years of Stock Market Experience</label>
                <select name="market_experience" class="form-select">
                  <option value="">— Select —</option>
                  @foreach(['Beginner','1–3 Years','3–5 Years','More than 5 Years'] as $opt)
                    <option value="{{ $opt }}" {{ old('market_experience', $clientProfile?->market_experience) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">20. Primary Objective of Investing</label>
                <select name="investment_objective" class="form-select">
                  <option value="">— Select —</option>
                  @foreach(['Wealth Creation','Regular Income','Short-term Profit','Retirement Planning','Capital Protection','Tax Saving'] as $opt)
                    <option value="{{ $opt }}" {{ old('investment_objective', $clientProfile?->investment_objective) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                  @endforeach
                </select>
              </div>
            </div>
          </div>

          {{-- SECTION 5 --}}
          <div class="mb-5">
            <h6 class="fw-bold text-danger mb-3 border-bottom pb-2">
              <i class="ri-shield-check-line me-1"></i> Section 5: Financial Protection & Future Requirements
            </h6>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-semibold">21. Has Life / Term Insurance?</label>
                <select name="has_life_insurance" class="form-select">
                  <option value="">— Select —</option>
                  <option value="1" {{ old('has_life_insurance', $clientProfile?->has_life_insurance) == true ? 'selected' : '' }}>Yes</option>
                  <option value="0" {{ old('has_life_insurance', $clientProfile?->has_life_insurance) === false && $clientProfile !== null ? 'selected' : '' }}>No</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">22. Has Health Insurance?</label>
                <select name="has_health_insurance" class="form-select">
                  <option value="">— Select —</option>
                  <option value="1" {{ old('has_health_insurance', $clientProfile?->has_health_insurance) == true ? 'selected' : '' }}>Yes</option>
                  <option value="0" {{ old('has_health_insurance', $clientProfile?->has_health_insurance) === false && $clientProfile !== null ? 'selected' : '' }}>No</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">23. Biggest Financial Goal</label>
                <select name="financial_goal" class="form-select">
                  <option value="">— Select —</option>
                  @foreach(['Wealth Creation','Child Education','Retirement','Buying Property','Business Expansion','Financial Freedom','Other'] as $opt)
                    <option value="{{ $opt }}" {{ old('financial_goal', $clientProfile?->financial_goal) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">24. Interested in increasing investments through SIP or Lump Sum?</label>
                <select name="interested_in_sip_lumpsum" class="form-select">
                  <option value="">— Select —</option>
                  @foreach(['Yes','No','Maybe'] as $opt)
                    <option value="{{ $opt }}" {{ old('interested_in_sip_lumpsum', $clientProfile?->interested_in_sip_lumpsum) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">25. Interested in a complimentary portfolio review with Matsya?</label>
                <select name="interested_in_review" class="form-select">
                  <option value="">— Select —</option>
                  @foreach(['Yes','No','Later'] as $opt)
                    <option value="{{ $opt }}" {{ old('interested_in_review', $clientProfile?->interested_in_review) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Additional Notes / Advisor Remarks</label>
                <textarea name="notes" class="form-control" rows="3" placeholder="Any extra information about this client...">{{ old('notes', $clientProfile?->notes) }}</textarea>
              </div>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3 border-top">
            <div>
              <a href="{{ route('angel.clients.profile-pdf', ['id' => $client->id, 'print' => 1]) }}" target="_blank" class="btn btn-label-primary">
                <i class="ri-printer-line me-1"></i> Print / Download PDF
              </a>
            </div>
            <div class="d-flex gap-2">
              <button type="reset" class="btn btn-label-secondary">
                <i class="ri-refresh-line me-1"></i> Reset
              </button>
              <button type="submit" class="btn btn-primary px-5">
                <i class="ri-save-line me-1"></i> Save Client Profile
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
  {{-- END: Client Questionnaire Tab --}}

  {{-- TAB: FOLLOWUP / NOTE --}}
  <div class="tab-pane fade {{ $isFollowupTab ? 'show active' : '' }}" id="tab-followup-note" role="tabpanel">
    <!-- Top: Add Meeting / Followup / Note Form -->
    <div class="card shadow-sm mb-4">
      <div class="card-header border-bottom d-flex justify-content-between align-items-center">
        <div>
          <h5 class="card-title mb-0"><i class="icon-base ri ri-add-circle-line me-2 text-primary"></i>Add Followup / Meeting / Note</h5>
          <small class="text-muted">Record customer meetings, calls, follow-ups, or general notes for {{ $client->client_name ?? $client->client_code }}</small>
        </div>
      </div>
      <div class="card-body pt-4">
        <form id="followupNoteForm" action="{{ route('angel.clients.followups.store', $client->id) }}" method="POST">
          @csrf
          <div class="row g-3">
            <div class="col-md-4" id="followupTypeCol">
              <label class="form-label fw-semibold">Type <span class="text-danger">*</span></label>
              <select name="entry_type" id="followupEntryType" class="form-select" required>
                <option value="" {{ !old('entry_type') ? 'selected' : '' }}>-- Select Type --</option>
                <option value="Note" {{ old('entry_type') === 'Note' ? 'selected' : '' }}>Note</option>
                <option value="Meeting" {{ old('entry_type') === 'Meeting' ? 'selected' : '' }}>Meeting</option>
                <option value="Call" {{ old('entry_type') === 'Call' ? 'selected' : '' }}>Call</option>
                <option value="Follow-up" {{ old('entry_type') === 'Follow-up' ? 'selected' : '' }}>Follow-up</option>
              </select>
            </div>

            <div class="col-md-8" id="followupTitleCol">
              <label class="form-label fw-semibold">Subject / Title <span class="text-muted fw-normal">(Optional)</span></label>
              <input type="text" name="title" id="followupTitleInput" class="form-control" value="{{ old('title') }}" placeholder="e.g. Quick remark or topic">
            </div>

            <div class="col-md-4 d-none" id="followupStatusGroup">
              <label class="form-label fw-semibold">Status</label>
              <select name="status" id="followupStatusInput" class="form-select" disabled>
                <option value="Scheduled" {{ old('status', 'Scheduled') === 'Scheduled' ? 'selected' : '' }}>Scheduled</option>
                <option value="Completed" {{ old('status') === 'Completed' ? 'selected' : '' }}>Completed</option>
                <option value="Pending" {{ old('status') === 'Pending' ? 'selected' : '' }}>Pending</option>
              </select>
            </div>

            <div class="col-12 d-none" id="followupScheduleRow">
              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label fw-semibold" id="followupDateLabel">Meeting / Follow-up Date</label>
                  <input type="date" name="followup_date" id="followupDateInput" class="form-control" value="{{ old('followup_date', date('Y-m-d')) }}" disabled>
                </div>

                <div class="col-md-4">
                  <label class="form-label fw-semibold">Time</label>
                  <input type="time" name="followup_time" id="followupTimeInput" class="form-control" value="{{ old('followup_time') }}" disabled>
                </div>

                <div class="col-md-4">
                  <label class="form-label fw-semibold">Next Follow-up Date <span class="text-muted fw-normal">(Optional)</span></label>
                  <input type="date" name="next_followup_date" id="followupNextDateInput" class="form-control" value="{{ old('next_followup_date') }}" disabled>
                </div>
              </div>
            </div>

            <div class="col-12">
              <label class="form-label fw-semibold" id="followupNoteLabel">Note / Details <span class="text-danger">*</span></label>
              <textarea name="note" id="followupNoteInput" class="form-control" rows="3" required placeholder="Select a type above and write details...">{{ old('note') }}</textarea>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2">
              <button type="reset" class="btn btn-label-secondary">
                <i class="icon-base ri ri-refresh-line me-1"></i> Clear
              </button>
              <button type="submit" class="btn btn-primary px-4">
                <i class="icon-base ri ri-save-line me-1"></i> Save Followup / Note
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Bottom: Descending Order History -->
    <div class="card shadow-sm">
      <div class="card-header border-bottom d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0"><i class="icon-base ri ri-history-line me-2 text-primary"></i>Notes & Meeting History ({{ count($followups) }})</h5>
        <span class="badge bg-label-secondary">Latest First (DESC)</span>
      </div>
      <div class="card-body pt-4">
        @forelse($followups as $item)
          @php
            $typeBadge = match($item->entry_type) {
              'Meeting' => 'bg-label-primary',
              'Call' => 'bg-label-success',
              'Follow-up' => 'bg-label-warning',
              default => 'bg-label-info',
            };
            $typeIcon = match($item->entry_type) {
              'Meeting' => 'icon-base ri ri-team-line',
              'Call' => 'icon-base ri ri-phone-line',
              'Follow-up' => 'icon-base ri ri-calendar-check-line',
              default => 'icon-base ri ri-sticky-note-line',
            };
            $statusBadge = match($item->status) {
              'Completed' => 'bg-label-success',
              'Scheduled' => 'bg-label-primary',
              default => 'bg-label-warning',
            };
            $isHighlighted = (string) request()->get('followup_id') === (string) $item->id;
          @endphp
          <div id="followup-item-{{ $item->id }}" class="border rounded p-3 mb-3 bg-light-subtle {{ $isHighlighted ? 'border-primary border-2 shadow-sm' : '' }}">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
              <div class="d-flex align-items-center flex-wrap gap-2">
                <span class="badge {{ $typeBadge }}">
                  <i class="{{ $typeIcon }} me-1"></i>{{ $item->entry_type }}
                </span>
                @if($item->entry_type !== 'Note')
                  <span class="badge {{ $statusBadge }}">{{ $item->status }}</span>
                @endif
                @if($item->title)
                  <h6 class="mb-0 fw-bold">{{ $item->title }}</h6>
                @endif
              </div>
              <div class="d-flex align-items-center gap-2">
                <small class="text-muted">
                  <i class="icon-base ri ri-user-line me-1"></i><strong>{{ $item->creator->name ?? 'System' }}</strong>
                  &bull;
                  <i class="icon-base ri ri-time-line me-1"></i>{{ $item->created_at->format('d M Y, h:i A') }}
                  <span class="text-body-tertiary">({{ $item->created_at->diffForHumans() }})</span>
                </small>
                @if($item->entry_type !== 'Note' && $item->status !== 'Completed')
                <form action="{{ route('angel.clients.followups.status', ['id' => $client->id, 'followupId' => $item->id]) }}" method="POST" class="d-inline">
                  @csrf
                  @method('PATCH')
                  <input type="hidden" name="status" value="Completed">
                  <button type="submit" class="btn btn-xs btn-outline-success" title="Mark Completed">
                    <i class="icon-base ri ri-check-line"></i>
                  </button>
                </form>
                @endif
                <form action="{{ route('angel.clients.followups.destroy', ['id' => $client->id, 'followupId' => $item->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this {{ strtolower($item->entry_type) }}?');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-xs btn-outline-danger" title="Delete">
                    <i class="icon-base ri ri-delete-bin-line"></i>
                  </button>
                </form>
              </div>
            </div>

            <p class="mb-2 text-body" style="white-space: pre-line;">{{ $item->note }}</p>

            @if($item->followup_date || $item->followup_time || $item->next_followup_date)
            <div class="d-flex flex-wrap gap-3 small text-muted pt-2 border-top">
              @if($item->followup_date)
              <span>
                <i class="icon-base ri ri-calendar-event-line me-1 text-primary"></i>
                <strong>Date:</strong> {{ $item->followup_date->format('d M Y') }}
                @if($item->followup_time)
                  at {{ date('h:i A', strtotime($item->followup_time)) }}
                @endif
              </span>
              @endif
              @if($item->next_followup_date)
              <span>
                <i class="icon-base ri ri-calendar-todo-line me-1 text-warning"></i>
                <strong>Next Follow-up:</strong> {{ $item->next_followup_date->format('d M Y') }}
              </span>
              @endif
            </div>
            @endif
          </div>
        @empty
          <div class="text-center py-5 text-muted">
            <i class="icon-base ri ri-sticky-note-line fs-1 d-block mb-2 opacity-50"></i>
            No followups, meetings, or notes recorded yet for this client. Use the form above to add the first entry.
          </div>
        @endforelse
      </div>
    </div>
  </div>
  {{-- END: Followup / Note Tab --}}

  <!-- TAB 5: ACTIVE MTF DETAILS -->
  @if($mtf)
  <div class="tab-pane fade" id="tab-mtf" role="tabpanel">
    <div class="card shadow-sm">
      <div class="card-header border-bottom">
        <h5 class="card-title mb-0"><i class="ri-line-chart-line me-2 text-warning"></i> Margin Trading Facility (MTF) Account</h5>
      </div>
      <div class="card-body pt-4">
        <div class="row g-4">
          <div class="col-md-6">
            <div class="p-4 border rounded bg-light">
              <h6 class="text-muted mb-2">MTF Book Size</h6>
              <h3 class="text-warning fw-bold mb-0">₹{{ number_format($mtf->mtf_book_size, 2) }}</h3>
            </div>
          </div>
          <div class="col-md-6">
            <div class="p-4 border rounded bg-light">
              <h6 class="text-muted mb-2">Commission Earned</h6>
              <h3 class="text-success fw-bold mb-0">₹{{ number_format($mtf->commission_earned, 2) }}</h3>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  @endif
</div>

<script>
function sendWelcomeWhatsApp(clientId) {
  const btn = document.getElementById('btnSendWelcomeWa');
  const icon = document.getElementById('iconSendWelcomeWa');
  const text = document.getElementById('textSendWelcomeWa');
  const badge = document.getElementById('welcomeStatusBadge');

  if (!btn) return;
  if (!confirm('Are you sure you want to send the WhatsApp Welcome Message template (welcome_to_matsya_financial_1) to this client?')) {
    return;
  }

  btn.disabled = true;
  if (icon) icon.className = 'ri-loader-4-line spinner-border spinner-border-sm me-1';
  if (text) text.innerText = 'Sending WhatsApp...';

  fetch("{{ url('/angel/clients') }}/" + clientId + "/send-welcome-whatsapp", {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': '{{ csrf_token() }}',
      'Accept': 'application/json'
    }
  })
  .then(res => res.json())
  .then(data => {
    btn.disabled = false;
    if (icon) icon.className = 'ri-whatsapp-line me-1';
    if (text) text.innerText = 'Resend Welcome WhatsApp';

    if (data.status === 'success') {
      if (badge) {
        badge.className = 'badge bg-label-success';
        badge.innerHTML = '<i class="ri-checkbox-circle-fill me-1"></i>Sent (' + (data.welcome_whatsapp_sent_at || 'Just now') + ')';
      }
      alert('Success: ' + data.message);
    } else {
      alert('Error: ' + (data.message || 'Failed to send WhatsApp message.'));
    }
  })
  .catch(err => {
    btn.disabled = false;
    if (icon) icon.className = 'ri-whatsapp-line me-1';
    if (text) text.innerText = 'Send Welcome WhatsApp';
    alert('Connection error: ' + err.message);
  });
}

(function () {
  const form = document.getElementById('followupNoteForm');
  const typeSelect = document.getElementById('followupEntryType');
  const typeCol = document.getElementById('followupTypeCol');
  const titleCol = document.getElementById('followupTitleCol');
  const titleInput = document.getElementById('followupTitleInput');
  const statusGroup = document.getElementById('followupStatusGroup');
  const statusInput = document.getElementById('followupStatusInput');
  const scheduleRow = document.getElementById('followupScheduleRow');
  const dateLabel = document.getElementById('followupDateLabel');
  const dateInput = document.getElementById('followupDateInput');
  const timeInput = document.getElementById('followupTimeInput');
  const nextDateInput = document.getElementById('followupNextDateInput');
  const noteLabel = document.getElementById('followupNoteLabel');
  const noteInput = document.getElementById('followupNoteInput');

  if (!typeSelect) return;

  const today = "{{ date('Y-m-d') }}";
  const metaByType = {
    '': {
      showSchedule: false,
      titlePlaceholder: 'e.g. Quick remark or topic',
      noteLabel: 'Note / Details <span class="text-danger">*</span>',
      notePlaceholder: 'Select a type above and write details...'
    },
    'Note': {
      showSchedule: false,
      titlePlaceholder: 'e.g. Client preference or quick remark',
      noteLabel: 'Note <span class="text-danger">*</span>',
      notePlaceholder: 'Write customer note...'
    },
    'Meeting': {
      showSchedule: true,
      defaultStatus: 'Scheduled',
      dateLabel: 'Meeting Date',
      titlePlaceholder: 'e.g. Portfolio review meeting',
      noteLabel: 'Meeting Summary / Agenda <span class="text-danger">*</span>',
      notePlaceholder: 'Write meeting agenda, discussion points, or outcome...'
    },
    'Call': {
      showSchedule: true,
      defaultStatus: 'Completed',
      dateLabel: 'Call Date',
      titlePlaceholder: 'e.g. SIP renewal / trade discussion call',
      noteLabel: 'Call Summary <span class="text-danger">*</span>',
      notePlaceholder: 'Write call discussion details...'
    },
    'Follow-up': {
      showSchedule: true,
      defaultStatus: 'Scheduled',
      dateLabel: 'Follow-up Date',
      titlePlaceholder: 'e.g. Follow-up on KYC / investment',
      noteLabel: 'Follow-up Details <span class="text-danger">*</span>',
      notePlaceholder: 'Write follow-up details...'
    }
  };

  let previousType = typeSelect.value;

  function applyFollowupTypeUI(isUserChange) {
    const val = typeSelect.value || '';
    const cfg = metaByType[val] || metaByType[''];

    if (cfg.showSchedule) {
      typeCol.className = 'col-md-3';
      titleCol.className = 'col-md-5';
      statusGroup.classList.remove('d-none');
      scheduleRow.classList.remove('d-none');

      statusInput.disabled = false;
      dateInput.disabled = false;
      timeInput.disabled = false;
      nextDateInput.disabled = false;

      if (isUserChange) {
        if (cfg.defaultStatus) statusInput.value = cfg.defaultStatus;
        if (!dateInput.value) dateInput.value = today;
      }
      if (dateLabel && cfg.dateLabel) dateLabel.textContent = cfg.dateLabel;
    } else {
      typeCol.className = 'col-md-4';
      titleCol.className = 'col-md-8';
      statusGroup.classList.add('d-none');
      scheduleRow.classList.add('d-none');

      statusInput.disabled = true;
      dateInput.disabled = true;
      timeInput.disabled = true;
      nextDateInput.disabled = true;
    }

    if (titleInput) titleInput.placeholder = cfg.titlePlaceholder;
    if (noteLabel) noteLabel.innerHTML = cfg.noteLabel;
    if (noteInput) noteInput.placeholder = cfg.notePlaceholder;

    previousType = val;
  }

  typeSelect.addEventListener('change', function () {
    applyFollowupTypeUI(true);
  });

  if (form) {
    form.addEventListener('reset', function () {
      setTimeout(function () {
        typeSelect.value = '';
        applyFollowupTypeUI(false);
      }, 0);
    });
  }

  applyFollowupTypeUI(false);

  @if($isFollowupTab)
  if (window.location.hash === '#followupNoteForm' || new URLSearchParams(window.location.search).get('tab') === 'followup-note') {
    setTimeout(function () {
      form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }, 150);
  }
  @endif
})();
</script>
@endsection
