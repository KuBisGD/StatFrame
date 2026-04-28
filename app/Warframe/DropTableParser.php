<?php

declare(strict_types=1);

namespace App\Warframe;

use App\Models\Interface\DropStorageInterface;
use App\Models\Interface\FetchLogInterface;
use DateTime;
use Exception;

/**
 * Parser object for Warframe drop tables. 
 *
 * @version 3.0.0
 */
final readonly class DropTableParser
{
    /**
     * Url to main drop table page.
     */
    private const string DROP_TABLE_URL = 'https://www.warframe.com/droptables';

    /**
     * Regex for finding url to current drop table page.
     */
    private const string RED_REGEX = '/(?<=<a href=").+(?=">)/';

    /**
     * Creates a new drop table parser.
     *
     * @param DropStorageInterface $dropStorage Object for storing the drop table.
     * @param FetchLogInterface $fetchLog Object for logging version of drop table.
     */
    public function __construct(private DropStorageInterface $dropStorage, private FetchLogInterface $fetchLog) {}
    
    /**
     * Runs the parser.
     *
     * @return void
     */
    public function run(): void
    {
        try {
            $url = $this->getDropTableUrl();
            $dropPageStream = fopen($url, 'r');

            if (! is_resource($dropPageStream)) {
                throw new Exception('could not open drop page stream');
            }

            echo 'Stream open to: ', $url, PHP_EOL;

            foreach ($this->parseDropTable($dropPageStream) as $drop) {
                $this->dropStorage->addDrop(
                    source: $drop['source'],
                    item: $drop['item'],
                    rarity: $drop['rarity'],
                    chance: $drop['chance']
                );
            }
        } catch (Exception $ex) {
            echo $ex->getMessage(), PHP_EOL;
        }
    }

    /**
     * Removes old date and parses new if official data is a newer version.
     *
     * @param resource $dropPageStream File pointer resource to drop table page.
     * @return \Generator<int, array{source: string, item: string, rarity: string, chance: int|float|string}>
     */
    private function parseDropTable($dropPageStream): \Generator
    {
        $parseStart = microtime(as_float: true);
        while ($line = fgets($dropPageStream)) {
            if (str_contains($line, '<p><b>Last Update:</b>')) {
                break;
            }
        }

        $dateString = fgets($dropPageStream);

        $dropVersion = DateTime::createFromFormat('d F, Y', trim($dateString));
        $dropVersion->setTime(0, 0, 0, 0);
        $shouldRun = $this->shouldParse($dropVersion);
        if ($shouldRun) {
            $this->dropStorage->dropAll();
        } else {
            echo 'Data is already up to date.', PHP_EOL;
            return;
        }

        $sectionName = null;
        $index = 1;
        while ($line = fgets($dropPageStream)) {

            if (! str_starts_with($line, '<tr') && ! str_starts_with($line, '<h3 id="') && ! str_starts_with($line, '<table><tr')) {
                // USE_FOR_DEBUG:echo 'Useless line: ', $line;

                continue;
            }

            if (str_starts_with($line, '<h3 id="')) {
                $match = [];
                preg_match('/(?<=<h3 id=")\w+(?=">)/', $line, $match);
                $sectionName = array_first($match);
                echo $index, ' => ', $sectionName, PHP_EOL;

                continue;
            }

            if (in_array($sectionName, ['missionRewards', 'transientRewards', 'relicRewards', 'sortieRewards', 'keyRewards'])) {
                yield from $this->parseRewards($line, $index);

            } elseif (in_array($sectionName, ['cetusRewards', 'deimosRewards', 'entratiLabRewards', 'hexRewards', 'solarisRewards', 'zarimanRewards'])) {
                yield from $this->parseBounty($line, $index);

            } elseif (in_array($sectionName, ['resourceByAvatar', 'sigilByAvatar', 'blueprintByAvatar', 'additionalItemByAvatar', 'modByAvatar', 'relicByAvatar'])) {
                yield from $this->parseByAvatar($line, $index);

            } else {
               // USE_FOR_DEBUG:echo 'Ignored: ', $sectionName, PHP_EOL; 
            } 
        }

        echo 'Done! (Total document count: ', $index-1, ')', PHP_EOL;
        $timeString = (string) round(microtime(as_float: true) - $parseStart, precision: 2) . 's';
        $this->fetchLog->logNew($dropVersion, ['document_count' => $index-1, 'parse_time' => $timeString]);
    }

    /**
     * Gets the url to the current drop table.
     *
     * @return string Url to drop table.
     */
    private function getDropTableUrl(): string
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => self::DROP_TABLE_URL,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_CUSTOMREQUEST => 'GET',
        ]);
        $re = curl_exec($ch);

        $matchUrl = [];
        preg_match(self::RED_REGEX, $re, $matchUrl);

        // $url = $matchUrl[0];
        $url = array_first($matchUrl);
        return $url;
    }

    /**
     * Parse general rewards.
     *
     * @param string $line line from drop table.
     * @param integer $index Index for drop count.
     * @return \Generator<int, array{source: string, item: string, rarity: string, chance: int|float|string}>
     */
    private function parseRewards(string $line, int &$index): \Generator
    {
        $locationRotationMatch = [];
        preg_match_all('/(?<=<tr[^>]{0,100}><th[^>]{0,100}>).+?(?=<\/th>(<\/tr>|<td>))/', $line, $locationRotationMatch);
        // (?<=<tr[^>]{0,100}><th[^>]{0,100}>).+?(?=<\/th><\/tr>)
        $locationRotation = $locationRotationMatch[array_key_first($locationRotationMatch)];
        $matchSize = count($locationRotation);

        if ($matchSize < 1) {
            // echo 'Useless ',$sectionName, ': ', $line;
            // use above for debugging ^^^
            // USE_FOR_DEBUG:echo 'Useless [SECTION NAME] : ', $line;
            return;
        }

        if ($matchSize > 1) {

            $firstMatch = array_key_first($locationRotationMatch);
            $location = array_shift($locationRotationMatch[$firstMatch]);
            $rotations = $locationRotationMatch[$firstMatch];

            $rotationMatch = [];
            foreach ($rotations as $rotation) {
                $thisLocationRotation = $location.', '.$rotation;
                preg_match_all('/(?<='.$rotation.'<\/th>(<\/tr>|<td>)).+?(?=(<tr[^>]{0,100}><th[^>]{0,100}>|$))/', $line, $rotationMatch);
                // (?<='.$rotation.'<\/th><\/tr>).+?(?=(<tr[^>]{0,100}><th[^>]{0,100}>|$))
                $rewardLine = $rotationMatch[0][0];

                if ($rewardLine === null) {
                    var_dump($line);
                    exit(1);
                }
                $rewardMatch = [];
                preg_match_all('/(?<=<tr><td>).+?(?=<\/td><td>)/', $rewardLine, $rewardMatch);

                $chanceStringsMatch = [];
                preg_match_all('/(?<=<\/td><td>)(\w|\s)+?(?=\s\(\d)/', $rewardLine, $chanceStringsMatch);

                $chanceFloatsMatch = [];
                preg_match_all('/(?<=\()\d+\.?\d*?(?=\%\)<\/td><\/tr>)/', $rewardLine, $chanceFloatsMatch);

                $rewardMatchSize = count($rewardMatch[0]);
                if ($rewardMatchSize !== count($chanceFloatsMatch[0])) {
                    throw new Exception('rarity and chance does not match');
                }

                for ($i = 0; $i < $rewardMatchSize; $i++) {
                    yield [
                        'source' => $thisLocationRotation ?? '$error',
                        'item' => $rewardMatch[0][$i] ?? '$error',
                        'rarity' => $chanceStringsMatch[0][$i] ?? '$error',
                        'chance' => (float) $chanceFloatsMatch[0][$i] ?? 0.00710,
                    ];
                    // USE_FOR_DEBUG:echo 'Added: d_index(', $index, ')', PHP_EOL;
                    $index++;
                }
            }

            return;
        }

        $rewardMatch = [];
        preg_match_all('/(?<=<tr><td>).+?(?=<\/td><td>)/', $line, $rewardMatch);

        $chanceStringsMatch = [];
        preg_match_all('/(?<=<\/td><td>)(\w|\s)+?(?=\s\(\d)/', $line, $chanceStringsMatch);

        $chanceFloatsMatch = [];
        preg_match_all('/(?<=\()\d+\.?\d*?(?=\%\)<\/td><\/tr>)/', $line, $chanceFloatsMatch);

        $rewardMatchSize = count($rewardMatch[0]);
        if ($rewardMatchSize !== count($chanceFloatsMatch[0])) {
            throw new Exception('rarity and chance does not match');
        }

        $firstMatch = array_key_first($locationRotationMatch);
        $location = array_shift($locationRotationMatch[$firstMatch]);

        for ($i = 0; $i < $rewardMatchSize; $i++) {
            yield [
                'source' => $location ?? '$error',
                'item' => $rewardMatch[0][$i] ?? '$error',
                'rarity' => $chanceStringsMatch[0][$i] ?? '$error',
                'chance' => (float) $chanceFloatsMatch[0][$i] ?? 0.00710,
            ];
            // USE_FOR_DEBUG:echo 'Added: d_index(', $index, ')', PHP_EOL;
            $index++;
        }
    }

    /**
     * Parse bounty rewards.
     *
     * @param string $line line from drop table.
     * @param integer $index Index for drop count.
     * @return \Generator<int, array{source: string, item: string, rarity: string, chance: int|float|string}>
     */
    private function parseBounty(string $line, int &$index): \Generator
    {
        $matchBounty = [];
        preg_match_all('/<tr[^>]*><th[^>]*>Level\s{1,3}\d+\s{1,3}-\s{1,3}\d+.+?(?=(<tr[^>]*><th[^>]*>Level\s{1,3}\d+\s{1,3}-\s{1,3}\d+|$))/', $line, $matchBounty);

        if (count($matchBounty[0]) < 1) {
            // USE_FOR_DEBUG:echo 'nothing!', PHP_EOL;

            return;
        }

        $bounties = array_shift($matchBounty);

        foreach ($bounties as $bounty) {
            $locationRotationMatch = [];
            preg_match_all('/(?<=<tr[^>]{0,50}><th[^>]{0,50}>).+?(?=<\/th><\/tr>)/', $bounty, $locationRotationMatch);
            $result = $locationRotationMatch[array_key_first($locationRotationMatch)];
            $location = array_shift($result);

            if ($result === []) {

                $itemMatch = [];
                preg_match_all('/(?<=<tr><td><\/td><td>).+?(?=<\/td><td>)/', $bounty, $itemMatch);
                $items = $itemMatch[0];

                $rarityMatch = [];
                preg_match_all('/(?<=<\/td><td>)(\w|\s)+?(?=\s\(\d)/', $bounty, $rarityMatch);
                $rarities = $rarityMatch[0];

                $chanceMatch = [];
                preg_match_all('/(?<=\()\d+\.?\d*?(?=\%\)<\/td><\/tr>)/', $bounty, $chanceMatch);
                $chance = $chanceMatch[0];

                $counter = count($items);
                for ($i = 0; $i < $counter; $i++) {
                    yield [
                        'source' => $location ?? '$error',
                        'item' => $items[$i] ?? '$error',
                        'rarity' => $rarities[$i] ?? '$error',
                        'chance' => (float) $chance[$i] ?? 0.00710,
                    ];
                    // USE_FOR_DEBUG:echo 'Added: d_index(', $index, ')', PHP_EOL;
                    $index++;
                }
            } else {
                foreach ($result as $rotation) {
                    $thisLocationRotation = $location.', '.$rotation;

                    $rotationMatch = [];
                    preg_match_all('/(?<='.$rotation.'<\/th><\/tr>).+?(?=(<tr><th colspan="3">)|$)/', $bounty, $rotationMatch);
                    $rewards = $rotationMatch[0][0];

                    $itemMatch = [];
                    preg_match_all('/(?<=<tr><td><\/td><td>).+?(?=<\/td><td>)/', $rewards, $itemMatch);
                    $items = $itemMatch[0];

                    $rarityMatch = [];
                    preg_match_all('/(?<=<\/td><td>)(\w|\s)+?(?=\s\(\d)/', $rewards, $rarityMatch);
                    $rarities = $rarityMatch[0];

                    $chanceMatch = [];
                    preg_match_all('/(?<=\()\d+\.?\d*?(?=\%\)<\/td><\/tr>)/', $rewards, $chanceMatch);
                    $chance = $chanceMatch[0];

                    $counter = count($items);
                    for ($i = 0; $i < $counter; $i++) {
                        yield [
                            'source' => $thisLocationRotation ?? '$error',
                            'item' => $items[$i] ?? '$error',
                            'rarity' => $rarities[$i] ?? '$error',
                            'chance' => (float) $chance[$i] ?? 0.00710,
                        ];
                        // USE_FOR_DEBUG:echo 'Added: d_index(', $index, ')', PHP_EOL;
                        $index++;
                    }
                }
            }
        }
    }

    /**
     * Parse rewards by avatar.
     *
     * @param string $line line from drop table.
     * @param integer $index Index for drop count.
     * @return \Generator<int, array{source: string, item: string, rarity: string, chance: int|float|string}>
     */
    private function parseByAvatar(string $line, int &$index): \Generator
    {
        $matchByAvatar = [];
        preg_match('/(?<=<tr><th>).+?(?=<\/th><th)/', $line, $matchByAvatar);

        $matchChanceByAvatar = [];
        preg_match('/(?<=<\/th><th[^>]{0,50}>).+?(?=<\/th><\/tr>)/', $line, $matchChanceByAvatar);

        $avatar = $matchByAvatar[0];
        $dropChance = $matchChanceByAvatar[0];

        $itemsMatch = [];
        preg_match_all('/<tr><td><\/td><td>(.+?)<\/td><td>(.+?)\s\((\d+\.?\d*)/', $line, $itemsMatch);
        array_shift($itemsMatch);

        $counter = count($itemsMatch[0]);
        for ($i = 0; $i < $counter; $i++) {
            yield [
                'source' => $avatar.', '.$dropChance ?? '$error',
                'item' => $itemsMatch[0][$i] ?? '$error',
                'rarity' => $itemsMatch[1][$i] ?? '$error',
                'chance' => $itemsMatch[2][$i] ?? 0.00710,
            ];
            // USE_FOR_DEBUG:echo 'Added: d_index(', $index, ')', PHP_EOL;
            $index++;
        }
    }

    /**
     * Checks if the parser should run.
     *
     * @param DateTime $dateTime Time of release for official drops.
     * @return boolean if the parser should run.
     */
    private function shouldParse(DateTime $dateTime): bool
    {
        $lates = $this->fetchLog->getTimeOfLatest();
        if ($lates instanceof DateTime) {
            // Check if version is the same
            if ((int) $dateTime->format('U') === (int) $lates->format('U')) {
                return false;
            }
        }

        return true;
    }
}
