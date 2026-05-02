<?php

declare(strict_types=1);

namespace App\Domain\Search\Algorithm;

use App\Models\WarframeDropModel;
use App\Domain\Search\Interface\SearchAlgorithmInterface;
use App\Domain\Search\SearchResult;

/**
 * Class for searching item with by n-grams.
 * 
 * Do not use this class by itself if the n-gram length is more than 3.
 */
final class ItemNGramSearch implements SearchAlgorithmInterface
{
    #[\Override]
    public function search(string $query): SearchResult
    {
        $grams = \App\Support\NGram::make($query, 4);
 
        $candidates = WarframeDropModel::select('source', 'item', 'rarity', 'chance', 'item_ngrams')
            ->whereIn('item_ngrams', $grams)
            ->project(['_id' => 0])
            ->get();

        $maxNonMatchPercent = 0.4;

        $results = $candidates->filter(function ($doc) use ($grams, $maxNonMatchPercent) {
            $matches = count(array_intersect($grams, $doc->item_ngrams));
            $total = count($grams);

            $nonMatchPercent = 1 - ($matches / $total);
            unset($doc->item_ngrams);
            return $nonMatchPercent <= $maxNonMatchPercent;
        });

        return new SearchResult(
            result: $results,
            searchQuery: $query,
            algorithm: self::class
        );
    }
}
