<?php

use App\Models\WarframeDropLogModel;
use App\Models\WarframeDropModel;
use App\Warframe\DropTableParser;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('drop:fetch', function () {
    $this->comment('Parsing new drop-table...');
    $parser = new DropTableParser(new WarframeDropModel(), new WarframeDropLogModel());
    $parser->run();
    $this->comment('drop:fetch is done!');
});

Artisan::command('drop:index', fn () => DB::connection('mongodb')
    ->getMongoDB()
    ->selectCollection('warframe-drops')
    ->createIndex(['item_ngrams' => 1])
);
