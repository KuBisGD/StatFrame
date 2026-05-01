<?php

declare(strict_types=1);

namespace App\Models\Schemas;

use Illuminate\Database\Eloquent\Collection;

trait WarframeDropSchema
{
    protected $fillable = ['source', 'item', 'rarity', 'chance', 'item_ngrams'];

    public function newCollection(array $models = [])
    {
        return new Collection($models);
    }

    protected $casts = [
        'source' => 'string',
        'item' => 'string',
        'rarity' => 'string',
        'chance' => 'float',
    ];

    protected function rules(): array
    {
        return [
            'source' => ['required', 'string'],
            'item' => ['required', 'string'],
            'rarity' => ['required', 'string'],
            'chance' => ['required', 'numeric'],
        ];
    }
}
