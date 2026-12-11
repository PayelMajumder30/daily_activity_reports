<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use App\Models\User;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
    */

    public function store(LoginRequest $request): RedirectResponse
    {
        // Check if user exists
        $user = User::where('user_name', $request->user_name)->first();

        // Check if user exists by name
        if ($user && $user->status == 0) {
            return back()
                ->withInput($request->only('user_name'))
                ->withErrors([
                    'name' => 'Your account has been deactivated. Please contact the administrator.',
                ]);
        }

        // Authenticate user
        $request->authenticate();

        $request->session()->regenerate();

        if (auth()->user()->role == 0) {
            return redirect()->route('call-issue.dashboard');
        }

        if (auth()->user()->role == 1) {
            return redirect()->route('uploader.index');
        }

        if (auth()->user()->role == 2) {
            return redirect()->route('incident_issue_register.index');
        }

        return redirect()->route('dashboard');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
