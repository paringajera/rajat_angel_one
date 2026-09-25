<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmPortfolio;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmProduct;

class CrmPortfolioController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmPortfolio::with(['client', 'product']);

        if ($request->filled('asset_category')) {
            $query->where('asset_category', $request->asset_category);
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('asset_name', 'like', "%{$search}%")
                  ->orWhereHas('client', function($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")->orWhere('client_code', 'like', "%{$search}%");
                  });
            });
        }

        $portfolios = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        
        $totalInvested = CrmPortfolio::sum('invested_value');
        $totalCurrentValue = CrmPortfolio::sum('current_value');
        $totalPnl = CrmPortfolio::sum('profit_loss');
        $totalAum = CrmPortfolio::sum('aum_contribution');

        $clients = CrmClient::where('status', 'Active')->get();
        $products = CrmProduct::where('status', 'Active')->get();

        return view('content.crm.portfolio.index', compact(
            'portfolios', 'totalInvested', 'totalCurrentValue', 'totalPnl', 'totalAum', 'clients', 'products'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_id' => 'required|exists:crm_clients,id',
            'asset_name' => 'required|string|max:255',
            'asset_category' => 'required|string',
            'invested_value' => 'required|numeric',
            'current_value' => 'required|numeric',
        ]);

        $invested = $request->invested_value;
        $current = $request->current_value;
        $pnl = $current - $invested;

        $portfolio = CrmPortfolio::create([
            'client_id' => $request->client_id,
            'product_id' => $request->product_id,
            'asset_category' => $request->asset_category,
            'asset_name' => $request->asset_name,
            'units' => $request->units ?? 1.0000,
            'buy_price' => $request->buy_price ?? $invested,
            'invested_value' => $invested,
            'current_value' => $current,
            'profit_loss' => $pnl,
            'aum_contribution' => $current,
        ]);

        // Recalculate client total AUM
        $client = CrmClient::find($request->client_id);
        if ($client) {
            $client->update(['total_aum' => CrmPortfolio::where('client_id', $client->id)->sum('aum_contribution')]);
        }

        return redirect()->route('crm.portfolio.index')->with('success', 'Portfolio holding added successfully!');
    }
}
