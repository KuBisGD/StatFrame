<?php

declare(strict_types=1);

namespace App\Models\Interface;

use DateTime;

/**
 * Interface for logging when
 */
interface FetchLogInterface
{
    /**
     * Gets the time of the latest data fetch.
     *
     * @return DateTime|null Date and time or null if none exists.
     */
    public function getTimeOfLatest(): ?DateTime;

    /**
     * Logs the time of a new data fetch.
     *
     * @param array $meta Meta date for the fetch.
     * @return void
     */
    public function logNew(DateTime $date, ?array $meta = null): void;
}
