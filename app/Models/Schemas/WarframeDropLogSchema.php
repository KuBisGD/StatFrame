<?php

declare(strict_types=1);

namespace App\Models\Schemas;

use Illuminate\Database\Eloquent\Collection;

trait WarframeDropLogSchema
{
    protected $fillable = ['release_date', 'meta'];

    public function newCollection(array $models = [])
    {
        return new Collection($models);
    }

    protected function rules(): array
    {
        return [
            'release_date' => ['required', 'date'],
            'meta' => ['nullable', 'array']
        ];
    }
}
