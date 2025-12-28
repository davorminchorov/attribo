<?php

namespace App\Http\Middleware;

use App\Models\Workspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateWorkspace
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secretKey = $request->header('X-Workspace-Secret');

        if (! $secretKey) {
            return response()->json(['message' => 'Workspace secret key is missing.'], 401);
        }

        $workspace = Workspace::where('secret_key', $secretKey)->first();

        if (! $workspace) {
            return response()->json(['message' => 'Invalid workspace secret key.'], 401);
        }

        // Set the current workspace in the request or a singleton for multi-tenancy scoping
        // For now, we can attach it to the request
        $request->attributes->set('workspace', $workspace);

        return $next($request);
    }
}
