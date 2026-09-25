<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmTask;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmPartner;
use App\Models\User;
use Carbon\Carbon;

class CrmTaskController extends Controller
{
    public function index(Request $request)
    {
        $view = $request->get('view', 'all'); // my, team, today, upcoming, overdue, completed

        $query = CrmTask::with(['assignedUser', 'creator', 'lead', 'client', 'partner']);

        if ($view === 'my') {
            $query->where('assigned_to', auth()->id());
        } elseif ($view === 'today') {
            $query->whereDate('due_date', Carbon::today())->where('status', '!=', 'Completed');
        } elseif ($view === 'upcoming') {
            $query->whereDate('due_date', '>', Carbon::today())->where('status', '!=', 'Completed');
        } elseif ($view === 'overdue') {
            $query->whereDate('due_date', '<', Carbon::today())->where('status', '!=', 'Completed');
        } elseif ($view === 'completed') {
            $query->where('status', 'Completed');
        }

        $tasks = $query->orderBy('due_date', 'asc')->paginate(15)->withQueryString();
        $users = User::where('status', 'Active')->get();
        $leads = CrmLead::get();
        $clients = CrmClient::get();

        return view('content.crm.tasks.index', compact('tasks', 'view', 'users', 'leads', 'clients'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'due_date' => 'required|date',
        ]);

        CrmTask::create([
            'title' => $request->title,
            'assigned_to' => $request->assigned_to ?? auth()->id(),
            'lead_id' => $request->lead_id,
            'client_id' => $request->client_id,
            'partner_id' => $request->partner_id,
            'priority' => $request->priority ?? 'Medium',
            'due_date' => $request->due_date,
            'status' => 'Pending',
            'description' => $request->description,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('crm.tasks.index')->with('success', 'Task created successfully!');
    }

    public function updateStatus(Request $request, $id)
    {
        $task = CrmTask::findOrFail($id);
        $task->update(['status' => $request->status]);

        return redirect()->back()->with('success', "Task status updated to {$request->status}!");
    }
}
