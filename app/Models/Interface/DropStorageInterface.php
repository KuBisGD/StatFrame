<?php

namespace App\Models\Interface;

/**
 * An interface for storing a warframe drop.
 */
interface DropStorageInterface
{
    /**
     * Stores a drop in a database.
     */
    public function addDrop(string $source, string $item, string $rarity, float $chance): void;
}
