<?php

namespace App\Models;

use App\Models\Interface\DropStorageInterface;
use MongoDB\Laravel\Eloquent\Model;
use Override;

/**
 * Model for warframe drops.
 */
class WarframeDropModel extends Model implements DropStorageInterface
{
    protected $table = 'warframe-drops';
    protected $fillable = ['source', 'item', 'rarity', 'chance'];

    #[Override]
    public function addDrop(string $source, string $item, string $rarity, float $chance): void
    {
        static::create([
            'source' => $source,
            'item' => $item,
            'rarity' => $rarity,
            'chance' => $chance
        ]);
    }
}
