<?php

namespace App\Models;

use App\Models\Interface\DropStorageInterface;
use App\Models\Schemas\WarframeDropSchema;
use MongoDB\Laravel\Eloquent\Model;
use Override;

/**
 * Model for warframe drops.
 */
class WarframeDropModel extends Model implements DropStorageInterface
{
    use WarframeDropSchema;

    protected $table = 'warframe-drops';

    #[Override]
    public function addDrop(string $source, string $item, string $rarity, string|float|int $chance): void
    {
        $drop = [
            'source' => $source,
            'item' => $item,
            'rarity' => $rarity,
            'chance' => $chance
        ];

        validator($drop, rules: $this->rules())->validate();

        $drop['chance'] = (float) $chance; 

        static::create($drop);
    }

    #[Override]
    public function dropAll(): void
    {
        \DB::connection('mongodb')->getMongoDB()->dropCollection($this->table);
    }

    protected static function booted(): void
    {
        static::saving(fn ($model) => $model->item_ngrams = trim($model->item) |> \App\Support\NGram::make(...));
    }
}
