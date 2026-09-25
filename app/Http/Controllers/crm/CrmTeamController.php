<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CrmTeamController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $roles = ['Super Admin', 'Admin', 'Partner Admin', 'Relationship Manager', 'Sales Executive', 'Telecaller', 'Operations', 'Compliance', 'Accounts', 'Viewer'];

        return view('content.crm.team.index', compact('users', 'roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|string',
        ]);

        $empCode = 'EMP-' . str_pad(User::count() + 1001, 4, '0', STR_PAD_LEFT);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'mobile' => $request->mobile,
            'employee_code' => $empCode,
            'designation' => $request->designation ?? $request->role,
            'status' => 'Active',
        ]);

        return redirect()->route('crm.team.index')->with('success', 'Team member registered successfully!');
    }
}
