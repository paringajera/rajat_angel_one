<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmProspect;
use App\Models\Crm\CrmLead;

class CrmPipelineController extends Controller
{
    public function index()
    {
        $stages = ['New', 'Contacted', 'Interested', 'Meeting', 'Product Discussion', 'Proposal', 'Application', 'KYC', 'Converted'];
        
        $pipeline = [];
        foreach ($stages as $stage) {
            $prospects = CrmProspect::with(['product', 'rm', 'partner'])
                ->where('pipeline_stage', $stage)
                ->orderBy('id', 'desc')
                ->get();
                
            $pipeline[$stage] = [
                'stage' => $stage,
                'count' => $prospects->count(),
                'total_value' => $prospects->sum('expected_investment'),
                'items' => $prospects
            ];
        }

        return view('content.crm.pipeline.index', compact('pipeline', 'stages'));
    }

    public function updateStage(Request $request)
    {
        $request->validate([
            'prospect_id' => 'required|exists:crm_prospects,id',
            'pipeline_stage' => 'required|string',
        ]);

        $prospect = CrmProspect::findOrFail($request->prospect_id);
        $prospect->update(['pipeline_stage' => $request->pipeline_stage]);

        return response()->json(['success' => true, 'message' => 'Pipeline stage updated successfully']);
    }
}
