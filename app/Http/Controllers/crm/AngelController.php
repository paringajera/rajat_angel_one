<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Angel\AngelClient;
use App\Models\Angel\AngelMtfClient;
use App\Models\Angel\AngelDpHolding;
use App\Models\Angel\AngelMfHolding;
use App\Models\Angel\AngelRevenueDrilldown;
use App\Models\Angel\AngelIpo;
use App\Models\Angel\AngelClientProfile;
use App\Models\Angel\AngelClientFollowup;
use App\Services\AngelExcelParser;
use App\Services\Gupshup\WhatsAppTemplateService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class AngelController extends Controller
{
    protected $parser;

    public function __construct(AngelExcelParser $parser)
    {
        $this->parser = $parser;
    }

    /**
     * Return assigned Angel client codes for non-admin users, or null for admins (unrestricted).
     */
    protected function scopedClientCodes(): ?array
    {
        $user = Auth::user();
        if (!$user || $user->isAdmin()) {
            return null;
        }

        return $user->assignedAngelClientCodes();
    }

    /**
     * Scope an Eloquent query to the logged-in user's assigned Angel client codes when non-admin.
     */
    protected function applyClientScope($query, string $column = 'client_code')
    {
        $codes = $this->scopedClientCodes();
        if ($codes !== null) {
            $query->whereIn($column, !empty($codes) ? $codes : ['__NONE__']);
        }

        return $query;
    }

    /**
     * Abort with 403 if a non-admin user tries to access an unassigned Angel client.
     */
    protected function authorizeClientCode(string $clientCode): void
    {
        $codes = $this->scopedClientCodes();
        if ($codes !== null && !in_array($clientCode, $codes, true)) {
            abort(403, 'You do not have access to this client.');
        }
    }

    /**
     * Dashboard / Overview
     */
    public function dashboard()
    {
        $totalClients = $this->applyClientScope(AngelClient::query())->count();
        $activeMtfBookSize = $this->applyClientScope(AngelMtfClient::query())->sum('mtf_book_size');
        $equityAum = $this->applyClientScope(AngelClient::query())->sum('equity_aum');
        $mfAum = $this->applyClientScope(AngelClient::query())->sum('mf_aum');
        $totalAum = $equityAum + $mfAum;

        $totalYourShare = $this->applyClientScope(AngelRevenueDrilldown::query())->sum('your_share');
        $totalAngelsShare = $this->applyClientScope(AngelRevenueDrilldown::query())->sum('angels_share');
        $totalGrossRevenue = $this->applyClientScope(AngelRevenueDrilldown::query())->sum('gross_revenue');
        $totalMtfCommission = $this->applyClientScope(AngelMtfClient::query())->sum('commission_earned');

        $recentClients = $this->applyClientScope(AngelClient::query())->orderBy('updated_at', 'desc')->take(8)->get();
        $recentRevenues = $this->applyClientScope(AngelRevenueDrilldown::query())->orderBy('updated_at', 'desc')->take(6)->get();

        $mtfCount = $this->applyClientScope(AngelMtfClient::query())->count();
        $dpCount = $this->applyClientScope(AngelDpHolding::query())->count();
        $mfCount = $this->applyClientScope(AngelMfHolding::query())->count();
        $revenueCount = $this->applyClientScope(AngelRevenueDrilldown::query())->count();

        return view('content.angel.dashboard', compact(
            'totalClients',
            'activeMtfBookSize',
            'equityAum',
            'mfAum',
            'totalAum',
            'totalYourShare',
            'totalAngelsShare',
            'totalGrossRevenue',
            'totalMtfCommission',
            'recentClients',
            'recentRevenues',
            'mtfCount',
            'dpCount',
            'mfCount',
            'revenueCount'
        ));
    }

    /**
     * Clients List & MTF Clients List
     */
    public function clients(Request $request)
    {
        $tab = $request->get('tab', 'all');
        $search = $request->get('search');
        $status = $request->get('status');

        $clientsQuery = $this->applyClientScope(AngelClient::query());
        if ($search) {
            $clientsQuery->where(function ($q) use ($search) {
                $q->where('client_code', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('exchange', 'like', "%{$search}%");
            });
        }
        if ($status) {
            $clientsQuery->where('status', $status);
        }
        $clients = $clientsQuery->orderBy('client_name')->paginate(15, ['*'], 'clients_page')->withQueryString();

        $mtfQuery = $this->applyClientScope(AngelMtfClient::query());
        if ($search) {
            $mtfQuery->where(function ($q) use ($search) {
                $q->where('client_code', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%");
            });
        }
        $mtfClients = $mtfQuery->orderBy('mtf_book_size', 'desc')->paginate(15, ['*'], 'mtf_page')->withQueryString();

        $statusList = $this->applyClientScope(AngelClient::query())->distinct()->whereNotNull('status')->pluck('status');

        return view('content.angel.clients', compact('clients', 'mtfClients', 'tab', 'search', 'status', 'statusList'));
    }

    /**
     * Holdings (DP Holdings & Mutual Funds)
     */
    public function holdings(Request $request)
    {
        $tab = $request->get('tab', 'dp');
        $search = $request->get('search');

        $dpQuery = $this->applyClientScope(AngelDpHolding::query());
        if ($search) {
            $dpQuery->where(function ($q) use ($search) {
                $q->where('client_code', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%")
                    ->orWhere('scrip_name', 'like', "%{$search}%")
                    ->orWhere('isin', 'like', "%{$search}%");
            });
        }
        $dpHoldings = $dpQuery->orderBy('holding_value', 'desc')->paginate(15, ['*'], 'dp_page')->withQueryString();

        $mfQuery = $this->applyClientScope(AngelMfHolding::query());
        if ($search) {
            $mfQuery->where(function ($q) use ($search) {
                $q->where('client_code', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%")
                    ->orWhere('fund_name', 'like', "%{$search}%")
                    ->orWhere('isin', 'like', "%{$search}%");
            });
        }
        $mfHoldings = $mfQuery->orderBy('current_value', 'desc')->paginate(15, ['*'], 'mf_page')->withQueryString();

        return view('content.angel.holdings', compact('dpHoldings', 'mfHoldings', 'tab', 'search'));
    }

    /**
     * Revenue Reports
     */
    public function revenue(Request $request)
    {
        $search = $request->get('search');

        $query = $this->applyClientScope(AngelRevenueDrilldown::query());
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('client_code', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%");
            });
        }

        $revenues = $query->orderBy('gross_revenue', 'desc')->paginate(15)->withQueryString();

        $totals = [
            'normal_brokerage' => $this->applyClientScope(AngelRevenueDrilldown::query())->sum('normal_brokerage'),
            'additional_brokerage' => $this->applyClientScope(AngelRevenueDrilldown::query())->sum('additional_brokerage'),
            'itrade_brokerage' => $this->applyClientScope(AngelRevenueDrilldown::query())->sum('itrade_brokerage'),
            'itrade_charges' => $this->applyClientScope(AngelRevenueDrilldown::query())->sum('itrade_charges'),
            'gross_revenue' => $this->applyClientScope(AngelRevenueDrilldown::query())->sum('gross_revenue'),
            'your_share' => $this->applyClientScope(AngelRevenueDrilldown::query())->sum('your_share'),
            'angels_share' => $this->applyClientScope(AngelRevenueDrilldown::query())->sum('angels_share'),
        ];

        return view('content.angel.revenue', compact('revenues', 'totals', 'search'));
    }

    /**
     * Data Import Center View
     */
    public function import()
    {
        $stats = [
            'clients_count' => AngelClient::count(),
            'mtf_count' => AngelMtfClient::count(),
            'dp_count' => AngelDpHolding::count(),
            'mf_count' => AngelMfHolding::count(),
            'revenue_count' => AngelRevenueDrilldown::count(),
        ];

        return view('content.angel.import', compact('stats'));
    }

    /**
     * Handle File Upload & Automated Header-Detection Parser
     */
    public function upload(Request $request)
    {
        $request->validate([
            'report_file' => 'required|file|max:51200', // 50MB
            'report_type' => 'nullable|string',
        ]);

        try {
            $file = $request->file('report_file');
            $filePath = $file->getRealPath();

            $parsedData = $this->parser->parseFile($filePath);
            $normalizedHeaders = $parsedData['normalized_headers'];
            $rows = $parsedData['rows'];

            if (empty($rows)) {
                return back()->with('error', 'The uploaded file is empty or contains no data rows.');
            }

            // Detect report type if not provided or set to 'auto'
            $reportType = $request->input('report_type');
            if (empty($reportType) || $reportType === 'auto') {
                $reportType = $this->parser->detectReportType($normalizedHeaders);
            }

            if (!$reportType) {
                return back()->with('error', 'Could not auto-detect report type. Please select the report type explicitly from the dropdown and try again.');
            }

            $result = $this->processRows($reportType, $rows);

            $message = sprintf(
                "Successfully processed %s! Parsed: %d rows | Inserted: %d | Updated: %d",
                ucwords(str_replace('_', ' ', $reportType)),
                count($rows),
                $result['inserted'],
                $result['updated']
            );

            if (!empty($result['errors'])) {
                $message .= sprintf(" | Validation Errors: %d", count($result['errors']));
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'report_type' => $reportType,
                    'total_rows' => count($rows),
                    'inserted' => $result['inserted'],
                    'updated' => $result['updated'],
                    'errors' => $result['errors'],
                ]);
            }

            return redirect()->route('angel.import')->with('success', $message);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Upload failed: ' . $e->getMessage(),
                ], 500);
            }
            return back()->with('error', 'Upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Process & Upsert rows based on report type
     */
    protected function processRows(string $reportType, array $rows): array
    {
        $inserted = 0;
        $updated = 0;
        $errors = [];

        DB::beginTransaction();

        try {
            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2; // Accounting for header row
                $clientCode = $this->extractVal($row, ['client_code', 'clientcode', 'party_code', 'code', 'client_id']);

                if (empty($clientCode)) {
                    $errors[] = "Row {$rowNumber}: Missing client_code.";
                    continue;
                }

                $clientCode = strtoupper(trim($clientCode));
                $clientName = $this->extractVal($row, ['client_name', 'clientname', 'name', 'party_name']);

                switch ($reportType) {
                    case 'clients':
                        $clientData = [
                            'client_name' => $clientName,
                            'mobile' => $this->extractVal($row, ['mobile', 'mobile_number', 'mobile_no', 'phone', 'phone_number', 'contact', 'contact_number']),
                            'status' => $this->extractVal($row, ['status', 'client_status']),
                            'subscriptions' => $this->extractVal($row, ['subscriptions', 'subscription']),
                            'pan_aadhaar_seeded' => $this->extractVal($row, ['pan_aadhaar_seeded', 'panaadhaar_seeded', 'pan_aadhaar']),
                            'equity_aum' => $this->parser->cleanDecimal($this->extractVal($row, ['equity_aum', 'equityaum'])),
                            'mf_aum' => $this->parser->cleanDecimal($this->extractVal($row, ['mf_aum', 'mfaum'])),
                            'ledger_balance' => $this->parser->cleanDecimal($this->extractVal($row, ['ledger_balance', 'ledgerbalance'])),
                            'accrual_charges' => $this->parser->cleanDecimal($this->extractVal($row, ['accrual_charges', 'accrualcharges'])),
                            'first_traded_date' => $this->parser->cleanDate($this->extractVal($row, ['first_traded_date', 'firsttradeddate'])),
                            'last_traded_date' => $this->parser->cleanDate($this->extractVal($row, ['last_traded_date', 'lasttradeddate'])),
                            'client_code_generation_date' => $this->parser->cleanDateTime($this->extractVal($row, ['client_code_generation_date', 'clientcodegenerationdate'])),
                            'exchange' => $this->extractVal($row, ['exchange']),
                            'segment' => $this->extractVal($row, ['segment']),
                            'intraday' => $this->extractVal($row, ['intraday']),
                            'new_poa' => $this->extractVal($row, ['new_poa', 'poa']),
                            'ddpi_status' => $this->extractVal($row, ['ddpi_status', 'ddpi']),
                            'amc_scheme' => $this->extractVal($row, ['amc_scheme', 'amcscheme']),
                            'account_type' => $this->extractVal($row, ['account_type', 'accounttype']),
                            'deactivation_reason' => $this->extractVal($row, ['deactivation_reason', 'deactivationreason']),
                            'nominee_added' => $this->extractVal($row, ['nominee_added', 'nomineeadded']),
                        ];

                        $existing = AngelClient::where('client_code', $clientCode)->first();
                        if ($existing) {
                            $existing->update($clientData);
                            $updated++;
                        } else {
                            AngelClient::create(array_merge(['client_code' => $clientCode], $clientData));
                            $inserted++;
                        }
                        break;

                    case 'mtf_clients':
                        $mtfData = [
                            'client_name' => $clientName,
                            'mtf_book_size' => $this->parser->cleanDecimal($this->extractVal($row, ['mtf_book_size', 'mtfbooksize', 'book_size'])),
                            'commission_earned' => $this->parser->cleanDecimal($this->extractVal($row, ['commission_earned', 'commissionearned', 'commission'])),
                        ];

                        $existingMtf = AngelMtfClient::where('client_code', $clientCode)->first();
                        if ($existingMtf) {
                            $existingMtf->update($mtfData);
                            $updated++;
                        } else {
                            AngelMtfClient::create(array_merge(['client_code' => $clientCode], $mtfData));
                            $inserted++;
                        }

                        // Also update or ensure client exists in master clients
                        $masterClient = AngelClient::where('client_code', $clientCode)->first();
                        if (!$masterClient) {
                            AngelClient::create([
                                'client_code' => $clientCode,
                                'client_name' => $clientName,
                            ]);
                        }
                        break;

                    case 'dp_holdings':
                        $isin = $this->extractVal($row, ['isin']);
                        $scripName = $this->extractVal($row, ['scrip_name', 'scripname', 'symbol', 'scrip']);

                        $dpData = [
                            'depository_id' => $this->extractVal($row, ['depository_id', 'depositoryid', 'dp_id']),
                            'client_name' => $clientName,
                            'isin' => $isin,
                            'scrip_name' => $scripName,
                            'holding_quantity' => $this->parser->cleanDecimal($this->extractVal($row, ['holding_quantity', 'holdingquantity', 'qty'])),
                            'free_quantity' => $this->parser->cleanDecimal($this->extractVal($row, ['free_quantity', 'freequantity'])),
                            'freeze_quantity' => $this->parser->cleanDecimal($this->extractVal($row, ['freeze_quantity', 'freezequantity'])),
                            'pledge_quantity' => $this->parser->cleanDecimal($this->extractVal($row, ['pledge_quantity', 'pledgequantity'])),
                            'safe_keeping_quantity' => $this->parser->cleanDecimal($this->extractVal($row, ['safe_keeping_quantity', 'safekeepingquantity'])),
                            'lockin_quantity' => $this->parser->cleanDecimal($this->extractVal($row, ['lockin_quantity', 'lockinquantity'])),
                            'holding_value' => $this->parser->cleanDecimal($this->extractVal($row, ['holding_value', 'holdingvalue', 'value'])),
                        ];

                        $existingDp = AngelDpHolding::where('client_code', $clientCode)
                            ->where(function ($q) use ($isin, $scripName) {
                                if ($isin)
                                    $q->where('isin', $isin);
                                elseif ($scripName)
                                    $q->where('scrip_name', $scripName);
                            })->first();

                        if ($existingDp) {
                            $existingDp->update($dpData);
                            $updated++;
                        } else {
                            AngelDpHolding::create(array_merge(['client_code' => $clientCode], $dpData));
                            $inserted++;
                        }
                        break;

                    case 'mutual_fund_holdings':
                        $schemeCode = $this->extractVal($row, ['scheme_code', 'schemecode']);
                        $isin = $this->extractVal($row, ['isin']);
                        $fundName = $this->extractVal($row, ['fund_name', 'fundname', 'scheme_name']);

                        $mfData = [
                            'client_name' => $clientName,
                            'scheme_code' => $schemeCode,
                            'fund_name' => $fundName,
                            'isin' => $isin,
                            'units' => $this->parser->cleanDecimal($this->extractVal($row, ['units', 'total_units'])),
                            'invested_value' => $this->parser->cleanDecimal($this->extractVal($row, ['invested_value', 'investedvalue', 'cost_value'])),
                            'current_value' => $this->parser->cleanDecimal($this->extractVal($row, ['current_value', 'currentvalue', 'market_value'])),
                            'average_purchase_price' => $this->parser->cleanDecimal($this->extractVal($row, ['average_purchase_price', 'averagepurchaseprice', 'avg_nav'])),
                            'unrealized_pnl' => $this->parser->cleanDecimal($this->extractVal($row, ['unrealized_pnl', 'unrealizedpnl', 'pnl'])),
                            'unrealized_pnl_percentage' => $this->parser->cleanDecimal($this->extractVal($row, ['unrealized_pnl_percentage', 'unrealizedpnlpercentage', 'pnl_percent', 'pnl_pct'])),
                        ];

                        $existingMf = AngelMfHolding::where('client_code', $clientCode)
                            ->where(function ($q) use ($schemeCode, $isin, $fundName) {
                                if ($schemeCode)
                                    $q->where('scheme_code', $schemeCode);
                                elseif ($isin)
                                    $q->where('isin', $isin);
                                elseif ($fundName)
                                    $q->where('fund_name', $fundName);
                            })->first();

                        if ($existingMf) {
                            $existingMf->update($mfData);
                            $updated++;
                        } else {
                            AngelMfHolding::create(array_merge(['client_code' => $clientCode], $mfData));
                            $inserted++;
                        }
                        break;

                    case 'revenue_drilldowns':
                        $reportDate = $this->parser->cleanDateTime($this->extractVal($row, ['report_date', 'date', 'as_on_date']));

                        $revenueData = [
                            'client_name' => $clientName,
                            'normal_brokerage' => $this->parser->cleanDecimal($this->extractVal($row, ['normal_brokerage', 'normalbrokerage'])),
                            'additional_brokerage' => $this->parser->cleanDecimal($this->extractVal($row, ['additional_brokerage', 'additionalbrokerage'])),
                            'itrade_brokerage' => $this->parser->cleanDecimal($this->extractVal($row, ['itrade_brokerage', 'itradebrokerage'])),
                            'itrade_charges' => $this->parser->cleanDecimal($this->extractVal($row, ['itrade_charges', 'itradecharges'])),
                            'gross_revenue' => $this->parser->cleanDecimal($this->extractVal($row, ['gross_revenue', 'grossrevenue'])),
                            'your_share' => $this->parser->cleanDecimal($this->extractVal($row, ['your_share', 'yourshare', 'sub_broker_share'])),
                            'angels_share' => $this->parser->cleanDecimal($this->extractVal($row, ['angels_share', 'angel_share', 'angelsshare', 'broker_share'])),
                            'report_date' => $reportDate ?? now(),
                        ];

                        $existingRev = AngelRevenueDrilldown::where('client_code', $clientCode)
                            ->where('report_date', $reportDate ?? now()->format('Y-m-d'))
                            ->first();

                        if ($existingRev) {
                            $existingRev->update($revenueData);
                            $updated++;
                        } else {
                            AngelRevenueDrilldown::create(array_merge(['client_code' => $clientCode], $revenueData));
                            $inserted++;
                        }
                        break;
                }
            }

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }

        return [
            'inserted' => $inserted,
            'updated' => $updated,
            'errors' => $errors,
        ];
    }

    /**
     * Helper to extract value from row array matching key candidates
     */
    protected function extractVal(array $row, array $candidates): ?string
    {
        foreach ($candidates as $cand) {
            $normCand = $this->parser->normalizeHeader($cand);
            if (isset($row[$normCand]) && $row[$normCand] !== null && $row[$normCand] !== '') {
                return (string) $row[$normCand];
            }
        }
        return null;
    }

    /**
     * Fetch & Ingest Client Data from Google Sheet (without Google API)
     */
    public function syncGoogleSheet(Request $request)
    {
        $sheetUrl = $request->input('sheet_url', 'https://docs.google.com/spreadsheets/d/1kgkx_ccLvwsCNmQerqJr3yF6UsXgEwiKksobDBd8Gqs/edit?gid=0#gid=0');

        $spreadsheetId = null;
        $gid = '0';

        if (preg_match('/\/d\/([a-zA-Z0-9-_]+)/', $sheetUrl, $matches)) {
            $spreadsheetId = $matches[1];
        }
        if (preg_match('/[?&]gid=([0-9]+)/', $sheetUrl, $matches)) {
            $gid = $matches[1];
        }

        if (!$spreadsheetId) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid Google Sheet URL format. Please provide a valid Google Sheet URL.',
            ], 422);
        }

        $exportUrls = [
            "https://docs.google.com/spreadsheets/d/{$spreadsheetId}/export?format=csv&gid={$gid}",
            "https://docs.google.com/spreadsheets/d/{$spreadsheetId}/gviz/tq?tqx=out:csv&gid={$gid}",
            "https://docs.google.com/spreadsheets/d/{$spreadsheetId}/pub?output=csv&gid={$gid}",
        ];

        $csvContent = null;
        $lastErrorMessage = null;

        foreach ($exportUrls as $url) {
            try {
                $response = Http::withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Accept' => 'text/csv,text/plain,*/*',
                ])->withOptions([
                            'allow_redirects' => true,
                            'verify' => false,
                            'timeout' => 15,
                        ])->get($url);

                $body = $response->body();
                if ($response->successful() && !empty($body) && !str_contains(strtolower($body), '<html') && !str_contains(strtolower($body), '<script')) {
                    $csvContent = $body;
                    break;
                }
            } catch (Exception $e) {
                $lastErrorMessage = $e->getMessage();
            }
        }

        if (!$csvContent) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unable to fetch data from Google Sheet. If your sheet requires login, please set sharing access to "Anyone with the link can view" or publish to web (File -> Share -> Publish to web as CSV).',
            ], 400);
        }

        $parsed = $this->parser->parseCsvString($csvContent);

        if (empty($parsed['rows'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'No client rows found in the fetched Google Sheet data.',
            ], 422);
        }

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $newClients = [];

        DB::beginTransaction();
        try {
            foreach ($parsed['rows'] as $row) {
                $clientCode = $this->extractVal($row, ['client_code', 'clientcode', 'code', 'party_code']);
                if (!$clientCode) {
                    $skipped++;
                    continue;
                }

                $clientName = $this->extractVal($row, ['client_name', 'clientname', 'name', 'party_name']);

                $clientData = [
                    'client_name' => $clientName,
                    'mobile' => $this->extractVal($row, ['mobile', 'mobile_number', 'mobile_no', 'phone', 'phone_number', 'contact', 'contact_number']),
                    'status' => $this->extractVal($row, ['status', 'client_status']),
                    'subscriptions' => $this->extractVal($row, ['subscriptions', 'subscription']),
                    'pan_aadhaar_seeded' => $this->extractVal($row, ['pan_aadhaar_seeded', 'panaadhaar_seeded', 'pan_aadhaar']),
                    'equity_aum' => $this->parser->cleanDecimal($this->extractVal($row, ['equity_aum', 'equityaum'])),
                    'mf_aum' => $this->parser->cleanDecimal($this->extractVal($row, ['mf_aum', 'mfaum'])),
                    'ledger_balance' => $this->parser->cleanDecimal($this->extractVal($row, ['ledger_balance', 'ledgerbalance'])),
                    'accrual_charges' => $this->parser->cleanDecimal($this->extractVal($row, ['accrual_charges', 'accrualcharges'])),
                    'first_traded_date' => $this->parser->cleanDate($this->extractVal($row, ['first_traded_date', 'firsttradeddate'])),
                    'last_traded_date' => $this->parser->cleanDate($this->extractVal($row, ['last_traded_date', 'lasttradeddate'])),
                    'client_code_generation_date' => $this->parser->cleanDateTime($this->extractVal($row, ['client_code_generation_date', 'clientcodegenerationdate'])),
                    'exchange' => $this->extractVal($row, ['exchange']),
                    'segment' => $this->extractVal($row, ['segment']),
                    'intraday' => $this->extractVal($row, ['intraday']),
                    'new_poa' => $this->extractVal($row, ['new_poa', 'poa']),
                    'ddpi_status' => $this->extractVal($row, ['ddpi_status', 'ddpi']),
                    'amc_scheme' => $this->extractVal($row, ['amc_scheme', 'amcscheme']),
                    'account_type' => $this->extractVal($row, ['account_type', 'accounttype']),
                    'deactivation_reason' => $this->extractVal($row, ['deactivation_reason', 'deactivationreason']),
                    'nominee_added' => $this->extractVal($row, ['nominee_added', 'nomineeadded']),
                ];

                $existing = AngelClient::where('client_code', $clientCode)->first();
                if ($existing) {
                    $existing->update($clientData);
                    $updated++;
                } else {
                    $newEntry = AngelClient::create(array_merge(['client_code' => $clientCode], $clientData));
                    $inserted++;
                    $newClients[] = [
                        'id' => $newEntry->id,
                        'client_code' => $clientCode,
                        'client_name' => $clientName,
                        'mobile' => $clientData['mobile'],
                    ];
                }
            }

            DB::commit();

            // Auto-send WhatsApp Welcome message to newly added clients
            $whatsappSent = 0;
            $whatsappFailed = 0;
            $whatsappSkipped = 0;
            $whatsappDetails = [];

            if (!empty($newClients)) {
                $templateService = app(WhatsAppTemplateService::class);
                foreach ($newClients as $newC) {
                    if (empty($newC['mobile'])) {
                        $whatsappSkipped++;
                        continue;
                    }

                    try {
                        $res = $templateService->sendWelcomeClientMessage(
                            (string) ($newC['client_name'] ?? 'Client'),
                            (string) $newC['client_code'],
                            (string) $newC['mobile']
                        );

                        if (($res['status'] ?? '') === 'success') {
                            $whatsappSent++;
                            AngelClient::where('id', $newC['id'])->update(['welcome_whatsapp_sent_at' => now()]);
                            $whatsappDetails[] = [
                                'client_code' => $newC['client_code'],
                                'client_name' => $newC['client_name'],
                                'phone' => $newC['mobile'],
                                'status' => 'success',
                            ];
                        } elseif (($res['status'] ?? '') === 'skipped') {
                            $whatsappSkipped++;
                        } else {
                            $whatsappFailed++;
                            $whatsappDetails[] = [
                                'client_code' => $newC['client_code'],
                                'client_name' => $newC['client_name'],
                                'phone' => $newC['mobile'],
                                'status' => 'failed',
                                'error' => $res['message'] ?? 'Failed to send WhatsApp',
                            ];
                        }
                    } catch (Exception $we) {
                        Log::error("Failed to auto-send welcome WhatsApp to {$newC['client_code']}: " . $we->getMessage());
                        $whatsappFailed++;
                    }
                }
            }

            $message = "Successfully fetched & inserted into DB! Inserted: {$inserted}, Updated: {$updated}, Skipped: {$skipped}.";
            if ($inserted > 0) {
                $message .= " Welcome WhatsApp: {$whatsappSent} sent";
                if ($whatsappFailed > 0) {
                    $message .= ", {$whatsappFailed} failed";
                }
                if ($whatsappSkipped > 0) {
                    $message .= ", {$whatsappSkipped} skipped (no valid phone)";
                }
                $message .= ".";
            }

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'inserted' => $inserted,
                'updated' => $updated,
                'skipped' => $skipped,
                'whatsapp_sent' => $whatsappSent,
                'whatsapp_failed' => $whatsappFailed,
                'whatsapp_skipped' => $whatsappSkipped,
                'whatsapp_details' => $whatsappDetails,
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Database ingestion error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Send or resend Welcome WhatsApp message to a specific client
     */
    public function sendWelcomeWhatsApp(Request $request, $id)
    {
        $client = AngelClient::where('id', $id)->orWhere('client_code', $id)->firstOrFail();
        $this->authorizeClientCode($client->client_code);

        if (empty($client->mobile)) {
            return response()->json([
                'status' => 'error',
                'message' => "Client {$client->client_code} has no mobile number registered.",
            ], 422);
        }

        $templateService = app(WhatsAppTemplateService::class);
        $res = $templateService->sendWelcomeClientMessage(
            (string) ($client->client_name ?: 'Client'),
            (string) $client->client_code,
            (string) $client->mobile
        );

        if (($res['status'] ?? '') === 'success') {
            $client->update(['welcome_whatsapp_sent_at' => now()]);
            return response()->json([
                'status' => 'success',
                'message' => "Welcome WhatsApp message sent successfully to {$client->client_name} ({$client->mobile})!",
                'welcome_whatsapp_sent_at' => $client->welcome_whatsapp_sent_at ? $client->welcome_whatsapp_sent_at->format('d M Y, h:i A') : now()->format('d M Y, h:i A'),
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => "Failed to send WhatsApp: " . ($res['message'] ?? 'Gateway rejected message'),
            'details' => $res,
        ], 422);
    }

    /**
     * Update client profile details (Client Code is uneditable)
     */
    public function updateClient(Request $request, $id)
    {
        $client = AngelClient::where('id', $id)->orWhere('client_code', $id)->firstOrFail();
        $this->authorizeClientCode($client->client_code);

        $validated = $request->validate([
            'client_name' => 'nullable|string|max:255',
            'mobile' => 'nullable|string|max:50',
            'status' => 'nullable|string|max:100',
            'subscriptions' => 'nullable|string|max:255',
            'pan_aadhaar_seeded' => 'nullable|string|max:100',
            'equity_aum' => 'nullable|numeric',
            'mf_aum' => 'nullable|numeric',
            'ledger_balance' => 'nullable|numeric',
            'accrual_charges' => 'nullable|numeric',
            'first_traded_date' => 'nullable|date',
            'last_traded_date' => 'nullable|date',
            'client_code_generation_date' => 'nullable',
            'exchange' => 'nullable|string|max:100',
            'segment' => 'nullable|string|max:100',
            'intraday' => 'nullable|string|max:100',
            'new_poa' => 'nullable|string|max:100',
            'ddpi_status' => 'nullable|string|max:100',
            'amc_scheme' => 'nullable|string|max:255',
            'account_type' => 'nullable|string|max:100',
            'deactivation_reason' => 'nullable|string',
            'nominee_added' => 'nullable|string|max:100',
        ]);

        // Explicitly exclude client_code from update
        $client->update($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => "Client profile {$client->client_code} updated successfully!",
                'client' => $client
            ]);
        }

        return redirect()->back()->with('success', "Client profile {$client->client_code} updated successfully!");
    }

    /**
     * Display dedicated full-page Client Profile View
     */
    public function showClient($id)
    {
        $client = AngelClient::where('id', $id)->orWhere('client_code', $id)->firstOrFail();
        $this->authorizeClientCode($client->client_code);

        $mtf = AngelMtfClient::where('client_code', $client->client_code)->first();
        $dpHoldings = AngelDpHolding::where('client_code', $client->client_code)->get();
        $mfHoldings = AngelMfHolding::where('client_code', $client->client_code)->get();
        $revenues = AngelRevenueDrilldown::where('client_code', $client->client_code)->orderBy('report_date', 'desc')->get();
        $clientProfile = AngelClientProfile::where('client_code', $client->client_code)->first();
        $followups = AngelClientFollowup::with('creator')
            ->where('client_code', $client->client_code)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('content.angel.show-client', compact('client', 'mtf', 'dpHoldings', 'mfHoldings', 'revenues', 'clientProfile', 'followups'));
    }

    /**
     * Store a new Followup / Meeting / Note for an Angel client
     */
    public function storeClientFollowup(Request $request, $id)
    {
        $client = AngelClient::where('id', $id)->orWhere('client_code', $id)->firstOrFail();
        $this->authorizeClientCode($client->client_code);

        $validated = $request->validate([
            'entry_type'         => 'required|in:Note,Meeting,Call,Follow-up',
            'title'              => 'nullable|string|max:255',
            'note'               => 'required|string|max:5000',
            'followup_date'      => 'nullable|date',
            'followup_time'      => 'nullable|string|max:20',
            'next_followup_date' => 'nullable|date',
            'status'             => 'nullable|in:Completed,Scheduled,Pending',
        ]);

        $isNote = $validated['entry_type'] === 'Note';

        AngelClientFollowup::create([
            'client_code'        => $client->client_code,
            'entry_type'         => $validated['entry_type'],
            'title'              => $validated['title'] ?? null,
            'note'               => $validated['note'],
            'followup_date'      => $isNote ? null : ($validated['followup_date'] ?? null),
            'followup_time'      => $isNote ? null : ($validated['followup_time'] ?? null),
            'next_followup_date' => $isNote ? null : ($validated['next_followup_date'] ?? null),
            'status'             => $isNote ? 'Completed' : ($validated['status'] ?? ($validated['entry_type'] === 'Meeting' ? 'Scheduled' : 'Completed')),
            'created_by'         => Auth::id(),
        ]);

        return redirect()->back()
            ->with('success', $validated['entry_type'] . ' added successfully!')
            ->with('active_tab', 'followup-note');
    }

    /**
     * Update status of a client Followup / Note
     */
    public function updateClientFollowupStatus(Request $request, $id, $followupId)
    {
        $client = AngelClient::where('id', $id)->orWhere('client_code', $id)->firstOrFail();
        $this->authorizeClientCode($client->client_code);
        $followup = AngelClientFollowup::where('client_code', $client->client_code)->findOrFail($followupId);

        $validated = $request->validate([
            'status' => 'required|in:Completed,Scheduled,Pending',
        ]);

        $followup->update(['status' => $validated['status']]);

        return redirect()->back()
            ->with('success', 'Followup status updated!')
            ->with('active_tab', 'followup-note');
    }

    /**
     * Delete a client Followup / Note
     */
    public function deleteClientFollowup($id, $followupId)
    {
        $client = AngelClient::where('id', $id)->orWhere('client_code', $id)->firstOrFail();
        $this->authorizeClientCode($client->client_code);
        $followup = AngelClientFollowup::where('client_code', $client->client_code)->findOrFail($followupId);
        $followup->delete();

        return redirect()->back()
            ->with('success', 'Followup / Note deleted!')
            ->with('active_tab', 'followup-note');
    }

    /**
     * Save / Update the 25-question Client Profile
     */
    public function saveClientProfile(Request $request, $id)
    {
        $client = AngelClient::where('id', $id)->orWhere('client_code', $id)->firstOrFail();
        $this->authorizeClientCode($client->client_code);

        $data = $request->validate([
            'date_of_birth'              => 'nullable|date',
            'occupation'                 => 'nullable|string|max:100',
            'company_name'               => 'nullable|string|max:200',
            'marital_status'             => 'nullable|string|max:50',
            'dependents'                 => 'nullable|integer|min:0|max:20',
            'annual_income'              => 'nullable|string|max:50',
            'monthly_expense'            => 'nullable|numeric|min:0',
            'has_loans'                  => 'nullable|boolean',
            'monthly_savings'            => 'nullable|numeric|min:0',
            'monthly_investment'         => 'nullable|numeric|min:0',
            'invests_in_stocks'          => 'nullable|boolean',
            'equity_portfolio_value'     => 'nullable|numeric|min:0',
            'invests_in_mf'              => 'nullable|boolean',
            'monthly_sip_amount'         => 'nullable|numeric|min:0',
            'other_investments'          => 'nullable|array',
            'other_investments.*'        => 'nullable|string|max:100',
            'trading_style'              => 'nullable|string|max:100',
            'trading_segments'           => 'nullable|array',
            'trading_segments.*'         => 'nullable|string|max:100',
            'uses_mtf'                   => 'nullable|boolean',
            'market_experience'          => 'nullable|string|max:50',
            'investment_objective'       => 'nullable|string|max:100',
            'has_life_insurance'         => 'nullable|boolean',
            'has_health_insurance'       => 'nullable|boolean',
            'financial_goal'             => 'nullable|string|max:100',
            'interested_in_sip_lumpsum'  => 'nullable|string|max:20',
            'interested_in_review'       => 'nullable|string|max:20',
            'notes'                      => 'nullable|string|max:2000',
        ]);

        // Convert checkbox booleans
        foreach (['has_loans','invests_in_stocks','invests_in_mf','uses_mtf','has_life_insurance','has_health_insurance'] as $boolField) {
            $data[$boolField] = $request->has($boolField) ? (bool) $request->input($boolField) : null;
        }

        $data['client_code'] = $client->client_code;

        AngelClientProfile::updateOrCreate(
            ['client_code' => $client->client_code],
            $data
        );

        return redirect()->back()->with('success', 'Client profile questionnaire saved successfully!');
    }

    /**
     * Client Profile PDF – print-ready standalone page
     */
    public function clientProfilePdf($id)
    {
        $client        = AngelClient::where('id', $id)->orWhere('client_code', $id)->firstOrFail();
        $this->authorizeClientCode($client->client_code);
        $clientProfile = AngelClientProfile::where('client_code', $client->client_code)->first();
        $mtf           = AngelMtfClient::where('client_code', $client->client_code)->first();
        $dpHoldings    = AngelDpHolding::where('client_code', $client->client_code)->get();
        $mfHoldings    = AngelMfHolding::where('client_code', $client->client_code)->get();
        $revenues      = AngelRevenueDrilldown::where('client_code', $client->client_code)->orderBy('report_date', 'desc')->take(10)->get();

        return view('content.angel.client-profile-pdf', compact(
            'client', 'clientProfile', 'mtf', 'dpHoldings', 'mfHoldings', 'revenues'
        ));
    }

    /**
     * Display Angel One IPOs list page & auto-sync if empty or requested
     */
    public function ipo(Request $request)
    {
        $this->syncIpos();
        // Auto-fetch if table is empty or if ?sync=1 is passed
        if (AngelIpo::count() === 0 || $request->has('sync')) {
            $this->syncIpos();
        }

        $query = AngelIpo::query();

        // Search filter
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('ipo_type', 'like', "%{$search}%")
                    ->orWhere('price_range', 'like', "%{$search}%");
            });
        }

        // Tag filter (Mainboard vs SME)
        if ($request->filled('tag')) {
            $tag = trim($request->tag);
            $query->where('ipo_type_tag', 'like', "%{$tag}%");
        }

        // Category/Type filter (current_ipos, recent_ipos, upcoming_ipos, recent_allotment, upcoming_allotment)
        if ($request->filled('type')) {
            $type = trim($request->type);
            $query->where('category', 'like', "%{$type}%");
        }

        // Summary metrics
        $totalIpos = AngelIpo::count();
        $smeCount = AngelIpo::where('ipo_type_tag', 'like', '%SME%')->count();
        $mainboardCount = AngelIpo::where('ipo_type_tag', 'like', '%Mainboard%')->count();
        $rawLastSynced = AngelIpo::max('updated_at');
        $lastSyncedAt = $rawLastSynced ? \Illuminate\Support\Carbon::parse($rawLastSynced) : null;

        $ipos = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        return view('content.angel.ipo', compact(
            'ipos',
            'totalIpos',
            'smeCount',
            'mainboardCount',
            'lastSyncedAt'
        ));
    }

    /**
     * Fetch live IPO list from Angel One API across all categories & upsert into DB without duplicate records
     */
    public function syncIpos(?Request $request = null)
    {
        try {
            $targetType = $request ? $request->input('type') : null;

            if ($targetType) {
                $types = [$targetType];
            } else {
                $types = [
                    'current_ipos',
                    'recent_ipos',
                    'upcoming_ipos',
                    'recent_allotment',
                    'upcoming_allotment',
                ];
            }

            $totalSynced = 0;
            $processedNames = [];

            foreach ($types as $type) {
                $response = Http::withHeaders([
                    'Accept' => 'application/json',
                    'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                ])->timeout(20)->get("https://kp-hl-httpapi-prod.angelone.in/ipo/list?type={$type}&page=1&page_size=30");

                if ($response->successful()) {
                    $json = $response->json();
                    $items = $json['data']['items'] ?? [];

                    foreach ($items as $item) {
                        if (!empty($item['name'])) {
                            $name = trim($item['name']);

                            $existing = AngelIpo::where('name', $name)->first();
                            $existingCategories = $existing && is_array($existing->category) ? $existing->category : [];
                            if (!in_array($type, $existingCategories)) {
                                $existingCategories[] = $type;
                            }

                            AngelIpo::updateOrCreate(
                                [
                                    'name' => $name,
                                ],
                                [
                                    'url' => $item['url'] ?? null,
                                    'ipo_type' => $item['ipo_type'] ?? null,
                                    'ipo_type_tag' => $item['ipo_type_tag'] ?? [],
                                    'category' => array_values(array_unique($existingCategories)),
                                    'allotment_date' => $item['allotment_date'] ?? null,
                                    'issue_start_date' => $item['issue_start_date'] ?? null,
                                    'issue_end_date' => $item['issue_end_date'] ?? null,
                                    'issue_date' => $item['issue_date'] ?? null,
                                    'bidding_dates' => $item['bidding_dates'] ?? null,
                                    'price_range' => $item['price_range'] ?? null,
                                    'issue_size' => $item['issue_size'] ?? null,
                                    'subcription_last_item_total' => $item['subcription_last_item_total'] ?? null,
                                    'subscription' => $item['subscription'] ?? [],
                                ]
                            );

                            if (!in_array($name, $processedNames)) {
                                $processedNames[] = $name;
                                $totalSynced++;
                            }
                        }
                    }
                }
            }

            $typeLabel = $targetType ? str_replace('_', ' ', strtoupper($targetType)) : 'All Categories';
            $msg = "Successfully synced {$totalSynced} IPO records ({$typeLabel}) from Angel One!";

            if ($request && ($request->wantsJson() || $request->ajax())) {
                return response()->json([
                    'status' => 'success',
                    'message' => $msg,
                    'count' => $totalSynced,
                ]);
            }

            if ($request) {
                return redirect()->back()->with('success', $msg);
            }

            return true;

        } catch (\Exception $e) {
            Log::error('Angel One IPO Sync Error: ' . $e->getMessage());

            if ($request && ($request->wantsJson() || $request->ajax())) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
            }

            if ($request) {
                return redirect()->back()->with('error', 'Angel One Sync Error: ' . $e->getMessage());
            }

            throw $e;
        }
    }
}
