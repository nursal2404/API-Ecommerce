<?php

namespace App\Http\Middleware;

use Illuminate\Support\Facades\Log;
use Closure;
use Illuminate\Http\Request;

class VerifyAccess
{
    public function handle(Request $request, Closure $next)
    {
        Log::info('VerifyAccess invoked', [
            'header' => $request->header('X-Access-Key'),
            'env' => env('ACCESS_KEY'),
            'route' => $request->path()
        ]);

        $headerKey = $request->header('X-Access-Key');
        $serverKey = env('ACCESS_KEY');

        if ($headerKey !== $serverKey) {
            Log::warning('VerifyAccess denied', ['header'=>$headerKey, 'expected'=>$serverKey]);
            return response()->json(['message' => 'Access denied. Invalid key.'], 403);
        }

        return $next($request);
    }
}
