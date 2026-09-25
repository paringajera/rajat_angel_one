<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmDocument;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmApplication;
use App\Models\Crm\CrmPartner;
use Illuminate\Support\Facades\Storage;

class CrmDocumentController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmDocument::with(['client', 'application', 'partner', 'uploader', 'verifier']);

        if ($request->filled('document_type')) {
            $query->where('document_type', $request->document_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        $documents = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $clients = CrmClient::where('status', 'Active')->get();
        $applications = CrmApplication::get();

        return view('content.crm.documents.index', compact('documents', 'clients', 'applications'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'document_type' => 'required|string',
            'title' => 'required|string|max:255',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('crm_documents', $fileName, 'public');

            CrmDocument::create([
                'document_type' => $request->document_type,
                'title' => $request->title,
                'client_id' => $request->client_id,
                'application_id' => $request->application_id,
                'partner_id' => $request->partner_id,
                'file_path' => $filePath,
                'file_name' => $fileName,
                'file_size' => $file->getSize(),
                'status' => 'Uploaded',
                'uploaded_by' => auth()->id(),
                'remarks' => $request->remarks,
            ]);
        }

        return redirect()->back()->with('success', 'Document uploaded successfully!');
    }

    public function updateStatus(Request $request, $id)
    {
        $document = CrmDocument::findOrFail($id);
        $status = $request->status;

        $document->update([
            'status' => $status,
            'verified_by' => auth()->id(),
            'verification_date' => $status === 'Verified' ? now() : null,
            'remarks' => $request->remarks ?? $document->remarks,
        ]);

        return redirect()->back()->with('success', "Document status updated to {$status}!");
    }

    public function download($id)
    {
        $document = CrmDocument::findOrFail($id);
        $path = storage_path('app/public/' . $document->file_path);

        if (file_exists($path)) {
            return response()->download($path, $document->file_name);
        }

        return redirect()->back()->with('error', 'File not found in storage!');
    }
}
