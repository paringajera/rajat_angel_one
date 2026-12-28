<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Angel\AngelClient;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'mobile',
        'employee_code',
        'designation',
        'status',
        'is_active',
        'last_login_at',
        'last_login_ip',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return in_array(strtolower(trim((string) $this->role)), ['super admin', 'admin'], true);
    }

    public function isEnabled(): bool
    {
        $activeFlag = $this->is_active ?? true;
        $statusText = strtolower(trim((string) ($this->status ?? 'Active')));

        return (bool) $activeFlag && $statusText === 'active';
    }

    public function assignedAngelClients()
    {
        return $this->belongsToMany(
            AngelClient::class,
            'angel_client_user',
            'user_id',
            'client_code',
            'id',
            'client_code'
        )->withPivot('assigned_by')->withTimestamps();
    }

    public function assignedAngelClientCodes(): array
    {
        return $this->assignedAngelClients()->pluck('angel_clients.client_code')->toArray();
    }

    public function loginHistories()
    {
        return $this->hasMany(UserLoginHistory::class, 'user_id')->orderByDesc('logged_in_at')->orderByDesc('id');
    }

    public function getProfilePhotoUrlAttribute(): string
    {
        return asset('assets/img/avatars/1.png');
    }

    public function gmailAccounts()
    {
        return $this->hasMany(\App\Models\Crm\GmailAccount::class, 'user_id');
    }

    public function emailAccounts()
    {
        return $this->hasMany(\App\Models\Crm\EmailAccount::class, 'user_id');
    }
}
