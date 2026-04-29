<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateRouteString
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $itemName = $request->route('itemName');
        if (strlen($itemName) < 3) {
            return response()->json(['message' => 'Search name must have a min length of 3'], 422);
        }

        return $next($request);
    }
}
