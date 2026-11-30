<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('news:fetch-rss --limit=10')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->onSuccess(function () {
        Log::info('Da chay lenh cao tin RSS dinh ky.');
    })
    ->onFailure(function () {
        Log::error('Loi chay lenh cao tin RSS dinh ky.');
    });