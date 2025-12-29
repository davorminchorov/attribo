<?php

namespace App\Http\Middleware;

use App\Models\Workspace;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateWorkspace
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request):Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secretKey = $request->header('X-Workspace-Secret');

        if (! $secretKey) {
            return new JsonResponse(['message' => 'Workspace secret key is missing.'], 401);
        }

        $workspace = Workspace::where('secret_key', $secretKey)->first();

        if (! $workspace) {
            return new JsonResponse(['message' => 'Invalid workspace secret key.'], 401);
        }

        // Set the current workspace in the request
        $request->attributes->set('workspace', $workspace);

        // We could also act as a virtual user for scoping purposes
        // but for now let's just use it in the controller.
        // Actually, WorkspaceScope relies on Auth::user()->workspace_id.
        // Let's ensure the workspace is globally accessible if needed,
        // or bypass the scope when necessary.

        return $next($request);
    }
}
