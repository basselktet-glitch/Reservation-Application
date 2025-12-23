<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || $user->role !== 'owner') {
            return response()->json(['error' => 'Unauthorized: Only owners can perform this action.'], 403);
        }
        return $next($request);
    }
}