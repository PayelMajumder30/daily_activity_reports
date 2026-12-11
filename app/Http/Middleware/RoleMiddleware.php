<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    // public function handle(Request $request, Closure $next, ...$roles): Response
    // {
        
    //     if(!auth()->check()) {
    //         return redirect()->route('login');
    //     }

    //     if(!in_array(auth()->user()->role, $roles)){
    //         abort(403, 'Unauthorized');
    //     }

    //     return $next($request);

    // }

    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        
        if(!Auth()->check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

       if($user->role === null || $user->role === ''  || !in_array((string) $user->role, $roles, true)){
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Your session expired or your role could not be verified. Please log in again.']);               
                
       }

        return $next($request);

    }
}
