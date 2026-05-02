<?php

declare(strict_types=1);

namespace App\Domain\Search\Algorithm;

use App\Domain\Search\Interface\SearchAlgorithmInterface;
use App\Domain\Search\SearchResult;
use Override;

/**
 * Class for determining which search algorithm to use.
 */
class ItemDynamicSearch implements SearchAlgorithmInterface
{
    #[Override]
    public function search(string $query): SearchResult
    {
        $len = strlen($query);

        if ($len <= 3 || $len > 10) {
            return new ItemRegexSearch()->search($query);
        }

        return new ItemNGramSearch()->search($query);
    }
}