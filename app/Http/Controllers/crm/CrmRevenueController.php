<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmRevenue;
use App\Models\Crm\CrmPartner;
use App\Models\Crm\CrmProduct;
use App\Models\User;
use Carbon\Carbon;

class CrmRevenueController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmRevenue::with(['client', 'partner', 'employee', 'product', 'transaction']);

        if ($request->filled('partner_id')) {
            $query->where('partner_id', $request->partner_id);
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('revenue_date', [$request->start_date, $request->end_date]);
        }

        $revenues = $query->orderBy('revenue_date', 'desc')->paginate(15)->withQueryString();

        $totalRevenue = CrmRevenue::sum('revenue_amount');
        $monthlyRevenue = CrmRevenue::where('revenue_date', '>=', Carbon::now()->startOfMonth())->sum('revenue_amount');
        $dailyRevenue = CrmRevenue::whereDate('revenue_date', Carbon::today())->sum('revenue_amount');

        $partners = CrmPartner::where('status', 'Active')->get();
        $employees = User::where('status', 'Active')->get();
        $products = CrmProduct::where('status', 'Active')->get();

        return view('content.crm.revenue.index', compact(
            'revenues', 'totalRevenue', 'monthlyRevenue', 'dailyRevenue', 'partners', 'employees', 'products'
        ));
    }
}
