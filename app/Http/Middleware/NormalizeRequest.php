<?php

namespace App\Http\Middleware;

use App\Warframe\Enums\DropSearchType;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeRequest
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->type ??= DropSearchType::ITEM->value;
        $request->typeEnum ??= DropSearchType::tryFrom($request->type);

        $itemName = $request->route('itemName');
        if (is_string($itemName)) {
            $request->name ??= $itemName;
        }

        return $next($request);
    }
}
