<?php

namespace App\Models;

use App\Models\Interface\FetchLogInterface;
use App\Models\Schemas\WarframeDropLogSchema;
use DateTime;
use Illuminate\Database\Eloquent\Collection;
use MongoDB\Laravel\Eloquent\Model;
use Override;
// use MongoDB\Collection;

/**
 * Model for logging version of drop data.
 */
class WarframeDropLogModel extends Model implements FetchLogInterface
{
    use WarframeDropLogSchema;

    protected $table = 'warframe-drop-log';

    #[Override]
    public function getTimeOfLatest(): ?DateTime
    {
        return self::query()
            ->orderBy('release_date', 'desc')
            ->first()
            ?->release_date;
    }

    #[Override]
    public function logNew(DateTime $date, ?array $meta = null): void
    {
        $data = [
            'release_date' => $date,
            'meta' => $meta
        ];

        validator($data, rules: $this->rules())->validate();

        static::create($data);
    }    
}
