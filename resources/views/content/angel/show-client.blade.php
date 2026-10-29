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
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
  <i class="ri-checkbox-circle-fill me-2 fs-4"></i>
  <div>{{ session('success') }}</div>
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- Nav Tabs -->
<div class="row mb-4">
  <div class="col-12">
    <ul class="nav nav-pills flex-column flex-sm-row row-gap-2" id="clientTabs" role="tablist">
      <li class="nav-item">
        <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#tab-profile" type="button" role="tab">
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
  <div class="tab-pane fade show active" id="tab-profile" role="tabpanel">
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

  <!-- TAB 4: REVENUE DRILLDOWN -->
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
</script>
@endsection
