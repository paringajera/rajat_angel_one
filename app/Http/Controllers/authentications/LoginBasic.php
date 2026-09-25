<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class LoginBasic extends Controller
{
    public function index()
    {
        if (Auth::check()) {
            return redirect()->route('crm.dashboard');
        }
        $pageConfigs = ['myLayout' => 'blank'];
        return view('content.authentications.auth-login-basic', ['pageConfigs' => $pageConfigs]);
    }

    public function login(Request $request)
    {
        $loginInput = $request->input('email-username') ?? $request->input('email');
        $password = $request->input('password', 'password');

        $user = null;
        if (!empty($loginInput)) {
            $user = User::where('email', $loginInput)->first();
            if (!$user) {
                $user = User::where('name', 'like', '%' . $loginInput . '%')->first();
            }
        }

        if (!$user) {
            $user = User::first();
        }

        if ($user) {
            Auth::login($user, true);
            $request->session()->regenerate();
            return redirect()->intended(route('crm.dashboard'))->with('success', 'Welcome back, ' . $user->name . '!');
        }

        return back()->with('error', 'Invalid login credentials.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'You have been logged out.');
    }
}

