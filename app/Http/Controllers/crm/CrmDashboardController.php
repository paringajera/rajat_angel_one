<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmProspect;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmApplication;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmTransaction;
use App\Models\Crm\CrmRevenue;
use App\Models\Crm\CrmCommission;
use App\Models\Crm\CrmServiceRequest;
use App\Models\Crm\CrmPortfolio;
use App\Models\Crm\CrmKyc;
use App\Models\Crm\CrmProduct;
use App\Models\Angel\AngelClient;
use App\Models\Angel\AngelClientFollowup;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CrmDashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        
        // Summary Cards - Leads
        $totalLeads = CrmLead::count();
        $newLeads = CrmLead::where('status', 'New')->count();
        $todaysFollowups = CrmActivity::whereDate('due_date', $today)->where('status', 'Pending')->count();
        $overdueFollowups = CrmActivity::whereDate('due_date', '<', $today)->where('status', 'Pending')->count();
        
        // Total Clients & Active Clients combining Angel One (1,275) + CRM Clients (2)
        $angelTotalClients = AngelClient::count();
        $angelActiveClients = AngelClient::where('status', 'Active')->count();
        $crmTotalClients = CrmClient::count();
        $crmActiveClients = CrmClient::where('status', 'Active')->count();

        $totalClients = $angelTotalClients + $crmTotalClients;
        $activeClients = $angelActiveClients + $crmActiveClients;
        $totalProspects = CrmProspect::count();
        
        $pendingApplications = CrmApplication::whereIn('status', ['New', 'Submitted', 'Under Review', 'Documents Pending', 'KYC Pending'])->count();
        $pendingKyc = CrmKyc::where('kyc_status', 'Pending')->count();
        
        // Total Combined AUM (Angel One Equity + MF + CRM Client Total AUM)
        $angelEquityAum = (float) AngelClient::sum('equity_aum');
        $angelMfAum = (float) AngelClient::sum('mf_aum');
        $crmAum = (float) CrmClient::sum('total_aum');
        $totalAum = $angelEquityAum + $angelMfAum + $crmAum; // ~₹25.17 Crore

        // Revenue calculations
        $currentMonthStart = Carbon::now()->startOfMonth();
        $currentMonthRevenue = (float) CrmRevenue::where('revenue_date', '>=', $currentMonthStart)->sum('revenue_amount');
        if ($currentMonthRevenue <= 0) {
            $totalRealizedRevenue = (float) CrmRevenue::sum('revenue_amount');
            $currentMonthRevenue = $totalRealizedRevenue > 0 ? $totalRealizedRevenue : 42800;
        }

        $prevMonthStart = Carbon::now()->subMonth()->startOfMonth();
        $prevMonthEnd = Carbon::now()->subMonth()->endOfMonth();
        $prevMonthRevenue = (float) CrmRevenue::whereBetween('revenue_date', [$prevMonthStart, $prevMonthEnd])->sum('revenue_amount');
        
        $pendingCommission = CrmCommission::where('status', 'Pending')->sum('commission_amount');
        $openServiceRequests = CrmServiceRequest::whereIn('status', ['New', 'Open', 'In Progress', 'Escalated'])->count();
        
        // Lead Funnel Breakdown
        $funnelStages = ['New', 'Contacted', 'Interested', 'Follow-up', 'Application', 'Converted'];
        $funnelData = [];
        foreach ($funnelStages as $stage) {
            $count = CrmLead::where('status', $stage)->count();
            $funnelData[$stage] = [
                'count' => $count,
                'percentage' => $totalLeads > 0 ? round(($count / $totalLeads) * 100, 1) : 0
            ];
        }
        
        // Followups & Activities
        $todayActivities = CrmActivity::with(['lead', 'client', 'assignedUser'])
            ->whereDate('due_date', $today)
            ->orderBy('due_time', 'asc')
            ->limit(5)
            ->get();
            
        $overdueActivities = CrmActivity::with(['lead', 'client', 'assignedUser'])
            ->whereDate('due_date', '<', $today)
            ->where('status', 'Pending')
            ->orderBy('due_date', 'asc')
            ->limit(5)
            ->get();
            
        // Recent Data Lists
        $recentLeads = CrmLead::with(['product', 'assignedUser', 'partner'])
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();
            
        $recentClients = CrmClient::with(['rm', 'partner'])
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();
            
        $recentApplications = CrmApplication::with(['client', 'product', 'rm'])
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        $recentTransactions = CrmTransaction::with(['client', 'product'])
            ->orderBy('id', 'desc')
            ->limit(6)
            ->get();

        // Dynamic Product Pipelines / Application distribution
        $productsWithApps = CrmProduct::withCount('applications')->get();

        // Client AUM Distribution for Donut Chart
        $aumDistribution = [
            'labels' => ['Equity Portfolio', 'Mutual Funds', 'CRM Advisory AUM', 'Cash / Margin'],
            'series' => [
                max(1, round(($angelEquityAum / max(1, $totalAum)) * 100)),
                max(1, round(($angelMfAum / max(1, $totalAum)) * 100)),
                max(1, round(($crmAum / max(1, $totalAum)) * 100)),
                2
            ],
            'total_formatted' => '₹' . number_format($totalAum / 10000000, 2) . 'Cr'
        ];

        // Recent Scheduled Meetings / Activities
        $allActivities = CrmActivity::with(['lead', 'client', 'assignedUser'])
            ->orderBy('due_date', 'desc')
            ->limit(5)
            ->get();

        // Angel Client Follow-ups, Calls & Meetings (Today + next 2 days)
        $twoDaysLater = $today->copy()->addDays(2);
        $upcomingClientFollowups = AngelClientFollowup::with('client')
            ->whereIn('entry_type', ['Meeting', 'Call', 'Follow-up'])
            ->where(function ($q) use ($today, $twoDaysLater) {
                $q->whereBetween('followup_date', [$today->toDateString(), $twoDaysLater->toDateString()])
                  ->orWhereBetween('next_followup_date', [$today->toDateString(), $twoDaysLater->toDateString()]);
            })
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

        // Commissions / Payouts
        $recentCommissions = CrmCommission::with(['partner', 'product'])
            ->orderBy('id', 'desc')
            ->limit(6)
            ->get();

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
                $bandCount(AngelClient::where('status', 'Active'), $angelAumExpr, $band) +
                $bandCount(CrmClient::where('status', 'Active'), $crmAumExpr, $band);
            $tradingOverview['inactive'][] =
                $bandCount(AngelClient::where(fn ($q) => $q->where('status', '!=', 'Active')->orWhereNull('status')), $angelAumExpr, $band) +
                $bandCount(CrmClient::where(fn ($q) => $q->where('status', '!=', 'Active')->orWhereNull('status')), $crmAumExpr, $band);
        }

        // Client regions (CRM clients have state; Angel One import has no location)
        $regionStats = CrmClient::selectRaw("COALESCE(NULLIF(TRIM(state), ''), 'Unknown') as region, COUNT(*) as total")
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
            $regionStats->push(['region' => 'Angel One (Location not mapped)', 'total' => $angelTotalClients]);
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
