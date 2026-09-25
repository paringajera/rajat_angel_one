<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmCampaign;
use App\Models\Crm\CrmLead;

class CrmCampaignController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmCampaign::withCount(['leads']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $campaigns = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('content.crm.campaigns.index', compact('campaigns'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
        ]);

        CrmCampaign::create([
            'name' => $request->name,
            'type' => $request->type,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'budget' => $request->budget ?? 0.00,
            'source' => $request->source,
            'target_leads' => $request->target_leads ?? 0,
            'status' => $request->status ?? 'Active',
            'description' => $request->description,
        ]);

        return redirect()->route('crm.campaigns.index')->with('success', 'Marketing campaign created successfully!');
    }
}
