<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use App\Models\User;

class ForgetPasswordController extends Controller
{
    public function update(Request $request)
    {
        // Validation
        $request->validate([
            'user_name' => ['required', 'string'],
            'old_password' => ['required'],
            'new_password' => [
                'required',
                'confirmed',
                'string',
                'size:8',
            ],
        ]);

        // Find user by username
        $user = User::where('user_name', $request->user_name)->first();

        // Check user exists and is active
        if (!$user || $user->status == 0) {
            return back()->withErrors([
                'user_name' => 'Invalid username or account is inactive.',
            ])->withInput($request->only('user_name'));
        }

        // Verify old password
        if (!Hash::check($request->old_password, $user->password)) {
            return back()->withErrors([
                'old_password' => 'Your old password is incorrect.',
            ])->withInput($request->only('user_name'));
        }

        // Prevent using the same old password
        if (Hash::check($request->new_password, $user->password)) {
            return back()->withErrors([
                'new_password' => 'New password must be different from your old password.',
            ])->withInput($request->only('user_name'));
        }

        // Update password
        $user->password = Hash::make($request->new_password);
        $user->save();

        return redirect()->route('login')->with(
            'status',
            'Password changed successfully. Please login with your new password.'
        );
    }
}
