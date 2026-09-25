@extends('layouts/layoutMaster')

@section('title', 'CRM - Document Management Vault')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Document Vault & Verification</h4>
    <p class="text-muted mb-0">PAN, Aadhaar, Bank Proofs, KYC forms & Client Agreements</p>
  </div>
  <div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadDocModal"><i class="ri-upload-2-line me-1"></i> Upload Document</button>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Type</th>
          <th>Title</th>
          <th>Related Client</th>
          <th>Uploaded By</th>
          <th>Upload Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($documents as $doc)
        <tr>
          <td><span class="badge bg-label-info">{{ $doc->document_type }}</span></td>
          <td class="fw-bold">{{ $doc->title }}</td>
          <td>
            @if($doc->client)
            <a href="{{ route('crm.clients.show', $doc->client_id) }}">{{ $doc->client->name }}</a>
            @else
            <span class="text-muted">General</span>
            @endif
          </td>
          <td>{{ $doc->uploader->name ?? 'System' }}</td>
          <td>{{ $doc->created_at->format('d M, Y g:i A') }}</td>
          <td>
            @if($doc->status == 'Verified')
            <span class="badge bg-label-success">Verified</span>
            @else
            <span class="badge bg-label-warning">{{ $doc->status }}</span>
            @endif
          </td>
          <td>
            <a href="{{ route('crm.documents.download', $doc->id) }}" class="btn btn-sm btn-outline-secondary me-1"><i class="ri-download-line me-1"></i> Download</a>
            @if($doc->status != 'Verified')
            <form action="{{ route('crm.documents.update-status', $doc->id) }}" method="POST" class="d-inline">
              @csrf
              <input type="hidden" name="status" value="Verified">
              <button type="submit" class="btn btn-sm btn-success"><i class="ri-checkbox-circle-line me-1"></i> Verify</button>
            </form>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center py-4 text-muted">No documents uploaded yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $documents->links() }}</div>
</div>

<!-- UPLOAD DOC MODAL -->
<div class="modal fade" id="uploadDocModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('crm.documents.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Upload Client / Application Document</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Client</label>
            <select name="client_id" class="form-select">
              <option value="">Select Client...</option>
              @foreach($clients as $cl)
              <option value="{{ $cl->id }}">{{ $cl->name }} ({{ $cl->client_code }})</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Document Type *</label>
            <select name="document_type" class="form-select" required>
              <option value="PAN">PAN Card</option>
              <option value="Aadhaar">Aadhaar Card</option>
              <option value="Address Proof">Address Proof</option>
              <option value="Bank Proof">Bank Proof / Cancelled Cheque</option>
              <option value="KYC">KYC Form</option>
              <option value="Agreement">Client Agreement</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Document Title *</label>
            <input type="text" name="title" class="form-control" required placeholder="e.g. Client PAN Copy">
          </div>
          <div class="mb-3">
            <label class="form-label">File (PDF/Image) *</label>
            <input type="file" name="file" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Upload Document</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
