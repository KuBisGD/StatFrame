<?php

declare(strict_types=1);

namespace App\Warframe\Drops;

use ArrayIterator;
use IteratorAggregate;
use JsonSerializable;
use Traversable;
use Override;

/**
 * A collection of warframe drops.
 *
 * @implements IteratorAggregate<int, WarframeDrop>
 */
final class WarframeDropDataDTO implements JsonSerializable, IteratorAggregate
{
    /**
     * A collection of the drops.
     *
     * @var array<int, WarframeDrop>
     */
    private array $drops = [];

    /**
     * Adds a drop to the DTO.
     *
     * @param WarframeDrop $drop The drop to add.
     * @return void
     */
    public function addDrop(WarframeDrop $drop): void
    {
        $this->drops[] = $drop;
    }

    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->drops;
    }

    #[Override]
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->drops);
    }
}
