<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use App\Models\Angel\AngelClient;
use App\Models\Angel\AngelMtfClient;
use App\Models\User;
use App\Models\UserLoginHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CrmTeamController extends Controller
{
    public const ROLES = [
        'Super Admin',
        'Admin',
        'Partner Admin',
        'Relationship Manager',
        'Sales Executive',
        'Telecaller',
        'Operations',
        'Compliance',
        'Accounts',
        'Viewer',
    ];

    public function index(Request $request)
    {
        $query = User::withCount('assignedAngelClients');

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            if ($request->status === 'Active') {
                $query->where('is_active', true)->where('status', 'Active');
            } elseif ($request->status === 'Disabled') {
                $query->where(function ($q) {
                    $q->where('is_active', false)->orWhere('status', '!=', 'Active');
                });
            }
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        $users = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $roles = self::ROLES;

        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->where('status', 'Active')->count();
        $disabledUsers = $totalUsers - $activeUsers;
        $totalAssignedClients = DB::table('angel_client_user')->distinct('client_code')->count('client_code');
        $totalAngelClients = AngelClient::count();

        $recentLoginHistories = UserLoginHistory::with('user')
            ->orderByDesc('logged_in_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('content.crm.team.index', compact(
            'users',
            'roles',
            'totalUsers',
            'activeUsers',
            'disabledUsers',
            'totalAssignedClients',
            'totalAngelClients',
            'recentLoginHistories'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => ['required', 'string', Rule::in(self::ROLES)],
            'mobile' => 'nullable|string|max:30',
            'designation' => 'nullable|string|max:100',
            'status' => ['nullable', Rule::in(['Active', 'Disabled'])],
        ]);

        $status = $validated['status'] ?? 'Active';
        $nextNumber = (User::max('id') ?? 0) + 1001;
        $empCode = 'EMP-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'mobile' => $validated['mobile'] ?? null,
            'employee_code' => $empCode,
            'designation' => $validated['designation'] ?: $validated['role'],
            'status' => $status,
            'is_active' => $status === 'Active',
        ]);

        return redirect()->route('crm.team.index')
            ->with('success', 'User created successfully! You can now assign Angel One Clients to this user.');
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'string', Rule::in(self::ROLES)],
            'mobile' => 'nullable|string|max:30',
            'designation' => 'nullable|string|max:100',
            'status' => ['required', Rule::in(['Active', 'Disabled'])],
        ]);

        if ($user->id === Auth::id() && $validated['status'] === 'Disabled') {
            return back()->with('error', 'You cannot disable your own active admin account.');
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'mobile' => $validated['mobile'] ?? null,
            'designation' => $validated['designation'] ?: $validated['role'],
            'status' => $validated['status'],
            'is_active' => $validated['status'] === 'Active',
        ]);

        return redirect()->route('crm.team.index')
            ->with('success', "User {$user->name} updated successfully!");
    }

    public function updatePassword(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('crm.team.index')
            ->with('success', "Password updated for {$user->name}.");
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot disable your own logged-in account.');
        }

        $newActive = !$user->isEnabled();
        $user->update([
            'is_active' => $newActive,
            'status' => $newActive ? 'Active' : 'Disabled',
        ]);

        $label = $newActive ? 'enabled' : 'disabled';
        return redirect()->route('crm.team.index')
            ->with('success', "{$user->name} has been {$label}.");
    }

    public function getAngelClients(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $assignedCodes = $user->assignedAngelClientCodes();
        $mtfCodes = AngelMtfClient::pluck('mtf_book_size', 'client_code')->toArray();

        $search = trim((string) $request->get('search', ''));
        $filter = $request->get('filter', 'all'); // all, mtf, assigned

        $query = AngelClient::query();

        if ($filter === 'mtf') {
            $query->whereIn('client_code', array_keys($mtfCodes));
        } elseif ($filter === 'assigned') {
            $query->whereIn('client_code', !empty($assignedCodes) ? $assignedCodes : ['__NONE__']);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('client_code', 'like', "%{$search}%")
                  ->orWhere('client_name', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        $clients = $query->orderBy('client_name')->paginate(50);

        $rows = $clients->getCollection()->map(function ($c) use ($mtfCodes) {
            return [
                'client_code' => $c->client_code,
                'client_name' => $c->client_name ?: 'N/A',
                'mobile' => $c->mobile ?: 'N/A',
                'status' => $c->status ?: 'Active',
                'equity_aum' => (float) $c->equity_aum,
                'mf_aum' => (float) $c->mf_aum,
                'is_mtf' => array_key_exists($c->client_code, $mtfCodes),
                'mtf_book_size' => (float) ($mtfCodes[$c->client_code] ?? 0),
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'assigned_codes' => $assignedCodes,
            'clients' => $rows,
            'pagination' => [
                'current_page' => $clients->currentPage(),
                'last_page' => $clients->lastPage(),
                'total' => $clients->total(),
            ],
        ]);
    }

    public function assignClients(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'client_codes' => 'nullable|array',
            'client_codes.*' => 'string|exists:angel_clients,client_code',
        ]);

        $codes = array_values(array_unique($validated['client_codes'] ?? []));
        $syncData = [];
        foreach ($codes as $code) {
            $syncData[$code] = ['assigned_by' => Auth::id()];
        }

        $user->assignedAngelClients()->sync($syncData);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => count($codes) . " client(s) assigned to {$user->name}.",
                'assigned_count' => count($codes),
            ]);
        }

        return redirect()->route('crm.team.index')
            ->with('success', count($codes) . " Angel One client(s) assigned to {$user->name}.");
    }

    public function loginHistory($id)
    {
        $user = User::findOrFail($id);
        $histories = $user->loginHistories()->limit(50)->get()->map(function ($h) {
            return [
                'id' => $h->id,
                'status' => $h->status,
                'email_attempted' => $h->email_attempted,
                'ip_address' => $h->ip_address ?: 'N/A',
                'user_agent' => $h->user_agent ?: 'Unknown',
                'logged_in_at' => $h->logged_in_at ? $h->logged_in_at->timezone('Asia/Kolkata')->format('d M Y, h:i:s A') : 'N/A',
                'logged_out_at' => $h->logged_out_at ? $h->logged_out_at->timezone('Asia/Kolkata')->format('d M Y, h:i:s A') : '—',
            ];
        });

        return response()->json([
            'status' => 'success',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'histories' => $histories,
        ]);
    }
}
