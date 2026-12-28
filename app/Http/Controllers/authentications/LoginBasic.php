<?php

namespace App\Http\Controllers\authentications;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserLoginHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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

        $user = User::where('email', $loginInput)->orWhere('name', $loginInput)->first();

        if ($user && !$user->isEnabled()) {
            UserLoginHistory::create([
                'user_id' => $user->id,
                'email_attempted' => $loginInput,
                'status' => 'blocked',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'logged_in_at' => now(),
            ]);

            return back()->withInput($request->only('email-username'))
                ->with('error', 'Your account is disabled. Please contact administrator.');
        }

        if ($user && Hash::check($password, $user->password)) {
            Auth::login($user, $remember);
            $request->session()->regenerate();

            $user->forceFill([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ])->save();

            $history = UserLoginHistory::create([
                'user_id' => $user->id,
                'email_attempted' => $loginInput,
                'status' => 'success',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'logged_in_at' => now(),
            ]);

            $request->session()->put('login_history_id', $history->id);

            return redirect()->intended(route('crm.dashboard'))
                ->with('success', 'Welcome back, ' . $user->name . '!');
        }

        UserLoginHistory::create([
            'user_id' => $user?->id,
            'email_attempted' => $loginInput,
            'status' => 'failed',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'logged_in_at' => now(),
        ]);

        return back()->withInput($request->only('email-username'))->with('error', 'Invalid email/username or password.');
    }

    public function logout(Request $request)
    {
        $historyId = $request->session()->get('login_history_id');
        if ($historyId) {
            UserLoginHistory::where('id', $historyId)->update([
                'logged_out_at' => now(),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'You have been logged out.');
    }
}
