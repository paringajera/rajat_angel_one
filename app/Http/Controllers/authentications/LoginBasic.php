<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
        $request->validate([
            'email-username' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginInput = trim($request->input('email-username'));
        $password = $request->input('password');
        $remember = $request->boolean('remember');

        // Check by email
        if (Auth::attempt(['email' => $loginInput, 'password' => $password], $remember)) {
            $request->session()->regenerate();
            return redirect()->intended(route('crm.dashboard'))->with('success', 'Welcome back, ' . Auth::user()->name . '!');
        }

        // Check by name
        if (Auth::attempt(['name' => $loginInput, 'password' => $password], $remember)) {
            $request->session()->regenerate();
            return redirect()->intended(route('crm.dashboard'))->with('success', 'Welcome back, ' . Auth::user()->name . '!');
        }

        // Search for user by email or name to verify hash explicitly if needed
        $user = User::where('email', $loginInput)->orWhere('name', $loginInput)->first();
        if ($user && Hash::check($password, $user->password)) {
            Auth::login($user, $remember);
            $request->session()->regenerate();
            return redirect()->intended(route('crm.dashboard'))->with('success', 'Welcome back, ' . $user->name . '!');
        }

        return back()->withInput($request->only('email-username'))->with('error', 'Invalid email/username or password.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'You have been logged out.');
    }
}

