<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class CrmDocument extends Model
{
    use HasFactory;

    protected $table = 'crm_documents';

    protected $fillable = [
        'document_type',
        'title',
        'client_id',
        'application_id',
        'partner_id',
        'file_path',
        'file_name',
        'file_size',
        'status',
        'uploaded_by',
        'verified_by',
        'verification_date',
        'remarks',
    ];

    public function client()
    {
        return $this->belongsTo(CrmClient::class, 'client_id');
    }

    public function application()
    {
        return $this->belongsTo(CrmApplication::class, 'application_id');
    }

    public function partner()
    {
        return $this->belongsTo(CrmPartner::class, 'partner_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
