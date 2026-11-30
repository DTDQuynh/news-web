<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRssSourceRequest;
use App\Http\Requests\Admin\UpdateRssSourceRequest;
use App\Models\Category;
use App\Models\RssSource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\DomCrawler\Crawler;
use Throwable;

class RssSourceController extends Controller
{
    public function index(): View
    {
        $sources = RssSource::with('category')
            ->latest('id')
            ->paginate(10);

        return view('admin.rss_sources.index', compact('sources'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.rss_sources.create', compact('categories'));
    }

    public function store(StoreRssSourceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null)
            ? Str::slug($data['slug'])
            : Str::slug($data['name']) . '-' . time();
        $data['is_active'] = $request->has('is_active');

        RssSource::create($data);

        return redirect()
            ->route('admin.rss-sources.index')
            ->with('success', 'Đã thêm nguồn tin mới.');
    }

    public function edit(RssSource $rssSource): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.rss_sources.edit', compact('rssSource', 'categories'));
    }

    public function update(UpdateRssSourceRequest $request, RssSource $rssSource): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null)
            ? Str::slug($data['slug'])
            : Str::slug($data['name']);
        $data['is_active'] = $request->has('is_active');

        $rssSource->update($data);

        return redirect()
            ->route('admin.rss-sources.index')
            ->with('success', 'Đã cập nhật nguồn tin.');
    }

    public function destroy(RssSource $rssSource): RedirectResponse
    {
        $rssSource->delete();

        return redirect()
            ->route('admin.rss-sources.index')
            ->with('success', 'Đã xóa nguồn tin.');
    }

    public function testCrawl(Request $request): JsonResponse
    {
        $request->validate([
            'test_url' => 'required|url',
            'title_selector' => 'nullable|string',
            'summary_selector' => 'nullable|string',
            'content_selector' => 'nullable|string',
            'image_selector' => 'nullable|string',
            'strip_selectors' => 'nullable|string',
        ]);

        try {
            $response = Http::withoutVerifying()
                ->timeout(15)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'vi-VN,vi;q=0.9,en-US;q=0.8',
                ])
                ->get($request->input('test_url'));

            if ($response->failed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể kết nối đến URL mẫu (HTTP ' . $response->status() . ').',
                ], 400);
            }

            $html = $response->body();
            if (trim($html) === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Trang mẫu trả về nội dung rỗng.',
                ], 400);
            }

            $crawler = new Crawler($html, $request->input('test_url'));

            $stripSelectors = array_filter(array_map('trim', explode(',', (string) $request->input('strip_selectors', ''))));
            foreach ($stripSelectors as $selector) {
                try {
                    $crawler->filter($selector)->each(function (Crawler $node) {
                        $domNode = $node->getNode(0);
                        if ($domNode && $domNode->parentNode) {
                            $domNode->parentNode->removeChild($domNode);
                        }
                    });
                } catch (Throwable) {
                    continue;
                }
            }

            $titleSelector = trim((string) $request->input('title_selector')) ?: 'h1';
            $titleNode = $this->safeFilter($crawler, $titleSelector);
            $title = ($titleNode && $titleNode->count() > 0)
                ? trim($titleNode->first()->text(''))
                : 'Không tìm thấy tiêu đề với selector: ' . $titleSelector;

            $summarySelector = trim((string) $request->input('summary_selector')) ?: 'p.description, .sapo, .summary';
            $summaryNode = $this->safeFilter($crawler, $summarySelector);
            $summary = ($summaryNode && $summaryNode->count() > 0)
                ? trim($summaryNode->first()->text(''))
                : 'Không tìm thấy tóm tắt';

            $contentSelector = trim((string) $request->input('content_selector')) ?: 'article, .fck_detail, .detail-content';
            $contentNode = $this->safeFilter($crawler, $contentSelector);
            $content = ($contentNode && $contentNode->count() > 0)
                ? trim(Str::limit(strip_tags($contentNode->first()->html('')), 300))
                : 'Không tìm thấy nội dung chi tiết';

            $imageSelector = trim((string) $request->input('image_selector')) ?: 'article img, .fck_detail img, img';
            $imageNode = $this->safeFilter($crawler, $imageSelector);
            $imageUrl = null;
            if ($imageNode && $imageNode->count() > 0) {
                $firstImg = $imageNode->first();
                $imageUrl = $firstImg->attr('data-src') ?: $firstImg->attr('src');
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'title' => $title,
                    'summary' => $summary,
                    'content_preview' => $content,
                    'image_url' => $imageUrl,
                ],
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi bóc tách dữ liệu: ' . $e->getMessage(),
            ], 422);
        }
    }

    private function safeFilter(Crawler $crawler, string $selector): ?Crawler
    {
        try {
            return $crawler->filter($selector);
        } catch (Throwable) {
            return null;
        }
    }
}