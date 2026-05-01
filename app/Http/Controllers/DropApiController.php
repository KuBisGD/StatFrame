<?php

namespace App\Http\Controllers;

use App\Warframe\Enums\DropSearchType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Domain\Search\Interface\SearchAlgorithmInterface;
use App\Domain\Search\Algorithm\ItemNGramSearch;
use App\Domain\Search\SearchResult;
use SourceRegexSearch;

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
        /** @var SearchAlgorithmInterface */
        $searchMethod = match ($request->typeEnum) {
            DropSearchType::ITEM => new ItemNGramSearch,
            DropSearchType::SOURCE => new SourceRegexSearch,
        };

        $data = $this->getData($request->name, $searchMethod);

        return response()->json($data);
    }

    /**
     * Gets drop data.
     *
     * @param string $query Part of or full item name.
     * @param SearchAlgorithmInterface $method Search method.
     * @return mixed
     */
    private function getData(string $query, SearchAlgorithmInterface $method): SearchResult
    {
        return $method->search($query);
    }
}
