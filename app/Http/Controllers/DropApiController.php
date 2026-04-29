<?php

namespace App\Http\Controllers;

use App\Models\WarframeDropModel;
use App\Warframe\Enums\DropSearchType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DropApiController extends Controller
{
    /**
     * Severs the data to the user.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function serveData(Request $request): JsonResponse
    {
        $data = match ($request->typeEnum) {
            DropSearchType::ITEM => $this->getByItem($request->name),
            DropSearchType::LOCATION => $this->getByLocation($request->name),
            default => ['message' => 'INTERNAL_INVALID_TYPE']
        };
        return response()->json($data);
    }

    /**
     * Gets drops by an item query.
     *
     * @param string $query Part of or full item name.
     * @return mixed
     */
    private function getByItem(string $query): Collection
    {
        return WarframeDropModel::select('source', 'item', 'rarity', 'chance')
            ->where('item', 'regex', new \MongoDB\BSON\Regex($query, 'i'))
            ->project(['_id' => 0])
            ->get();
    }

    /**
     * Gets drops by a location query.
     *
     * @param string $query Part of or full location name.
     * @return mixed
     */
    private function getByLocation(string $query): Collection
    {
        return WarframeDropModel::select('source', 'item', 'rarity', 'chance')
            ->where('source', 'regex', new \MongoDB\BSON\Regex($query, 'i'))
            ->project(['_id' => 0])
            ->get();
    }
}
