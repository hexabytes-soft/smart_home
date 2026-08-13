<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHaAiStudioAccess
{
    public const SESSION_KEY = 'ha_ai_studio_unlocked';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get(self::SESSION_KEY)) {
            return redirect()->route('ha-ai.studio.login', $request->route('project'));
        }

        return $next($request);
    }
}
