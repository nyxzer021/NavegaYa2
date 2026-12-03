<?php

namespace App\Http\Middleware;

use App\Models\UserSanction;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceUserSanction
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ($block = UserSanction::activeBlock($request->user()))) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) {
                return response()->json(['message' => $block->loginMessage()], 403);
            }

            return redirect()->route('login')->withErrors(['email' => $block->loginMessage()]);
        }

        return $next($request);
    }
}
