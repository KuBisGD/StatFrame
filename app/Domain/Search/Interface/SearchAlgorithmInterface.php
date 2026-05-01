<?php

declare(strict_types=1);

namespace App\Domain\Search\Interface;

use App\Domain\Search\SearchResult;

/**
 * Interface used for searching.
 */
interface SearchAlgorithmInterface
{
    /**
     * Searches for a query.
     *
     * @param string $query
     * @return SearchResult
     */
    public function search(string $query): SearchResult;
}