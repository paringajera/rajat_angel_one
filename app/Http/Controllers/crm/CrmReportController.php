<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmPartner;
use App\Models\Crm\CrmProduct;
use App\Models\Crm\CrmApplication;
use App\Models\Crm\CrmTransaction;
use App\Models\Crm\CrmRevenue;
use App\Models\Crm\CrmCommission;
use App\Models\Crm\CrmServiceRequest;
use App\Models\User;
use Carbon\Carbon;

class CrmReportController extends Controller
{
    public function index(Request $request)
    {
        $reportType = $request->get('type', 'leads');
        
        $data = [];
        if ($reportType === 'leads') {
            $data['total'] = CrmLead::count();
            $data['by_status'] = CrmLead::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');
            $data['by_source'] = CrmLead::selectRaw('source, count(*) as count')->groupBy('source')->pluck('count', 'source');
            $data['list'] = CrmLead::with(['assignedUser', 'partner', 'product'])->limit(20)->get();
        } elseif ($reportType === 'conversion') {
            $totalLeads = CrmLead::count();
            $converted = CrmLead::where('status', 'Converted')->count();
            $data['total_leads'] = $totalLeads;
            $data['converted'] = $converted;
            $data['rate'] = $totalLeads > 0 ? round(($converted / $totalLeads) * 100, 2) : 0;
            $data['list'] = CrmLead::where('status', 'Converted')->with('client')->get();
        } elseif ($reportType === 'revenue') {
            $data['total_revenue'] = CrmRevenue::sum('revenue_amount');
            $data['by_product'] = CrmRevenue::with('product')->selectRaw('product_id, sum(revenue_amount) as total')->groupBy('product_id')->get();
            $data['list'] = CrmRevenue::with(['client', 'partner', 'product'])->limit(20)->get();
        } elseif ($reportType === 'partners') {
            $data['list'] = CrmPartner::withCount(['leads', 'clients', 'applications'])->get();
        } elseif ($reportType === 'products') {
            $data['list'] = CrmProduct::withCount(['applications', 'transactions'])->get();
        } else {
            $data['list'] = CrmTransaction::with(['client', 'product', 'partner'])->limit(20)->get();
        }

        return view('content.crm.reports.index', compact('reportType', 'data'));
    }
}
