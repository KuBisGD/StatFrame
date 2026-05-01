<?php

declare(strict_types=1);

namespace App\Domain\Search;

use Illuminate\Database\Eloquent\Collection;
use JsonSerializable;
use Override;

readonly class SearchResult implements JsonSerializable
{
    /**
     * The result from a search.
     *
     * @var Collection
     */
    private Collection $result; 

    public function __construct(Collection $result, public string $algorithm)
    {
        $this->result = $result->values();
    }

    #[Override]
    public function jsonSerialize(): Collection
    {
        return $this->result;
    }
}