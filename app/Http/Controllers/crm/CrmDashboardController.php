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
use Carbon\Carbon;

class CrmDashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        
        // Summary Cards
        $totalLeads = CrmLead::count();
        $newLeads = CrmLead::where('status', 'New')->count();
        $todaysFollowups = CrmActivity::whereDate('due_date', $today)->where('status', 'Pending')->count();
        $overdueFollowups = CrmActivity::whereDate('due_date', '<', $today)->where('status', 'Pending')->count();
        
        $totalProspects = CrmProspect::count();
        $totalClients = CrmClient::count();
        $activeClients = CrmClient::where('status', 'Active')->count();
        
        $pendingApplications = CrmApplication::whereIn('status', ['New', 'Submitted', 'Under Review', 'Documents Pending', 'KYC Pending'])->count();
        $pendingKyc = CrmKyc::where('kyc_status', 'Pending')->count();
        
        $totalAum = CrmClient::sum('total_aum');
        
        $currentMonthStart = Carbon::now()->startOfMonth();
        $currentMonthRevenue = CrmRevenue::where('revenue_date', '>=', $currentMonthStart)->sum('revenue_amount');
        $prevMonthStart = Carbon::now()->subMonth()->startOfMonth();
        $prevMonthEnd = Carbon::now()->subMonth()->endOfMonth();
        $prevMonthRevenue = CrmRevenue::whereBetween('revenue_date', [$prevMonthStart, $prevMonthEnd])->sum('revenue_amount');
        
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
        
        // Followups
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

        return view('content.dashboard.dashboards-crm', compact(
            'totalLeads', 'newLeads', 'todaysFollowups', 'overdueFollowups',
            'totalProspects', 'totalClients', 'activeClients', 'pendingApplications',
            'pendingKyc', 'totalAum', 'currentMonthRevenue', 'prevMonthRevenue',
            'pendingCommission', 'openServiceRequests', 'funnelData',
            'todayActivities', 'overdueActivities', 'recentLeads',
            'recentClients', 'recentApplications', 'recentTransactions'
        ));
    }
}

