<?php

namespace App\Models\Interface;

/**
 * An interface for storing a drop.
 */
interface DropStorageInterface
{
    /**
     * Stores a drop in a database.
     */
    public function addDrop(string $source, string $item, string $rarity, string|float|int $chance): void;

    /**
     * Clears all data in the table.
     *
     * @return void
     */
    public function dropAll(): void;
}
