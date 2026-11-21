<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Client Profile – {{ $client->client_name ?? $client->client_code }} | Matsya Financial Services</title>
  <style>
    /* ── Reset & Base ── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 11pt; }
    body {
      font-family: 'Segoe UI', Arial, sans-serif;
      color: #1a1a2e;
      background: #fff;
      padding: 0;
    }

    /* ── Print Rules ── */
    @media print {
      body { margin: 0; }
      .no-print { display: none !important; }
      .page-break { page-break-before: always; }
      .avoid-break { page-break-inside: avoid; }
      @page { margin: 14mm 12mm; size: A4; }
    }

    /* ── Download Button (screen only) ── */
    .print-bar {
      position: fixed; top: 0; left: 0; right: 0; z-index: 999;
      background: #1a1a2e; color: #fff;
      padding: 10px 24px;
      display: flex; align-items: center; justify-content: space-between;
    }
    .print-bar span { font-size: 13pt; font-weight: 600; }
    .btn-pdf {
      background: #696cff; color: #fff;
      border: none; border-radius: 6px;
      padding: 8px 22px; font-size: 11pt; cursor: pointer;
      font-weight: 600; letter-spacing: 0.3px;
      display: flex; align-items: center; gap: 7px;
    }
    .btn-pdf:hover { background: #5a5de8; }
    .btn-back {
      background: transparent; color: #aaa;
      border: 1px solid #555; border-radius: 6px;
      padding: 7px 16px; font-size: 10pt; cursor: pointer;
      text-decoration: none;
    }
    .btn-back:hover { color: #fff; border-color: #fff; }

    /* ── Page Wrapper ── */
    .pdf-page {
      max-width: 820px;
      margin: 0 auto;
      padding: 70px 32px 32px;
    }
    @media print {
      .pdf-page { padding: 0; max-width: 100%; }
    }

    /* ── Header ── */
    .pdf-header {
      display: flex; align-items: center; justify-content: space-between;
      border-bottom: 3px solid #696cff;
      padding-bottom: 14px; margin-bottom: 20px;
    }
    .pdf-header .logo-block { display: flex; align-items: center; gap: 12px; }
    .pdf-header .logo-circle {
      width: 52px; height: 52px; border-radius: 50%;
      background: #696cff; color: #fff;
      display: flex; align-items: center; justify-content: center;
      font-size: 22pt; font-weight: 700;
    }
    .pdf-header .company-name { font-size: 15pt; font-weight: 700; color: #1a1a2e; }
    .pdf-header .company-sub  { font-size: 9pt; color: #888; margin-top: 2px; }
    .pdf-header .doc-info { text-align: right; }
    .pdf-header .doc-title { font-size: 13pt; font-weight: 700; color: #696cff; }
    .pdf-header .doc-date  { font-size: 8.5pt; color: #aaa; margin-top: 3px; }

    /* ── Client Banner ── */
    .client-banner {
      background: linear-gradient(135deg, #696cff 0%, #9155fd 100%);
      border-radius: 10px; color: #fff;
      padding: 18px 22px; margin-bottom: 20px;
      display: flex; align-items: center; gap: 18px;
    }
    .client-avatar {
      width: 60px; height: 60px; border-radius: 50%;
      background: rgba(255,255,255,0.25);
      display: flex; align-items: center; justify-content: center;
      font-size: 24pt; font-weight: 700; flex-shrink: 0;
    }
    .client-name  { font-size: 16pt; font-weight: 700; }
    .client-code-badge {
      display: inline-block;
      background: rgba(255,255,255,0.2); border-radius: 4px;
      padding: 2px 10px; font-family: monospace; font-size: 9.5pt;
      margin-top: 4px; letter-spacing: 1px;
    }
    .client-meta { display: flex; gap: 20px; margin-top: 8px; flex-wrap: wrap; }
    .client-meta span { font-size: 9pt; opacity: 0.9; }
    .client-meta strong { font-weight: 600; }

    /* ── Status Pill ── */
    .pill {
      display: inline-block; border-radius: 20px;
      padding: 2px 10px; font-size: 8.5pt; font-weight: 600;
    }
    .pill-success { background: #e8f5e9; color: #2e7d32; }
    .pill-danger  { background: #fce4ec; color: #c62828; }
    .pill-warning { background: #fff8e1; color: #e65100; }
    .pill-info    { background: #e3f2fd; color: #1565c0; }
    .pill-secondary { background: #f5f5f5; color: #555; }
    .pill-na      { background: #f5f5f5; color: #999; font-style: italic; }

    /* ── Section Header ── */
    .section-header {
      display: flex; align-items: center; gap: 8px;
      background: #f0f0ff; border-left: 4px solid #696cff;
      border-radius: 0 6px 6px 0;
      padding: 7px 14px; margin-bottom: 12px; margin-top: 18px;
    }
    .section-header.green  { background: #f0faf3; border-left-color: #28a745; }
    .section-header.blue   { background: #e3f2fd; border-left-color: #1565c0; }
    .section-header.orange { background: #fff8e1; border-left-color: #e65100; }
    .section-header.red    { background: #fce4ec; border-left-color: #c62828; }
    .section-header h3 { font-size: 10.5pt; font-weight: 700; color: #1a1a2e; }
    .section-header .section-num {
      background: #696cff; color: #fff;
      border-radius: 50%; width: 20px; height: 20px;
      display: flex; align-items: center; justify-content: center;
      font-size: 8pt; font-weight: 700; flex-shrink: 0;
    }
    .section-header.green  .section-num { background: #28a745; }
    .section-header.blue   .section-num { background: #1565c0; }
    .section-header.orange .section-num { background: #e65100; }
    .section-header.red    .section-num { background: #c62828; }

    /* ── KV Grid ── */
    .kv-grid {
      display: grid; grid-template-columns: 1fr 1fr 1fr;
      gap: 10px; margin-bottom: 6px;
    }
    .kv-grid.col2 { grid-template-columns: 1fr 1fr; }
    .kv-grid.col4 { grid-template-columns: 1fr 1fr 1fr 1fr; }
    .kv-item {
      background: #fafafa; border: 1px solid #eee;
      border-radius: 6px; padding: 9px 12px;
    }
    .kv-label { font-size: 7.5pt; color: #888; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; }
    .kv-value { font-size: 9.5pt; color: #1a1a2e; font-weight: 500; }
    .kv-value.money { color: #28a745; font-weight: 700; }
    .kv-value.code  { font-family: monospace; }

    /* ── Q&A blocks ── */
    .qa-grid {
      display: grid; grid-template-columns: 1fr 1fr;
      gap: 8px; margin-bottom: 6px;
    }
    .qa-item {
      display: flex; gap: 8px;
      background: #fafafa; border: 1px solid #eee;
      border-radius: 6px; padding: 8px 12px;
      align-items: flex-start;
    }
    .qa-num {
      background: #696cff; color: #fff;
      border-radius: 50%; width: 18px; height: 18px; min-width: 18px;
      display: flex; align-items: center; justify-content: center;
      font-size: 7.5pt; font-weight: 700;
    }
    .qa-body { flex: 1; }
    .qa-q { font-size: 7.5pt; color: #888; font-weight: 600; margin-bottom: 3px; }
    .qa-a { font-size: 9.5pt; color: #1a1a2e; font-weight: 500; }
    .qa-a.empty { color: #ccc; font-style: italic; font-weight: 400; }

    /* ── Tags / chips ── */
    .chip-list { display: flex; flex-wrap: wrap; gap: 4px; }
    .chip {
      background: #696cff; color: #fff;
      border-radius: 20px; padding: 2px 9px; font-size: 8pt;
    }

    /* ── Table ── */
    .pdf-table { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
    .pdf-table th {
      background: #1a1a2e; color: #fff;
      padding: 7px 10px; text-align: left; font-weight: 600; font-size: 7.5pt;
      text-transform: uppercase; letter-spacing: 0.4px;
    }
    .pdf-table td { padding: 6px 10px; border-bottom: 1px solid #eee; }
    .pdf-table tr:nth-child(even) td { background: #fafafa; }
    .pdf-table tr:last-child td { border-bottom: none; }
    .text-right { text-align: right; }
    .text-green { color: #28a745; font-weight: 600; }
    .text-red   { color: #dc3545; font-weight: 600; }
    .text-mono  { font-family: monospace; font-size: 8pt; }

    /* ── Summary cards ── */
    .summary-cards {
      display: grid; grid-template-columns: repeat(4, 1fr);
      gap: 10px; margin-bottom: 14px;
    }
    .summary-card {
      border: 1px solid #eee; border-radius: 8px;
      padding: 12px 14px; text-align: center;
    }
    .summary-card .sc-label { font-size: 7.5pt; color: #888; font-weight: 600; text-transform: uppercase; margin-bottom: 4px; }
    .summary-card .sc-value { font-size: 13pt; font-weight: 700; color: #696cff; }
    .summary-card .sc-sub   { font-size: 7.5pt; color: #aaa; margin-top: 2px; }

    /* ── Notes box ── */
    .notes-box {
      background: #fff8e1; border: 1px solid #ffe082;
      border-radius: 6px; padding: 10px 14px;
      font-size: 9pt; color: #555; font-style: italic;
    }

    /* ── Footer ── */
    .pdf-footer {
      border-top: 1px solid #eee; margin-top: 24px; padding-top: 12px;
      display: flex; justify-content: space-between; align-items: center;
      font-size: 7.5pt; color: #aaa;
    }
    .pdf-footer .watermark { font-weight: 700; color: #696cff; font-size: 9pt; }
    .signature-block { text-align: right; }
    .signature-line {
      border-top: 1px solid #333; width: 160px;
      margin: 30px 0 4px auto; font-size: 7.5pt; color: #555;
    }

    .empty-state {
      background: #fafafa; border: 1px dashed #ddd;
      border-radius: 6px; padding: 14px; text-align: center;
      color: #bbb; font-style: italic; font-size: 9pt; margin-bottom: 8px;
    }

    .divider { border: none; border-top: 1px solid #eee; margin: 16px 0; }
  </style>
</head>
<body>

@php
  $p = $clientProfile; // shorthand

  $fmtBool = function ($val, $fallback = 'Not filled') {
    if ($val === null) return $fallback;
    return $val ? 'Yes' : 'No';
  };

  $totalAum = ($client->equity_aum ?? 0) + ($client->mf_aum ?? 0);
  $generatedAt = now()->format('d M Y, h:i A');
@endphp

{{-- ── Print Bar (hidden on print) ── --}}
<div class="print-bar no-print">
  <span>📄 Client Profile PDF</span>
  <div style="display:flex;gap:10px;align-items:center;">
    <a href="{{ route('angel.clients.show', $client->id) }}" class="btn-back">← Back</a>
    <button class="btn-pdf" onclick="window.print()">
      ⬇ Download / Print PDF
    </button>
  </div>
</div>

<div class="pdf-page">

  {{-- ── Header ── --}}
  <div class="pdf-header">
    <div class="logo-block">
      <div class="logo-circle">M</div>
      <div>
        <div class="company-name">Matsya Financial Services</div>
        <div class="company-sub">SEBI Registered Sub-Broker · Angel One Partner</div>
      </div>
    </div>
    <div class="doc-info">
      <div class="doc-title">Client Profile Report</div>
      <div class="doc-date">Generated: {{ $generatedAt }}</div>
    </div>
  </div>

  {{-- ── Client Banner ── --}}
  <div class="client-banner">
    <div class="client-avatar">{{ strtoupper(substr($client->client_name ?? $client->client_code, 0, 1)) }}</div>
    <div style="flex:1">
      <div class="client-name">{{ $client->client_name ?? 'N/A' }}</div>
      <span class="client-code-badge">{{ $client->client_code }}</span>
      <div class="client-meta">
        <span>📱 <strong>{{ $client->mobile ?? 'N/A' }}</strong></span>
        <span>🏦 <strong>{{ $client->account_type ?? 'Individual' }}</strong></span>
        <span>📅 Joined: <strong>{{ $client->client_code_generation_date ? $client->client_code_generation_date->format('d M Y') : 'N/A' }}</strong></span>
        <span>Exchange: <strong>{{ $client->exchange ?? 'NSE/BSE' }}</strong></span>
        <span>Segment: <strong>{{ $client->segment ?? 'N/A' }}</strong></span>
      </div>
    </div>
    <div style="text-align:right;flex-shrink:0;">
      @if(strtolower((string)$client->status) === 'active' || strtolower((string)$client->status) === 'a')
        <span class="pill pill-success" style="background:rgba(255,255,255,0.25);color:#fff;border:1px solid rgba(255,255,255,0.4);">● Active</span>
      @else
        <span class="pill pill-danger" style="background:rgba(255,255,255,0.15);color:#ffe0e0;border:1px solid rgba(255,255,255,0.3);">● {{ $client->status ?? 'Unknown' }}</span>
      @endif
    </div>
  </div>

  {{-- ── Summary AUM Cards ── --}}
  <div class="summary-cards avoid-break">
    <div class="summary-card">
      <div class="sc-label">Total AUM</div>
      <div class="sc-value" style="color:#696cff">₹{{ number_format($totalAum, 2) }}</div>
      <div class="sc-sub">Equity + MF</div>
    </div>
    <div class="summary-card">
      <div class="sc-label">Equity AUM</div>
      <div class="sc-value" style="color:#28a745">₹{{ number_format($client->equity_aum ?? 0, 2) }}</div>
      <div class="sc-sub">Stock Portfolio</div>
    </div>
    <div class="summary-card">
      <div class="sc-label">MF AUM</div>
      <div class="sc-value" style="color:#1565c0">₹{{ number_format($client->mf_aum ?? 0, 2) }}</div>
      <div class="sc-sub">Mutual Funds</div>
    </div>
    <div class="summary-card">
      <div class="sc-label">Ledger Balance</div>
      <div class="sc-value" style="color:#e65100">₹{{ number_format($client->ledger_balance ?? 0, 2) }}</div>
      <div class="sc-sub">Cash Available</div>
    </div>
  </div>

  {{-- ── Trading Details ── --}}
  <div class="section-header avoid-break">
    <div class="section-num">★</div>
    <h3>Trading Account Details</h3>
  </div>
  <div class="kv-grid col4 avoid-break">
    <div class="kv-item">
      <div class="kv-label">PAN / Aadhaar Seeded</div>
      <div class="kv-value">{{ $client->pan_aadhaar_seeded ?? '—' }}</div>
    </div>
    <div class="kv-item">
      <div class="kv-label">Nominee Added</div>
      <div class="kv-value">{{ $client->nominee_added ?? '—' }}</div>
    </div>
    <div class="kv-item">
      <div class="kv-label">New POA / DDPI</div>
      <div class="kv-value">{{ $client->new_poa ?? '—' }} / {{ $client->ddpi_status ?? '—' }}</div>
    </div>
    <div class="kv-item">
      <div class="kv-label">Intraday</div>
      <div class="kv-value">{{ $client->intraday ?? '—' }}</div>
    </div>
    <div class="kv-item">
      <div class="kv-label">AMC Scheme</div>
      <div class="kv-value">{{ $client->amc_scheme ?? '—' }}</div>
    </div>
    <div class="kv-item">
      <div class="kv-label">First Traded</div>
      <div class="kv-value">{{ $client->first_traded_date ? $client->first_traded_date->format('d M Y') : '—' }}</div>
    </div>
    <div class="kv-item">
      <div class="kv-label">Last Traded</div>
      <div class="kv-value">{{ $client->last_traded_date ? $client->last_traded_date->format('d M Y') : '—' }}</div>
    </div>
    <div class="kv-item">
      <div class="kv-label">Accrual Charges</div>
      <div class="kv-value text-red">₹{{ number_format($client->accrual_charges ?? 0, 2) }}</div>
    </div>
  </div>
  @if($client->deactivation_reason)
  <div class="notes-box avoid-break" style="margin-bottom:10px;">
    <strong>Remarks:</strong> {{ $client->deactivation_reason }}
  </div>
  @endif

  {{-- ═══════════════════════════════════════════
       QUESTIONNAIRE SECTION
  ═══════════════════════════════════════════ --}}
  <hr class="divider">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
    <strong style="font-size:11pt;color:#1a1a2e;">📋 Client Profiling – 25 Questions</strong>
    @if($p)
      <span class="pill pill-success">✔ Filled on {{ $p->updated_at->format('d M Y') }}</span>
    @else
      <span class="pill pill-warning">⚠ Questionnaire not yet filled</span>
    @endif
  </div>

  {{-- Section 1: Personal --}}
  <div class="section-header avoid-break">
    <div class="section-num">1</div>
    <h3>Personal & Professional Details</h3>
  </div>
  <div class="qa-grid avoid-break">
    <div class="qa-item">
      <div class="qa-num">1</div>
      <div class="qa-body">
        <div class="qa-q">Date of Birth</div>
        <div class="qa-a {{ $p?->date_of_birth ? '' : 'empty' }}">
          {{ $p?->date_of_birth ? $p->date_of_birth->format('d M Y') : 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">2</div>
      <div class="qa-body">
        <div class="qa-q">Occupation</div>
        <div class="qa-a {{ $p?->occupation ? '' : 'empty' }}">{{ $p?->occupation ?? 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">3</div>
      <div class="qa-body">
        <div class="qa-q">Company / Business Name</div>
        <div class="qa-a {{ $p?->company_name ? '' : 'empty' }}">{{ $p?->company_name ?? 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">4</div>
      <div class="qa-body">
        <div class="qa-q">Marital Status</div>
        <div class="qa-a {{ $p?->marital_status ? '' : 'empty' }}">{{ $p?->marital_status ?? 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">5</div>
      <div class="qa-body">
        <div class="qa-q">Financial Dependents</div>
        <div class="qa-a {{ $p?->dependents !== null ? '' : 'empty' }}">
          {{ $p?->dependents !== null ? $p->dependents . ' person(s)' : 'Not filled' }}</div>
      </div>
    </div>
  </div>

  {{-- Section 2: Income --}}
  <div class="section-header green avoid-break">
    <div class="section-num">2</div>
    <h3>Income & Financial Position</h3>
  </div>
  <div class="qa-grid avoid-break">
    <div class="qa-item">
      <div class="qa-num">6</div>
      <div class="qa-body">
        <div class="qa-q">Annual Income</div>
        <div class="qa-a {{ $p?->annual_income ? '' : 'empty' }}">{{ $p?->annual_income ?? 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">7</div>
      <div class="qa-body">
        <div class="qa-q">Monthly Household Expense</div>
        <div class="qa-a {{ $p?->monthly_expense ? '' : 'empty' }}">
          {{ $p?->monthly_expense ? '₹' . number_format($p->monthly_expense, 0) : 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">8</div>
      <div class="qa-body">
        <div class="qa-q">Has Ongoing Loans / EMIs?</div>
        <div class="qa-a {{ $p?->has_loans !== null ? '' : 'empty' }}">{{ $fmtBool($p?->has_loans) }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">9</div>
      <div class="qa-body">
        <div class="qa-q">Monthly Savings</div>
        <div class="qa-a {{ $p?->monthly_savings ? '' : 'empty' }}">
          {{ $p?->monthly_savings ? '₹' . number_format($p->monthly_savings, 0) : 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">10</div>
      <div class="qa-body">
        <div class="qa-q">Monthly Investment Amount</div>
        <div class="qa-a {{ $p?->monthly_investment ? '' : 'empty' }}">
          {{ $p?->monthly_investment ? '₹' . number_format($p->monthly_investment, 0) : 'Not filled' }}</div>
      </div>
    </div>
  </div>

  {{-- Section 3: Existing Investments --}}
  <div class="section-header blue avoid-break">
    <div class="section-num">3</div>
    <h3>Existing Investments</h3>
  </div>
  <div class="qa-grid avoid-break">
    <div class="qa-item">
      <div class="qa-num">11</div>
      <div class="qa-body">
        <div class="qa-q">Invests in Stock Market?</div>
        <div class="qa-a {{ $p?->invests_in_stocks !== null ? '' : 'empty' }}">{{ $fmtBool($p?->invests_in_stocks) }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">12</div>
      <div class="qa-body">
        <div class="qa-q">Equity Portfolio Value</div>
        <div class="qa-a {{ $p?->equity_portfolio_value ? '' : 'empty' }}">
          {{ $p?->equity_portfolio_value ? '₹' . number_format($p->equity_portfolio_value, 0) : 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">13</div>
      <div class="qa-body">
        <div class="qa-q">Invests in Mutual Funds?</div>
        <div class="qa-a {{ $p?->invests_in_mf !== null ? '' : 'empty' }}">{{ $fmtBool($p?->invests_in_mf) }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">14</div>
      <div class="qa-body">
        <div class="qa-q">Monthly SIP Amount</div>
        <div class="qa-a {{ $p?->monthly_sip_amount ? '' : 'empty' }}">
          {{ $p?->monthly_sip_amount ? '₹' . number_format($p->monthly_sip_amount, 0) : 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item" style="grid-column: 1 / -1;">
      <div class="qa-num">15</div>
      <div class="qa-body">
        <div class="qa-q">Other Investment Avenues</div>
        @if($p?->other_investments && count($p->other_investments))
          <div class="chip-list">
            @foreach($p->other_investments as $inv)
              <span class="chip">{{ $inv }}</span>
            @endforeach
          </div>
        @else
          <div class="qa-a empty">Not filled</div>
        @endif
      </div>
    </div>
  </div>

  {{-- Page break before section 4 --}}
  <div class="page-break"></div>

  {{-- Section 4: Trading Behaviour --}}
  <div class="section-header orange avoid-break">
    <div class="section-num">4</div>
    <h3>Trading & Investment Behaviour</h3>
  </div>
  <div class="qa-grid avoid-break">
    <div class="qa-item">
      <div class="qa-num">16</div>
      <div class="qa-body">
        <div class="qa-q">Preferred Trading Style</div>
        <div class="qa-a {{ $p?->trading_style ? '' : 'empty' }}">{{ $p?->trading_style ?? 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">17</div>
      <div class="qa-body">
        <div class="qa-q">Segments Traded In</div>
        @if($p?->trading_segments && count($p->trading_segments))
          <div class="chip-list">
            @foreach($p->trading_segments as $seg)
              <span class="chip" style="background:#1565c0;">{{ $seg }}</span>
            @endforeach
          </div>
        @else
          <div class="qa-a empty">Not filled</div>
        @endif
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">18</div>
      <div class="qa-body">
        <div class="qa-q">Uses MTF (Margin Trading)?</div>
        <div class="qa-a {{ $p?->uses_mtf !== null ? '' : 'empty' }}">{{ $fmtBool($p?->uses_mtf) }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">19</div>
      <div class="qa-body">
        <div class="qa-q">Market Experience</div>
        <div class="qa-a {{ $p?->market_experience ? '' : 'empty' }}">{{ $p?->market_experience ?? 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item" style="grid-column: 1 / -1;">
      <div class="qa-num">20</div>
      <div class="qa-body">
        <div class="qa-q">Primary Investment Objective</div>
        <div class="qa-a {{ $p?->investment_objective ? '' : 'empty' }}">{{ $p?->investment_objective ?? 'Not filled' }}</div>
      </div>
    </div>
  </div>

  {{-- Section 5: Financial Protection --}}
  <div class="section-header red avoid-break">
    <div class="section-num">5</div>
    <h3>Financial Protection & Future Requirements</h3>
  </div>
  <div class="qa-grid avoid-break">
    <div class="qa-item">
      <div class="qa-num">21</div>
      <div class="qa-body">
        <div class="qa-q">Has Life / Term Insurance?</div>
        <div class="qa-a {{ $p?->has_life_insurance !== null ? '' : 'empty' }}">{{ $fmtBool($p?->has_life_insurance) }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">22</div>
      <div class="qa-body">
        <div class="qa-q">Has Health Insurance?</div>
        <div class="qa-a {{ $p?->has_health_insurance !== null ? '' : 'empty' }}">{{ $fmtBool($p?->has_health_insurance) }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">23</div>
      <div class="qa-body">
        <div class="qa-q">Biggest Financial Goal</div>
        <div class="qa-a {{ $p?->financial_goal ? '' : 'empty' }}">{{ $p?->financial_goal ?? 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item">
      <div class="qa-num">24</div>
      <div class="qa-body">
        <div class="qa-q">Interested in SIP / Lump Sum?</div>
        <div class="qa-a {{ $p?->interested_in_sip_lumpsum ? '' : 'empty' }}">{{ $p?->interested_in_sip_lumpsum ?? 'Not filled' }}</div>
      </div>
    </div>
    <div class="qa-item" style="grid-column: 1 / -1;">
      <div class="qa-num">25</div>
      <div class="qa-body">
        <div class="qa-q">Interested in Complimentary Portfolio Review?</div>
        <div class="qa-a {{ $p?->interested_in_review ? '' : 'empty' }}">{{ $p?->interested_in_review ?? 'Not filled' }}</div>
      </div>
    </div>
  </div>

  @if($p?->notes)
  <div class="notes-box avoid-break" style="margin-top:10px;">
    <strong>Advisor Notes:</strong> {{ $p->notes }}
  </div>
  @endif

  {{-- ── MTF Account ── --}}
  @if($mtf)
  <hr class="divider">
  <div class="section-header avoid-break">
    <div class="section-num">★</div>
    <h3>Margin Trading Facility (MTF) Account</h3>
  </div>
  <div class="kv-grid col4 avoid-break">
    <div class="kv-item">
      <div class="kv-label">MTF Book Size</div>
      <div class="kv-value money">₹{{ number_format($mtf->mtf_book_size, 2) }}</div>
    </div>
    <div class="kv-item">
      <div class="kv-label">Commission Earned</div>
      <div class="kv-value money">₹{{ number_format($mtf->commission_earned, 2) }}</div>
    </div>
  </div>
  @endif

  {{-- ── Revenue History ── --}}
  @if($revenues->count())
  <hr class="divider">
  <div class="section-header green avoid-break">
    <div class="section-num">₹</div>
    <h3>Revenue & Commission History (Last {{ $revenues->count() }} Records)</h3>
  </div>
  <table class="pdf-table avoid-break">
    <thead>
      <tr>
        <th>Report Date</th>
        <th class="text-right">Gross Revenue</th>
        <th class="text-right">Your Share</th>
        <th class="text-right">Angel Share</th>
        <th class="text-right">Normal Brokerage</th>
        <th class="text-right">Additional Brokerage</th>
      </tr>
    </thead>
    <tbody>
      @foreach($revenues as $rev)
      <tr>
        <td>{{ date('d M Y', strtotime($rev->report_date)) }}</td>
        <td class="text-right">₹{{ number_format($rev->gross_revenue, 2) }}</td>
        <td class="text-right text-green">₹{{ number_format($rev->your_share, 2) }}</td>
        <td class="text-right">₹{{ number_format($rev->angels_share, 2) }}</td>
        <td class="text-right">₹{{ number_format($rev->normal_brokerage, 2) }}</td>
        <td class="text-right">₹{{ number_format($rev->additional_brokerage, 2) }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif

  {{-- ── DP Holdings ── --}}
  @if($dpHoldings->count())
  <hr class="divider">
  <div class="section-header blue avoid-break">
    <div class="section-num">📈</div>
    <h3>Stock DP Holdings ({{ $dpHoldings->count() }} scrips)</h3>
  </div>
  <table class="pdf-table avoid-break">
    <thead>
      <tr>
        <th>Scrip Name</th>
        <th>ISIN</th>
        <th class="text-right">Holding Qty</th>
        <th class="text-right">Free Qty</th>
        <th class="text-right">Holding Value</th>
      </tr>
    </thead>
    <tbody>
      @foreach($dpHoldings as $dp)
      <tr>
        <td><strong>{{ $dp->scrip_name ?? 'N/A' }}</strong></td>
        <td class="text-mono">{{ $dp->isin }}</td>
        <td class="text-right">{{ number_format($dp->holding_quantity, 2) }}</td>
        <td class="text-right text-green">{{ number_format($dp->free_quantity, 2) }}</td>
        <td class="text-right"><strong>₹{{ number_format($dp->holding_value, 2) }}</strong></td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif

  {{-- ── MF Holdings ── --}}
  @if($mfHoldings->count())
  <hr class="divider">
  <div class="section-header orange avoid-break">
    <div class="section-num">🥧</div>
    <h3>Mutual Fund Holdings ({{ $mfHoldings->count() }} schemes)</h3>
  </div>
  <table class="pdf-table avoid-break">
    <thead>
      <tr>
        <th>Fund / Scheme</th>
        <th>Folio No.</th>
        <th class="text-right">Invested</th>
        <th class="text-right">Current Value</th>
        <th class="text-right">Unrealized P&L</th>
      </tr>
    </thead>
    <tbody>
      @foreach($mfHoldings as $mf)
      <tr>
        <td><strong>{{ $mf->fund_name ?? 'N/A' }}</strong></td>
        <td class="text-mono">{{ $mf->folio_number ?? '—' }}</td>
        <td class="text-right">₹{{ number_format($mf->invested_value, 2) }}</td>
        <td class="text-right">₹{{ number_format($mf->current_value, 2) }}</td>
        <td class="text-right {{ $mf->unrealized_pnl >= 0 ? 'text-green' : 'text-red' }}">
          ₹{{ number_format($mf->unrealized_pnl, 2) }}
        </td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif

  {{-- ── Footer ── --}}
  <div class="pdf-footer">
    <div>
      <div class="watermark">Matsya Financial Services</div>
      <div>SEBI Registered Sub-Broker · Angel One Partner</div>
      <div style="margin-top:4px;color:#ccc;">This document is confidential and intended solely for internal use.</div>
    </div>
    <div class="signature-block">
      <div class="signature-line">Authorized Signature</div>
      <div>Relationship Manager</div>
      <div style="color:#ccc;font-size:7pt;">{{ $generatedAt }}</div>
    </div>
  </div>

</div>{{-- /.pdf-page --}}

<script>
  // Auto-trigger print dialog when opened via download link
  window.addEventListener('load', function () {
    if (window.location.search.includes('print=1')) {
      setTimeout(function () { window.print(); }, 500);
    }
  });
</script>
</body>
</html>
