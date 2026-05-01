<?php

declare(strict_types=1);

use App\Domain\Search\Interface\SearchAlgorithmInterface;
use App\Domain\Search\SearchResult;
use App\Models\WarframeDropModel;

class SourceRegexSearch implements SearchAlgorithmInterface
{
    #[Override]
    public function search(string $query): SearchResult
    {
        $result = WarframeDropModel::select('source', 'item', 'rarity', 'chance')
            ->where('source', 'regex', new \MongoDB\BSON\Regex($query, 'i'))
            ->project(['_id' => 0])
            ->get();

        return new SearchResult($result, self::class);
    }
}