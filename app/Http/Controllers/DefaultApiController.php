<?php

namespace App\Http\Controllers;

use App\Support\Documentation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DefaultApiController extends Controller
{
    public function apiDocumentation(): JsonResponse
    {
        return response()->json(Documentation::warframeEndpoints());
    }
}
