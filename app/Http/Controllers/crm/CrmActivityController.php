<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmPartner;
use App\Models\User;
use Carbon\Carbon;

class CrmActivityController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();
        $tab = $request->get('tab', 'today'); // today, upcoming, overdue, completed

        $query = CrmActivity::with(['lead', 'client', 'partner', 'assignedUser']);

        if ($tab === 'today') {
            $query->whereDate('due_date', $today)->where('status', 'Pending');
        } elseif ($tab === 'upcoming') {
            $query->whereDate('due_date', '>', $today)->where('status', 'Pending');
        } elseif ($tab === 'overdue') {
            $query->whereDate('due_date', '<', $today)->where('status', 'Pending');
        } elseif ($tab === 'completed') {
            $query->where('status', 'Completed');
        }

        if ($request->filled('activity_type')) {
            $query->where('activity_type', $request->activity_type);
        }

        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        $activities = $query->orderBy('due_date', 'asc')->paginate(15)->withQueryString();
        
        $leads = CrmLead::get();
        $clients = CrmClient::get();
        $partners = CrmPartner::get();
        $users = User::where('status', 'Active')->get();

        return view('content.crm.activities.index', compact('activities', 'tab', 'leads', 'clients', 'partners', 'users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'activity_type' => 'required|string',
            'due_date' => 'required|date',
        ]);

        CrmActivity::create([
            'subject' => $request->subject,
            'activity_type' => $request->activity_type,
            'description' => $request->description,
            'lead_id' => $request->lead_id,
            'prospect_id' => $request->prospect_id,
            'client_id' => $request->client_id,
            'partner_id' => $request->partner_id,
            'application_id' => $request->application_id,
            'assigned_to' => $request->assigned_to ?? auth()->id(),
            'due_date' => $request->due_date,
            'due_time' => $request->due_time ?? '10:00',
            'priority' => $request->priority ?? 'Medium',
            'status' => 'Pending',
            'created_by' => auth()->id(),
        ]);

        return redirect()->back()->with('success', 'Follow-up activity scheduled successfully!');
    }

    public function updateStatus(Request $request, $id)
    {
        $activity = CrmActivity::findOrFail($id);

        $activity->update([
            'status' => $request->status,
            'outcome' => $request->outcome ?? $activity->outcome,
            'next_followup' => $request->next_followup,
        ]);

        // If next followup date provided, create follow-up activity
        if ($request->filled('next_followup')) {
            CrmActivity::create([
                'subject' => 'Follow up: ' . $activity->subject,
                'activity_type' => $activity->activity_type,
                'lead_id' => $activity->lead_id,
                'client_id' => $activity->client_id,
                'partner_id' => $activity->partner_id,
                'assigned_to' => $activity->assigned_to,
                'due_date' => Carbon::parse($request->next_followup)->format('Y-m-d'),
                'due_time' => Carbon::parse($request->next_followup)->format('H:i'),
                'priority' => $activity->priority,
                'status' => 'Pending',
                'created_by' => auth()->id(),
            ]);
        }

        return redirect()->back()->with('success', 'Activity status updated successfully!');
    }
}
