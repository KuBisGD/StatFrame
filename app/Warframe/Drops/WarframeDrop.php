<?php

declare(strict_types=1);

namespace App\Warframe\Drops;

use JsonSerializable;

/**
 * A drop from warframe.
 */
final readonly class WarframeDrop implements JsonSerializable
{
    public function __construct(
        public string $source,
        public string $item,
        public string $rarity,
        public float $chance
    ){}

    #[\Override]
    public function jsonSerialize(): array
    {
        return get_object_vars($this);
    }
}
