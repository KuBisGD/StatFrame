<?php

namespace Tests\Unit;

use App\Domain\Search\SearchResult;
use PHPUnit\Framework\TestCase;
use App\Warframe\DropTableParser;
use App\Models\WarframeDropModel;
use App\Models\WarframeDropLogModel;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Collection;
use Override;

class SearchTest extends TestCase
{
    private SearchResult $searchResult;

    private int $size;

    private string $query;

    private string $algorithm;

    private Collection $collection;

    function setUp(): void
    {
        parent::setUp();
        $this->size = 5;
        $this->collection = $this->makeCollection($this->size);
        $this->query = 'DUMMY_TEST_QUERY';
        $this->algorithm = 'DUMMY_ALGORITHM';
        $this->searchResult = new SearchResult($this->collection, $this->query, $this->algorithm);
    }

    public function testSearchResultInterfaces(): void
    {
        $this->assertEquals($this->size, count($this->searchResult), 'Test Countable');
        $this->assertEquals(json_encode($this->collection->toArray()), json_encode($this->collection), 'Test JsonSerializable');
    }

    public function testSearchResultProperties(): void
    {
        $this->assertTrue(property_exists($this->searchResult, 'searchQuery'), 'Search has a query');
        $this->assertEquals($this->query, $this->searchResult->searchQuery, 'Search has correct query');

        $this->assertTrue(property_exists($this->searchResult, 'algorithm'), 'Search has an algorithm');
        $this->assertEquals($this->algorithm, $this->searchResult->algorithm, 'Search has correct algorithm');
    }

    private function makeCollection(int $size): Collection
    {
        $content = new class implements Arrayable {

            private $content = [];

            public function add(mixed $item): void
            {
                $this->content[] = $item;
            }

            #[Override]
            public function toArray()
            {
                return $this->content;
            }
        };

        foreach (range(1, $size) as $n) {
            $content->add($n);
        }

        return new Collection($content);
    }
}
