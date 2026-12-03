<?php

namespace App\Http\Controllers\Admin;

use App\Jobs\ProcessRssFeedJob;
use App\Models\RssSource;
use App\Models\Tag;
use App\Models\Category;
use App\Models\Post;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePostRequest;
use App\Http\Requests\Admin\UpdatePostRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status','all');

        $counts=[
            'all'=> Post::count(),
            'published'=>Post::where('status','published')->count(),
            'pending'=>Post::where('status','pending')->count(),
            'rejected'=> Post::where('status','rejected')->count(),
        ];

        $query = Post::query();

        if ($status!=='all'){
            $query->where('status', $status);
        }
        $posts=$query->latest()->paginate(15);
        
        return view('admin.posts.index', compact('posts', 'status', 'counts'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.posts.create', compact('categories'));
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $status =in_array($data['status'] ?? '', ['pending', 'published', 'rejected'])
            ? $data['status']
            : 'pending';

        $isPublished = $data['status'] === 'published';
        $slugBase = filled($data['slug'] ?? null)
            ? Str::slug($data['slug'])
            : Str::slug($data['title']);

        $imageUrl = null;
        if ($request->hasFile('thumbnail')) {
            $path = $request->file('thumbnail')->store('posts', 'public');
            $imageUrl = Storage::url($path);
        }

        $payload = [
            'category_id' => $data['category_id'],
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'summary' => $data['summary'] ?? null,
            'content' => $data['content'],
            'status'=> $status,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
            'image_url' => $imageUrl,
        ];

        $post = $this->createWithUniqueSlug($payload, $slugBase);

        $post->tags()->sync($request->input('tags', []));

        $message = ($status === 'pending') 
        ? 'Đã lưu bài viết vào chờ duyệt.' 
        : 'Đã xuất bản bài viết thành công.';

        return redirect()
           ->route('admin.posts.index')
           ->with('success', $message);
    }

    public function edit(Post $post): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.posts.edit', compact('post', 'categories'));
    }

    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        $data = $request->validated();
        
        $status = $data['status'] ?? $post->status;
        $isPublished = ($status === 'published');

        $slugBase = filled($data['slug'] ?? null)
            ? Str::slug($data['slug'])
            : Str::slug($data['title']);

        $payload = [
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($slugBase, $post->id),
            'summary' => $data['summary'] ?? null,
            'content' => $data['content'],
            'status' => $status,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($post->published_at ?? now()) : null,
            'rejected_reason' => ($status === 'rejected')
                ? ($request->input('rejected_reason') ?? $post->rejected_reason)
                : null,
            'is_featured' => ($status === 'rejected') ? false : $request->has('is_featured'),
            'is_breaking' => ($status === 'rejected') ? false : $request->has('is_breaking'),
        ];

        if ($request->hasFile('thumbnail')) {
            $this->deleteLocalImage($post->image_url);
            $path = $request->file('thumbnail')->store('posts', 'public');
            $payload['image_url'] = Storage::url($path);
        }

        $post->update($payload);

        $post->tags()->sync($request->input('tags', []));

        $messages = [
            'pending' => 'Đã chuyển bài viết về danh sách Chờ duyệt.',
            'published' => 'Đã duyệt và xuất bản bài viết thành công.',
            'rejected' => 'Đã chuyển bài viết sang danh sách Từ chối.',
        ];
        
        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Đã cập nhật bài viết.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $this->deleteLocalImage($post->image_url);
        $post->delete();

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Đã xóa bài viết.');
    }

    public function fetchRss(): RedirectResponse
   {
        $sources = RssSource::where('is_active', true)->get();

        if ($sources->isEmpty()) {
            return redirect()->back()->with('error', 'Chưa có nguồn tin RSS nào hoạt động trong CSDL.');
        }

        $countBefore = \App\Models\Post::count();

        foreach ($sources as $source) {
            ProcessRssFeedJob::dispatchSync($source, 15);
        }

        $countAfter = \App\Models\Post::count(); 
        $newCount = $countAfter - $countBefore;

        if ($newCount > 0) { 
            return redirect()->route('admin.posts.index') 
            ->with('success', "Cập nhật thành công! Đã cào và lưu thêm {$newCount} bài viết mới."); 
        }

        return redirect()->route('admin.posts.index')
            ->with('success', 'Đã cập nhật bài viết mới nhất');
    }

    private function createWithUniqueSlug(array $payload, string $baseSlug): Post
    {
        $attempts = 0;

        while ($attempts < 5) {
            try {
                return DB::transaction(function () use ($payload, $baseSlug, $attempts): Post {
                    $candidate = $attempts === 0
                        ? $this->uniqueSlug($baseSlug)
                        : $this->uniqueSlug($baseSlug . '-' . Str::lower(Str::random(4)));

                    return Post::create([
                        ...$payload,
                        'slug' => $candidate,
                    ]);
                });
            } catch (UniqueConstraintViolationException $e) {
                $attempts++;
                if ($attempts >= 5) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Không thể tạo slug duy nhất cho bài viết.');
    }

    private function uniqueSlug(string $baseSlug, ?int $ignoreId = null): string
    {
        $slug = $baseSlug !== '' ? $baseSlug : 'bai-viet';
        $original = $slug;
        $counter = 1;

        while (
            Post::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $original . '-' . $counter++;
        }

        return $slug;
    }

    private function deleteLocalImage(?string $imageUrl): void
    {
        if (! $imageUrl || ! str_starts_with($imageUrl, '/storage/')) {
            return;
        }

        $relativePath = Str::after($imageUrl, '/storage/');
        Storage::disk('public')->delete($relativePath);
    }

    public function approve(Post $post): RedirectResponse
    {
        $post->update([
            'status' => 'published',
            'is_published' => true,
            'published_at' => $post->published_at ?? now(),
            'rejected_reason' => null,
        ]);

        return back()->with('status', "Đã phê duyệt và xuất bản bài viết: {$post->title}");
    }

    public function reject(Request $request, Post $post): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $post->update([
            'status' => 'rejected',
            'is_published' => false,
            'rejected_reason' => $validated['reason']?? null,
        ]);

        return back()->with('success', 'Đã chuyển bài viết sang mục từ chối');
    }

    public function restore(Post $post): RedirectResponse
    {

        $post->update([
            'status' => 'pending',
        ]);

        return back()->with('success', 'Đã khôi phục bài viết sang mục chờ duyệt');
    }

    public function toggleBadge(Request $request, Post $post): RedirectResponse
    {
        $type = $request->input('type');

        if ($type === 'featured') {
           $post->update(['is_featured' => ! $post->is_featured]);
           $message = $post->is_featured ? 'Đã gán nhãn tin nổi bật.' : 'Đã bỏ nhãn tin nổi bật.';
        } elseif ($type === 'breaking') {
           $post->update(['is_breaking' => ! $post->is_breaking]);
           $message = $post->is_breaking ? 'Đã gán nhãn tin nóng.' : 'Đã bỏ nhãn tin nóng.';
        } else {
           return back();
        }

          return back()->with('status', $message);
    }


}