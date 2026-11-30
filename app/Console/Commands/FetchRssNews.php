<?php

namespace App\Console\Commands;

use App\Jobs\ProcessRssFeedJob;
use App\Models\RssSource;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('news:fetch-rss {--limit=10}')]
#[Description('Day cac nguon RSS vao queue')]
class FetchRssNews extends Command
{
    public function handle(): int
    {
        $sources = RssSource::where('is_active', true)->get();
        $limit = (int) ($this->option('limit') ?: 10);

        if ($sources->isEmpty()) {
            $this->warn('Khong co nguon RSS nao dang hoat dong.');

            return self::FAILURE;
        }

        $this->info('Dang dua ' . $sources->count() . ' nguon tin vao queue...');

        foreach ($sources as $source) {
            ProcessRssFeedJob::dispatch($source, $limit);
        }

        $this->info('Da dua cac tac vu vao queue.');

        return self::SUCCESS;
    }
}