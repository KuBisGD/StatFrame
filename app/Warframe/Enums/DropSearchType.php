<?php

declare(strict_types=1);

namespace App\Warframe\Enums;

/**
 * An enum for determining what is searched.
 */
enum DropSearchType: string
{
    case ITEM = 'item';
    case LOCATION = 'location';

    /**
     * Get all enum values as an array.
     *
     * @return array Array of values.
     */
    public static function values(): array
    {
        $values = [];
        foreach (self::cases() as $case) {
            $values[] = $case->value;
        }

        return $values;
    }
}