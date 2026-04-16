<?php

namespace App\Http\Controllers;

use App\Warframe\Enums\DropSearchType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DropApiController extends Controller
{
    /**
     * Gets a drop from a json body.
     *
     * @param Request $req The request.
     * @return JsonResponse Requested data or error message.
     */
    public function getDataWithBody(Request $req): JsonResponse
    {
        $req->headers->set('Accept', 'application/json');
        $req->validate([
            'type' => ['required', Rule::in(DropSearchType::values())],
            'name' => ['required', 'min:3']
        ]);
   
        $data = ['query' => $req->name];

        return response()->json($data);
    }

    /**
     * Gets drops form only the url.
     *
     * @param string $itemName Item name or part of an items name.
     * @return JsonResponse Drop data if any exists.
     */
    public function getDataUrl(string $itemName): JsonResponse
    {
        return response()->json([
            'query' => $itemName
        ]);
    }
}
