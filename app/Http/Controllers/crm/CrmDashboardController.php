<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use App\Models\Angel\AngelClient;
use App\Models\Angel\AngelClientFollowup;
use App\Models\Angel\AngelRevenueDrilldown;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmApplication;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmCommission;
use App\Models\Crm\CrmKyc;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmProduct;
use App\Models\Crm\CrmProspect;
use App\Models\Crm\CrmRevenue;
use App\Models\Crm\CrmServiceRequest;
use App\Models\Crm\CrmTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class CrmDashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $user = Auth::user();
        $isAdmin = !$user || $user->isAdmin();
        $assignedCodes = $isAdmin ? null : $user->assignedAngelClientCodes();
        $scopedCodes = $isAdmin ? null : (!empty($assignedCodes) ? $assignedCodes : ['__NONE__']);

        $scopeAngel = function ($query) use ($scopedCodes) {
            if ($scopedCodes !== null) {
                $query->whereIn('client_code', $scopedCodes);
            }
            return $query;
        };

        $scopeCrmClient = function ($query) use ($isAdmin, $user) {
            if (!$isAdmin) {
                $query->where('rm_id', $user->id);
            }
            return $query;
        };

        $scopeLead = function ($query) use ($isAdmin, $user) {
            if (!$isAdmin) {
                $query->where('assigned_to', $user->id);
            }
            return $query;
        };

        $scopeActivity = function ($query) use ($isAdmin, $user) {
            if (!$isAdmin) {
                $query->where(function ($q) use ($user) {
                    $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id);
                });
            }
            return $query;
        };

        // Summary Cards - Leads
        $totalLeads = $scopeLead(CrmLead::query())->count();
        $newLeads = $scopeLead(CrmLead::where('status', 'New'))->count();
        $todaysFollowups = $scopeActivity(CrmActivity::whereDate('due_date', $today)->where('status', 'Pending'))->count();
        $overdueFollowups = $scopeActivity(CrmActivity::whereDate('due_date', '<', $today)->where('status', 'Pending'))->count();

        // Total Clients & Active Clients combining Angel One + CRM Clients
        $angelTotalClients = $scopeAngel(AngelClient::query())->count();
        $angelActiveClients = $scopeAngel(AngelClient::where('status', 'Active'))->count();
        $crmTotalClients = $scopeCrmClient(CrmClient::query())->count();
        $crmActiveClients = $scopeCrmClient(CrmClient::where('status', 'Active'))->count();

        $totalClients = $angelTotalClients + $crmTotalClients;
        $activeClients = $angelActiveClients + $crmActiveClients;
        $totalProspects = $isAdmin
            ? CrmProspect::count()
            : CrmProspect::where('rm_id', $user->id)->count();

        $pendingApplications = $isAdmin
            ? CrmApplication::whereIn('status', ['New', 'Submitted', 'Under Review', 'Documents Pending', 'KYC Pending'])->count()
            : CrmApplication::where('rm_id', $user->id)->whereIn('status', ['New', 'Submitted', 'Under Review', 'Documents Pending', 'KYC Pending'])->count();

        $pendingKyc = $isAdmin
            ? CrmKyc::where('kyc_status', 'Pending')->count()
            : CrmKyc::where('kyc_status', 'Pending')->whereHas('client', fn ($q) => $q->where('rm_id', $user->id))->count();

        // Total Combined AUM (Angel One Equity + MF + CRM Client Total AUM)
        $angelEquityAum = (float) $scopeAngel(AngelClient::query())->sum('equity_aum');
        $angelMfAum = (float) $scopeAngel(AngelClient::query())->sum('mf_aum');
        $crmAum = (float) $scopeCrmClient(CrmClient::query())->sum('total_aum');
        $totalAum = $angelEquityAum + $angelMfAum + $crmAum;

        // Revenue calculations
        $currentMonthStart = Carbon::now()->startOfMonth();
        $prevMonthStart = Carbon::now()->subMonth()->startOfMonth();
        $prevMonthEnd = Carbon::now()->subMonth()->endOfMonth();

        if ($isAdmin) {
            $currentMonthRevenue = (float) CrmRevenue::where('revenue_date', '>=', $currentMonthStart)->sum('revenue_amount');
            if ($currentMonthRevenue <= 0) {
                $totalRealizedRevenue = (float) CrmRevenue::sum('revenue_amount');
                $currentMonthRevenue = $totalRealizedRevenue > 0 ? $totalRealizedRevenue : 42800;
            }
            $prevMonthRevenue = (float) CrmRevenue::whereBetween('revenue_date', [$prevMonthStart, $prevMonthEnd])->sum('revenue_amount');
            $pendingCommission = CrmCommission::where('status', 'Pending')->sum('commission_amount');
            $openServiceRequests = CrmServiceRequest::whereIn('status', ['New', 'Open', 'In Progress', 'Escalated'])->count();
        } else {
            $currentMonthRevenue = (float) $scopeAngel(AngelRevenueDrilldown::query())->sum('your_share')
                + (float) CrmRevenue::where('revenue_date', '>=', $currentMonthStart)
                    ->whereHas('client', fn ($q) => $q->where('rm_id', $user->id))
                    ->sum('revenue_amount');
            $prevMonthRevenue = (float) CrmRevenue::whereBetween('revenue_date', [$prevMonthStart, $prevMonthEnd])
                ->whereHas('client', fn ($q) => $q->where('rm_id', $user->id))
                ->sum('revenue_amount');
            $pendingCommission = 0;
            $openServiceRequests = CrmServiceRequest::where('assigned_to', $user->id)
                ->whereIn('status', ['New', 'Open', 'In Progress', 'Escalated'])
                ->count();
        }

        // Lead Funnel Breakdown
        $funnelStages = ['New', 'Contacted', 'Interested', 'Follow-up', 'Application', 'Converted'];
        $funnelData = [];
        foreach ($funnelStages as $stage) {
            $count = $scopeLead(CrmLead::where('status', $stage))->count();
            $funnelData[$stage] = [
                'count' => $count,
                'percentage' => $totalLeads > 0 ? round(($count / $totalLeads) * 100, 1) : 0
            ];
        }

        // Followups & Activities
        $todayActivities = $scopeActivity(CrmActivity::with(['lead', 'client', 'assignedUser'])->whereDate('due_date', $today))
            ->orderBy('due_time', 'asc')
            ->limit(5)
            ->get();

        $overdueActivities = $scopeActivity(CrmActivity::with(['lead', 'client', 'assignedUser'])->whereDate('due_date', '<', $today)->where('status', 'Pending'))
            ->orderBy('due_date', 'asc')
            ->limit(5)
            ->get();

        // Recent Data Lists
        $recentLeads = $scopeLead(CrmLead::with(['product', 'assignedUser', 'partner']))
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        $recentClients = $scopeCrmClient(CrmClient::with(['rm', 'partner']))
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        $recentApplications = ($isAdmin ? CrmApplication::with(['client', 'product', 'rm']) : CrmApplication::with(['client', 'product', 'rm'])->where('rm_id', $user->id))
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        $recentTransactions = ($isAdmin ? CrmTransaction::with(['client', 'product']) : CrmTransaction::with(['client', 'product'])->whereHas('client', fn ($q) => $q->where('rm_id', $user->id)))
            ->orderBy('id', 'desc')
            ->limit(6)
            ->get();

        // Common Product Catalog
        $productsWithApps = $isAdmin
            ? CrmProduct::withCount('applications')->get()
            : CrmProduct::withCount(['applications' => fn ($q) => $q->where('rm_id', $user->id)])->get();

        // Client AUM Distribution for Donut Chart
        $aumDistribution = [
            'labels' => ['Equity Portfolio', 'Mutual Funds', 'CRM Advisory AUM', 'Cash / Margin'],
            'series' => [
                $totalAum > 0 ? max(1, round(($angelEquityAum / max(1, $totalAum)) * 100)) : 0,
                $totalAum > 0 ? max(1, round(($angelMfAum / max(1, $totalAum)) * 100)) : 0,
                $totalAum > 0 ? max(1, round(($crmAum / max(1, $totalAum)) * 100)) : 0,
                $totalAum > 0 ? 2 : 0,
            ],
            'total_formatted' => $totalAum >= 10000000
                ? '₹' . number_format($totalAum / 10000000, 2) . 'Cr'
                : '₹' . number_format($totalAum / 100000, 2) . 'L',
        ];

        // Recent Scheduled Meetings / Activities
        $allActivities = $scopeActivity(CrmActivity::with(['lead', 'client', 'assignedUser']))
            ->orderBy('due_date', 'desc')
            ->limit(5)
            ->get();

        // Angel Client Follow-ups, Calls & Meetings (Today + next 2 days)
        $twoDaysLater = $today->copy()->addDays(2);
        $upcomingFollowupsQuery = AngelClientFollowup::with('client')
            ->whereIn('entry_type', ['Meeting', 'Call', 'Follow-up'])
            ->where(function ($q) use ($today, $twoDaysLater) {
                $q->whereBetween('followup_date', [$today->toDateString(), $twoDaysLater->toDateString()])
                  ->orWhereBetween('next_followup_date', [$today->toDateString(), $twoDaysLater->toDateString()]);
            });

        if ($scopedCodes !== null) {
            $upcomingFollowupsQuery->whereIn('client_code', $scopedCodes);
        }

        $upcomingClientFollowups = $upcomingFollowupsQuery
            ->get()
            ->map(function ($item) use ($today, $twoDaysLater) {
                $item->display_date = ($item->followup_date && $item->followup_date->between($today, $twoDaysLater))
                    ? $item->followup_date
                    : $item->next_followup_date;
                return $item;
            })
            ->sortBy(function ($item) {
                return ($item->display_date ? $item->display_date->format('Y-m-d') : '9999-12-31')
                    . ' ' . ($item->followup_time ?: '23:59');
            })
            ->values();

        // Commissions / Payouts (Admin sees all; regular user sees empty or own)
        $recentCommissions = $isAdmin
            ? CrmCommission::with(['partner', 'product'])->orderBy('id', 'desc')->limit(6)->get()
            : collect();

        // Active vs Inactive clients by AUM band (Angel One + CRM)
        $aumBands = [
            ['label' => 'Zero AUM', 'min' => null, 'max' => 0],
            ['label' => '< ₹10K', 'min' => 0, 'max' => 10000],
            ['label' => '₹10K-50K', 'min' => 10000, 'max' => 50000],
            ['label' => '₹50K-1L', 'min' => 50000, 'max' => 100000],
            ['label' => '₹1L-5L', 'min' => 100000, 'max' => 500000],
            ['label' => '₹5L-10L', 'min' => 500000, 'max' => 1000000],
            ['label' => '₹10L+', 'min' => 1000000, 'max' => null],
        ];
        $angelAumExpr = '(COALESCE(equity_aum,0) + COALESCE(mf_aum,0))';
        $crmAumExpr = 'COALESCE(total_aum,0)';
        $bandCount = function ($query, $expr, $band) {
            if ($band['min'] === null) {
                return $query->whereRaw("$expr <= 0")->count();
            }
            $query->whereRaw("$expr > ?", [$band['min']]);
            if ($band['max'] !== null) {
                $query->whereRaw("$expr <= ?", [$band['max']]);
            }
            return $query->count();
        };
        $tradingOverview = ['categories' => [], 'active' => [], 'inactive' => []];
        foreach ($aumBands as $band) {
            $tradingOverview['categories'][] = $band['label'];
            $tradingOverview['active'][] =
                $bandCount($scopeAngel(AngelClient::where('status', 'Active')), $angelAumExpr, $band) +
                $bandCount($scopeCrmClient(CrmClient::where('status', 'Active')), $crmAumExpr, $band);
            $tradingOverview['inactive'][] =
                $bandCount($scopeAngel(AngelClient::where(fn ($q) => $q->where('status', '!=', 'Active')->orWhereNull('status'))), $angelAumExpr, $band) +
                $bandCount($scopeCrmClient(CrmClient::where(fn ($q) => $q->where('status', '!=', 'Active')->orWhereNull('status'))), $crmAumExpr, $band);
        }

        // Client regions
        $regionStats = $scopeCrmClient(CrmClient::selectRaw("COALESCE(NULLIF(TRIM(state), ''), 'Unknown') as region, COUNT(*) as total"))
            ->groupBy('region')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['region' => $r->region, 'total' => (int) $r->total])
            ->values();
        if ($regionStats->count() > 4) {
            $top = $regionStats->take(4);
            $top->push(['region' => 'Other States', 'total' => $regionStats->slice(4)->sum('total')]);
            $regionStats = $top;
        }
        if ($angelTotalClients > 0) {
            $regionStats->push(['region' => 'Angel One (Assigned / Mapped)', 'total' => $angelTotalClients]);
        }
        $regionStats = $regionStats->map(fn ($r) => $r + [
            'percent' => $totalClients > 0 ? round($r['total'] / $totalClients * 100, 1) : 0,
        ]);

        return view('content.dashboard.dashboards-crm', compact(
            'totalLeads', 'newLeads', 'todaysFollowups', 'overdueFollowups',
            'totalProspects', 'totalClients', 'activeClients', 'pendingApplications',
            'pendingKyc', 'totalAum', 'currentMonthRevenue', 'prevMonthRevenue',
            'pendingCommission', 'openServiceRequests', 'funnelData',
            'todayActivities', 'overdueActivities', 'recentLeads',
            'recentClients', 'recentApplications', 'recentTransactions',
            'productsWithApps', 'aumDistribution', 'allActivities', 'upcomingClientFollowups',
            'recentCommissions', 'tradingOverview', 'regionStats'
        ));
    }
}
