<?php

declare(strict_types=1);

namespace App\Domain\Search;

use Countable;
use Illuminate\Database\Eloquent\Collection;
use JsonSerializable;
use Override;

readonly class SearchResult implements JsonSerializable, Countable
{
    /**
     * The result from a search.
     *
     * @var Collection
     */
    private Collection $result; 

    /**
     * Creates a new search result value object.
     *
     * @param Collection $result Result of a search.
     * @param class-string<\App\Domain\Search\Interface\SearchAlgorithmInterface> $algorithm Name of the used algorithm.
     */
    public function __construct(Collection $result, public string $searchQuery, public string $algorithm)
    {
        // Make sure the collection is indexed with integers.
        $this->result = $result->values();
    }

    #[Override]
    public function jsonSerialize(): Collection
    {
        return $this->result;
    }

    #[Override]
    public function count(): int
    {
        return count($this->result);
    }
}