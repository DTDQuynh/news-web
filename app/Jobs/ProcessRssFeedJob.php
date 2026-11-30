<?php

namespace App\Jobs;

use App\Models\Post;
use App\Models\RssSource;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

class ProcessRssFeedJob implements ShouldQueue
{
    use Queueable;
    public int $timeout = 120;

    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public RssSource $source,
        public int $limit = 10,
    ){}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info("Bat dau cao tin tu nguon: {$this->source->name}");

        $defaultUserId = User::where('role', 'admin')->value('id') ?? User::value('id');
        $inserted = 0;
        $skipped = 0;

        try {
            $response = Http::timeout(15)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'])
                ->get($this->source->url);

            if ($response->failed()) {
                Log::error("Khong the truy cap URL: {$this->source->url}");
                return;
            }

            $xml = simplexml_load_string($response->body(), SimpleXMLElement::class, LIBXML_NOCDATA);
            if (! $xml || ! isset($xml->channel->item)) {
                Log::warning("Cau truc XML khong hop le tu nguon: {$this->source->name}");
                return;
            }

            $count = 0;
            foreach ($xml->channel->item as $item) {
                if ($count >= $this->limit) {
                    break;
                }
                $count++;

                $title = trim(html_entity_decode((string) $item->title, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $originalLink = trim((string) $item->link);
                $rawDescription = (string) $item->description;
                $pubDate = (string) $item->pubDate;

                if ($title === '' || $originalLink === '') {
                    continue;
                }

                if (Post::where('original_link', $originalLink)->exists()) {
                    $skipped++;
                    continue;
                }

                $cleanText = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($rawDescription, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
                $isPublished = $this->source->publish_mode === 'auto';

                Post::create([
                    'category_id' => $this->source->category_id,
                    'user_id' => $defaultUserId,
                    'title' => Str::limit($title, 250, ''),
                    'slug' => $this->generateUniqueSlug($title),
                    'summary' => Str::limit($cleanText, 480),
                    'content' => $this->sanitizeHtml($rawDescription, $cleanText),
                    'image_url' => $this->extractImage($item, $rawDescription),
                    'rss_source' => $this->source->name,
                    'original_link' => Str::limit($originalLink, 500, ''),
                    'is_published' => $isPublished,
                    'published_at' => $isPublished ? $this->parseDate($pubDate) : null,
                ]);

                $inserted++;
            }

            Log::info("Hoan tat cao tin '{$this->source->name}': them {$inserted}, bo qua {$skipped}.");
        } catch (Throwable $e) {
            Log::error("Loi cao tin nguon {$this->source->name}: " . $e->getMessage());
        }
    }

    private function extractImage(SimpleXMLElement $item, string $rawHtml): ?string
    {
        if (isset($item->enclosure['url'])) {
            return (string) $item->enclosure['url'];
        }

        if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $rawHtml, $matches)) {
            return $matches[1];
        }

        return null;
    }

    private function sanitizeHtml(string $rawHtml, string $fallbackText): string
    {
        $cleanHtml = strip_tags($rawHtml, '<p><br><strong><em><b><i>');

        return trim($cleanHtml) ?: '<p>' . e($fallbackText) . '</p>';
    }

    private function generateUniqueSlug(string $title): string
    {
        $baseSlug = Str::slug($title) ?: 'tin-tuc';
        $slug = $baseSlug;
        $counter = 1;

        while (Post::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        return $slug;
    }

    private function parseDate(string $pubDate): Carbon
    {
        try {
            return Carbon::parse($pubDate);
        } catch (Throwable) {
            return now();
        }
    
    }
}
