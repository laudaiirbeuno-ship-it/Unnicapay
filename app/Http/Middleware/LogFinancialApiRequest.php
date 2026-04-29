<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class LogFinancialApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $started = microtime(true);

        $response = $next($request);

        $ms = round((microtime(true) - $started) * 1000, 2);
        Log::channel('single')->info('financial_api', [
            'method' => $request->method(),
            'path' => $request->path(),
            'status' => $response->getStatusCode(),
            'ms' => $ms,
            'user_id' => $request->user()?->id,
        ]);

        return $response;
    }
}
