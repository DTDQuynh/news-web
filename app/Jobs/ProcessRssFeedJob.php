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
use Symfony\Component\DomCrawler\Crawler;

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

                $isAuto = in_array($this->source->publish_mode, ['auto', 'published', 'auto_publish'], true);
                $status = $isAuto ? 'published' : 'pending';
                

                $fullContent = $this->fetchFullContent($originalLink, $this->source->name);
                $finalContent = $fullContent !== ''
                    ? $fullContent
                    : $this->sanitizeHtml($rawDescription, $cleanText);

                Post::create([
                    'category_id' => $this->source->category_id,
                    'user_id' => $defaultUserId,
                    'title' => Str::limit($title, 250, ''),
                    'slug' => $this->generateUniqueSlug($title),
                    'summary' => Str::limit($cleanText, 480),
                    'content' => $finalContent,
                    'image_url' => $this->extractImage($item, $rawDescription),
                    'rss_source' => $this->source->name,
                    'original_link' => Str::limit($originalLink, 500, ''),
                    'status'=>$status,
                    'is_published'=>$isAuto,
                    'published_at'=> $isAuto ? now() : null,
                ]);

                $inserted++;
            }

            Log::info("Hoan tat cao tin '{$this->source->name}': them {$inserted}, bo qua {$skipped}.");
        } catch (Throwable $e) {
            Log::error("Loi cao tin nguon {$this->source->name}: " . $e->getMessage());
        }
    }
    private function fetchFullContent(string $url, string $rssSource): string
    {
        try {
            $response = Http::withoutVerifying()
                ->timeout(15)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                ])
                ->get($url);

            if ($response->failed()) {
                return '';
            }

            $html = $response->body();
            $crawler = new Crawler($html);

            // Ưu tiên selector cấu hình trong Admin RssSource, nếu trống dùng mặc định theo domain
            $selector = trim((string) ($this->source->content_selector ?? ''));
            if ($selector === '') {
                $selector = 'article';
                if (str_contains($url, 'vnexpress.net')) {
                    $selector = 'article.fck_detail';
                } elseif (str_contains($url, 'tuoitre.vn')) {
                    $selector = 'div.detail-content';
                } elseif (str_contains($url, 'thanhnien.vn')) {
                    $selector = 'div.detail-c-content';
                } elseif (str_contains($url, 'nhandan.vn')) {
                    $selector = 'div.article_body';
                }
            }

            if ($crawler->filter($selector)->count() > 0) {
        $node = $crawler->filter($selector);

        // Loại bỏ các khối rác/quảng cáo nếu có cấu hình strip_selectors
        $stripSelectors = trim((string) ($this->source->strip_selectors ?? ''));
        if ($stripSelectors !== '') {
            $node->filter($stripSelectors)->each(function (Crawler $subNode) {
                foreach ($subNode as $domElement) {
                    $domElement->parentNode?->removeChild($domElement);
                }
            });
        }

        // Lấy HTML nội dung và làm sạch thẻ rác
        $contentHtml = $node->html();
        return $this->cleanArticleHtml($contentHtml, $url);
    }
} catch (Throwable $e) {
    Log::error("Lỗi cào bài gốc từ {$url}: " . $e->getMessage());
}

return '';
}

    
     //Hàm sửa đường dẫn ảnh tương đối và ảnh lazy-load 
     
    private function processArticleImages(string $html, string $baseUrl): string
    {
        $parsedUrl = parse_url($baseUrl);
        $domain = ($parsedUrl['scheme'] ?? 'https') . '://' . ($parsedUrl['host'] ?? '');

        
        $html = preg_replace('/<img([^>]*?)\ssrc=["\'][^"\']*["\']([^>]*?(?:data-src|data-original)=)/i', '<img$1$2', $html) ?? $html;

        
        $html = preg_replace('/<img([^>]+)data-src=["\']([^"\']+)["\']/i', '<img$1src="$2"', $html) ?? $html;
        $html = preg_replace('/<img([^>]+)data-original=["\']([^"\']+)["\']/i', '<img$1src="$2"', $html) ?? $html;

        // 3. CHUYỂN ĐƯỜNG DẪN ẢNH TƯƠNG ĐỐI THÀNH TUYỆT ĐỐI
        
        $html = preg_replace('/src=["\']\/(?!\/)/i', 'src="' . $domain . '/', $html) ?? $html;

        return $html;
    }

    
     //Hàm làm sạch HTML nhưng GIỮ LẠI thẻ cách dòng <p>, <br> và thẻ ảnh <img>, <figure>
     
    private function cleanArticleHtml(string $html): string
    {
        

       
        $allowedTags = '<p><br><img><figure><figcaption><h2><h3><h4><strong><b><em><i><ul><ol><li><div>';

        return strip_tags($html, $allowedTags);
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
        $cleanHtml = $this->cleanArticleHtml($rawHtml);

        return $cleanHtml !== '' ? $cleanHtml : '<p>' . e($fallbackText) . '</p>';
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
