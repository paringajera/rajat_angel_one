<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmServiceRequest;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmPartner;
use App\Models\User;

class CrmServiceRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmServiceRequest::with(['client', 'partner', 'assignedUser', 'creator']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        $serviceRequests = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $clients = CrmClient::where('status', 'Active')->get();
        $partners = CrmPartner::where('status', 'Active')->get();
        $users = User::where('status', 'Active')->get();

        return view('content.crm.service-requests.index', compact('serviceRequests', 'clients', 'partners', 'users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_id' => 'required|exists:crm_clients,id',
            'category' => 'required|string',
            'subject' => 'required|string|max:255',
        ]);

        $ticketNo = 'SR-' . date('Y') . '-' . str_pad(CrmServiceRequest::count() + 1, 4, '0', STR_PAD_LEFT);
        $client = CrmClient::findOrFail($request->client_id);

        CrmServiceRequest::create([
            'ticket_number' => $ticketNo,
            'client_id' => $client->id,
            'partner_id' => $request->partner_id ?? $client->partner_id,
            'category' => $request->category,
            'priority' => $request->priority ?? 'Medium',
            'subject' => $request->subject,
            'description' => $request->description,
            'assigned_to' => $request->assigned_to ?? $client->rm_id,
            'status' => 'New',
            'sla_due_date' => $request->sla_due_date ?? now()->addDays(2),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('crm.service-requests.index')->with('success', 'Service ticket registered successfully!');
    }

    public function updateStatus(Request $request, $id)
    {
        $ticket = CrmServiceRequest::findOrFail($id);
        $status = $request->status;

        $ticket->update([
            'status' => $status,
            'resolution' => $request->resolution ?? $ticket->resolution,
            'closed_date' => $status === 'Resolved' || $status === 'Closed' ? now() : null,
        ]);

        return redirect()->back()->with('success', "Ticket status updated to {$status}!");
    }
}
