<?php

namespace App\Http\Middleware;

use App\Warframe\Enums\DropSearchType;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ValidateBody
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');
        $request->validate([
            'type' => ['required', Rule::in(DropSearchType::values())],
            'name' => ['required', 'min:3']
        ]);

        return $next($request);
    }
}
