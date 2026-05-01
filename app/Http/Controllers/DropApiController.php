<?php

namespace App\Http\Controllers;

use App\Warframe\Enums\DropSearchType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Domain\Search\Interface\SearchAlgorithmInterface;
use App\Domain\Search\Algorithm\ItemNGramSearch;
use App\Domain\Search\Algorithm\SourceRegexSearch;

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
        $algorithm = $this->getSearchAlgorithm($request->typeEnum);

        $searchResult = $algorithm->search($request->name);

        if ($searchResult->algorithm !== $algorithm::class) {
            return response()->json(['message' => 'Search algorithm mismatch'], status: 500);
        }

        return response()->json($searchResult);
    }

    /**
     * Gets the algorithm for a search.
     *
     * @param DropSearchType $searchType Enum for the search type.
     * @return SearchAlgorithmInterface The search algorithm.
     */
    public function getSearchAlgorithm(DropSearchType $searchType): SearchAlgorithmInterface
    {
        return match ($searchType) {
            DropSearchType::ITEM => new ItemNGramSearch,
            DropSearchType::SOURCE => new SourceRegexSearch,
        };
    }
}
