<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Angel\AngelClient;
use App\Models\Angel\AngelMtfClient;
use App\Models\Angel\AngelDpHolding;
use App\Models\Angel\AngelMfHolding;
use App\Models\Angel\AngelRevenueDrilldown;
use App\Services\AngelExcelParser;
use Illuminate\Support\Facades\DB;
use Exception;

class AngelController extends Controller
{
    protected $parser;

    public function __construct(AngelExcelParser $parser)
    {
        $this->parser = $parser;
    }

    /**
     * Dashboard / Overview
     */
    public function dashboard()
    {
        $totalClients = AngelClient::count();
        $activeMtfBookSize = AngelMtfClient::sum('mtf_book_size');
        $equityAum = AngelClient::sum('equity_aum');
        $mfAum = AngelClient::sum('mf_aum');
        $totalAum = $equityAum + $mfAum;

        $totalYourShare = AngelRevenueDrilldown::sum('your_share');
        $totalAngelsShare = AngelRevenueDrilldown::sum('angels_share');
        $totalGrossRevenue = AngelRevenueDrilldown::sum('gross_revenue');
        $totalMtfCommission = AngelMtfClient::sum('commission_earned');

        $recentClients = AngelClient::orderBy('updated_at', 'desc')->take(8)->get();
        $recentRevenues = AngelRevenueDrilldown::orderBy('updated_at', 'desc')->take(6)->get();

        $mtfCount = AngelMtfClient::count();
        $dpCount = AngelDpHolding::count();
        $mfCount = AngelMfHolding::count();
        $revenueCount = AngelRevenueDrilldown::count();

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

        $clientsQuery = AngelClient::query();
        if ($search) {
            $clientsQuery->where(function ($q) use ($search) {
                $q->where('client_code', 'like', "%{$search}%")
                  ->orWhere('client_name', 'like', "%{$search}%")
                  ->orWhere('exchange', 'like', "%{$search}%");
            });
        }
        if ($status) {
            $clientsQuery->where('status', $status);
        }
        $clients = $clientsQuery->orderBy('client_name')->paginate(15, ['*'], 'clients_page')->withQueryString();

        $mtfQuery = AngelMtfClient::query();
        if ($search) {
            $mtfQuery->where(function ($q) use ($search) {
                $q->where('client_code', 'like', "%{$search}%")
                  ->orWhere('client_name', 'like', "%{$search}%");
            });
        }
        $mtfClients = $mtfQuery->orderBy('mtf_book_size', 'desc')->paginate(15, ['*'], 'mtf_page')->withQueryString();

        $statusList = AngelClient::distinct()->whereNotNull('status')->pluck('status');

        return view('content.angel.clients', compact('clients', 'mtfClients', 'tab', 'search', 'status', 'statusList'));
    }

    /**
     * Holdings (DP Holdings & Mutual Funds)
     */
    public function holdings(Request $request)
    {
        $tab = $request->get('tab', 'dp');
        $search = $request->get('search');

        $dpQuery = AngelDpHolding::query();
        if ($search) {
            $dpQuery->where(function ($q) use ($search) {
                $q->where('client_code', 'like', "%{$search}%")
                  ->orWhere('client_name', 'like', "%{$search}%")
                  ->orWhere('scrip_name', 'like', "%{$search}%")
                  ->orWhere('isin', 'like', "%{$search}%");
            });
        }
        $dpHoldings = $dpQuery->orderBy('holding_value', 'desc')->paginate(15, ['*'], 'dp_page')->withQueryString();

        $mfQuery = AngelMfHolding::query();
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

        $query = AngelRevenueDrilldown::query();
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('client_code', 'like', "%{$search}%")
                  ->orWhere('client_name', 'like', "%{$search}%");
            });
        }

        $revenues = $query->orderBy('gross_revenue', 'desc')->paginate(15)->withQueryString();

        $totals = [
            'normal_brokerage' => AngelRevenueDrilldown::sum('normal_brokerage'),
            'additional_brokerage' => AngelRevenueDrilldown::sum('additional_brokerage'),
            'itrade_brokerage' => AngelRevenueDrilldown::sum('itrade_brokerage'),
            'itrade_charges' => AngelRevenueDrilldown::sum('itrade_charges'),
            'gross_revenue' => AngelRevenueDrilldown::sum('gross_revenue'),
            'your_share' => AngelRevenueDrilldown::sum('your_share'),
            'angels_share' => AngelRevenueDrilldown::sum('angels_share'),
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
                            'status' => $this->extractVal($row, ['status']),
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

                        $existing = AngelClient::find($clientCode);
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
                        $masterClient = AngelClient::find($clientCode);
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
                                if ($isin) $q->where('isin', $isin);
                                elseif ($scripName) $q->where('scrip_name', $scripName);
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
                                if ($schemeCode) $q->where('scheme_code', $schemeCode);
                                elseif ($isin) $q->where('isin', $isin);
                                elseif ($fundName) $q->where('fund_name', $fundName);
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
                return (string)$row[$normCand];
            }
        }
        return null;
    }
}
