<?php

declare(strict_types=1);

namespace App\Warframe;

use App\Models\Interface\DropStorageInterface;
use App\Models\Interface\FetchLogInterface;
use DateTime;
use Exception;

/**
 * @version 2.0.0
 */
final readonly class DropTableParser
{
    private const string DROP_TABLE_URL = 'https://www.warframe.com/droptables';

    private const string RED_REGEX = '/(?<=<a href=").+(?=">)/';


    public function __construct(private DropStorageInterface $dropStorage, private FetchLogInterface $fetchLog)
    {
        // $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    
    /**
     * Undocumented function
     *
     * @param boolean $output
     * @return void
     */
    public function run(bool $output = false): void
    {
        if (! $output) {
            ob_start();
        }

        foreach ($this->parse() as $drop) {
            $this->dropStorage->addDrop(
                source: $drop['source'],
                item: $drop['item'],
                rarity: $drop['rarity'],
                chance: $drop['chance']
            );
        }


        if (! $output) {
            ob_end_clean();
        }
    }

    /**
     * Parse drop table but does not remove old data
     */
    public function parse(): \Generator
    {
        $c = curl_init();
        curl_setopt_array($c, [
            CURLOPT_URL => self::DROP_TABLE_URL,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_CUSTOMREQUEST => 'GET',
        ]);
        $re = curl_exec($c);

        $matchUrl = [];
        preg_match(self::RED_REGEX, $re, $matchUrl);

        $url = $matchUrl[0];
        echo $url;
        $dropPageStream = fopen($url, 'r');

        if (! is_resource($dropPageStream)) {
            throw new Exception('could not open drop page stream');
        }

        echo 'Stream open to: ', $url, PHP_EOL;

        while ($line = fgets($dropPageStream)) {
            if (str_contains($line, '<p><b>Last Update:</b>')) {
                break;
            }
        }

        $dateString = fgets($dropPageStream);

        $dropVersion = DateTime::createFromFormat('d F, Y', trim($dateString));
        $dropVersion->setTime(0, 0, 0, 0);
        $shouldRun = $this->shouldParse($dropVersion);

        var_dump($shouldRun);

        if ($shouldRun) {
            $this->fetchLog->logNew($dropVersion);
            $this->dropStorage->dropAll();
        } else {
            echo 'Data is already up to date.', PHP_EOL;
            return;
        }

        $sectionName = null;
        $index = 1;
        while ($line = fgets($dropPageStream)) {

            if (! str_starts_with($line, '<tr') && ! str_starts_with($line, '<h3 id="') && ! str_starts_with($line, '<table><tr')) {
                echo 'Useless line: ', $line;

                continue;
            }

            if (str_starts_with($line, '<h3 id="')) {
                $match = [];
                preg_match('/(?<=<h3 id=")\w+(?=">)/', $line, $match);
                $sectionName = $match[0];
                echo 'New header found! '.$sectionName, PHP_EOL;

                continue;
            }

            if (in_array($sectionName, ['missionRewards', 'transientRewards', 'relicRewards', 'sortieRewards', 'keyRewards'])) {
                $locationRotationMatch = [];
                preg_match_all('/(?<=<tr[^>]{0,100}><th[^>]{0,100}>).+?(?=<\/th>(<\/tr>|<td>))/', $line, $locationRotationMatch);
                // (?<=<tr[^>]{0,100}><th[^>]{0,100}>).+?(?=<\/th><\/tr>)
                $locationRotation = $locationRotationMatch[array_key_first($locationRotationMatch)];
                $matchSize = count($locationRotation);

                if ($matchSize < 1) {
                    echo 'Useless ',$sectionName, ': ', $line;

                    continue;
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
                            echo 'Added: d_index(', $index, ')', PHP_EOL;
                            $index++;
                        }
                    }

                    continue;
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
                    echo 'Added: d_index(', $index, ')', PHP_EOL;
                    $index++;
                }

                continue;
            }
            if (in_array($sectionName, ['cetusRewards', 'deimosRewards', 'entratiLabRewards', 'hexRewards', 'solarisRewards', 'zarimanRewards'])) {
                $matchBountie = [];
                preg_match_all('/<tr[^>]*><th[^>]*>Level\s{1,3}\d+\s{1,3}-\s{1,3}\d+.+?(?=(<tr[^>]*><th[^>]*>Level\s{1,3}\d+\s{1,3}-\s{1,3}\d+|$))/', $line, $matchBountie);

                if (count($matchBountie[0]) < 1) {
                    echo 'nohting!', PHP_EOL;

                    continue;
                }

                $bounties = array_shift($matchBountie);

                foreach ($bounties as $bountie) {
                    $locationRotationMatch = [];
                    preg_match_all('/(?<=<tr[^>]{0,50}><th[^>]{0,50}>).+?(?=<\/th><\/tr>)/', $bountie, $locationRotationMatch);
                    $result = $locationRotationMatch[array_key_first($locationRotationMatch)];
                    $location = array_shift($result);

                    if ($result === []) {

                        $itemMatch = [];
                        preg_match_all('/(?<=<tr><td><\/td><td>).+?(?=<\/td><td>)/', $bountie, $itemMatch);
                        $items = $itemMatch[0];

                        $rarityMatch = [];
                        preg_match_all('/(?<=<\/td><td>)(\w|\s)+?(?=\s\(\d)/', $bountie, $rarityMatch);
                        $rarities = $rarityMatch[0];

                        $chanceMatch = [];
                        preg_match_all('/(?<=\()\d+\.?\d*?(?=\%\)<\/td><\/tr>)/', $bountie, $chanceMatch);
                        $chance = $chanceMatch[0];

                        $counter = count($items);
                        for ($i = 0; $i < $counter; $i++) {
                            yield [
                                'source' => $location ?? '$error',
                                'item' => $items[$i] ?? '$error',
                                'rarity' => $rarities[$i] ?? '$error',
                                'chance' => (float) $chance[$i] ?? 0.00710,
                            ];
                            echo 'Added: d_index(', $index, ')', PHP_EOL;
                            $index++;
                        }
                    } else {
                        foreach ($result as $rotation) {
                            $thisLocationRotation = $location.', '.$rotation;

                            $rotationMatch = [];
                            preg_match_all('/(?<='.$rotation.'<\/th><\/tr>).+?(?=(<tr><th colspan="3">)|$)/', $bountie, $rotationMatch);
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
                                echo 'Added: d_index(', $index, ')', PHP_EOL;
                                $index++;
                            }
                        }
                    }
                }

                continue;
            }
            if (in_array($sectionName, ['resourceByAvatar', 'sigilByAvatar', 'blueprintByAvatar', 'additionalItemByAvatar', 'modByAvatar', 'relicByAvatar'])) {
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
                    echo 'Added: d_index(', $index, ')', PHP_EOL;
                    $index++;
                }

                continue;
            }
            echo 'Ignored: ', $sectionName, PHP_EOL;
        }
    }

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

    private function createDatabaseTables(): void
    {
        // removed                 chance_string varchar(8),
        // $this->pdo->query(<<<'SQL'
        //     CREATE TABLE IF NOT EXISTS item_drop_data(
        //         d_index int PRIMARY KEY AUTO_INCREMENT, 
        //         source varchar(128), 
        //         item varchar(64), 
        //         rarity varchar(16),
        //         chance float
        //     )
        // SQL);

        // echo 'New tables created!', PHP_EOL;
    }

    private function dropTables(): void
    {
        // $this->pdo->query(<<<'SQL'
        //     DROP TABLE IF EXISTS item_drop_data
        // SQL);

        // echo 'Old tables removed!', PHP_EOL;
    }
}
