<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AutoLoginBendahara
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            $bendahara = User::where('role', 'bendahara')
                ->where('is_active', true)
                ->orderBy('id')
                ->first();

            if ($bendahara) {
                Auth::login($bendahara);
            }
        }

        return $next($request);
    }
}
