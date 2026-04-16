<?php

declare(strict_types=1);

namespace App\Warframe\Enums;

/**
 * An enum for determining what is searched.
 */
Enum DropSearchType: string
{
    case ITEM = 'item';
    case LOCATION = 'location';

    public static function values(): array
    {
        $values = [];
        foreach (self::cases() as $case) {
            $values[] = $case->value;
        }

        return $values;
    }
}