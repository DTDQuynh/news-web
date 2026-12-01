@extends('layouts.admin')

@section('title', 'Quản lý bài viết')
@section('heading', 'Quản lý bài viết')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted mb-0">Danh sách toàn bộ tin tức trên hệ thống.</p>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <form action="{{ route('admin.posts.fetch-rss') }}"
              method="POST"
              class="m-0"
              onsubmit="const btn = this.querySelector('button'); btn.disabled = true; btn.innerHTML = '<i class=\'fa-solid fa-spinner fa-spin me-1\'></i> Đang cập nhật...';">
            @csrf
            <button type="submit" class="btn btn-outline-primary btn-sm">
                 Cập nhật tin tức tự động
            </button>
        </form>
        <a href="{{ route('admin.posts.create') }}" class="btn btn-primary btn-sm">
            + Viết bài mới
        </a>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $status === 'all' ? 'active fw-bold' : '' }}"
           href="{{ route('admin.posts.index', ['status' => 'all']) }}">
            Tất cả ({{ $counts['all'] }})
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link text-warning {{ $status === 'pending' ? 'active fw-bold' : '' }}"
           href="{{ route('admin.posts.index', ['status' => 'pending']) }}">
            Chờ duyệt ({{ $counts['pending'] }})
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link text-success {{ $status === 'published' ? 'active fw-bold' : '' }}"
           href="{{ route('admin.posts.index', ['status' => 'published']) }}">
            Đã xuất bản ({{ $counts['published'] }})
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link text-danger {{ $status === 'rejected' ? 'active fw-bold' : '' }}"
           href="{{ route('admin.posts.index', ['status' => 'rejected']) }}">
            Từ chối ({{ $counts['rejected'] }})
        </a>
    </li>
</ul>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 60px;">STT</th>
                    <th style="width: 80px;">Ảnh</th>
                    <th>Tiêu đề</th>
                    <th style="width: 140px;">Danh mục</th>
                    <th style="width: 130px;">Tác giả</th>
                    <th class="text-center" style="width: 130px;">Trạng thái</th>
                    <th class="text-center" style="width: 90px;">Lượt xem</th>
                    <th class="text-end" style="width: 180px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($posts as $post)
                    <tr>
                        <td>{{ $posts->total() - (($posts->currentPage() - 1) * $posts->perPage() + $loop->index) }}</td>
                        <td>
                            @if ($post->image_url)
                                <img src="{{ $post->image_url }}"
                                     alt="{{ $post->title }}"
                                     class="rounded object-fit-cover"
                                     style="width: 60px; height: 42px;">
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold">{{ \Illuminate\Support\Str::limit($post->title, 55) }}</div>
                            <div class="text-muted small">
                                {{ $post->published_at?->format('d/m/Y H:i') ?? $post->created_at->format('d/m/Y H:i') }}
                                @if ($post->rss_source)
                                    <span class="badge bg-info-subtle text-info-emphasis ms-1">{{ $post->rss_source }}</span>
                                @endif
                            </div>
                        </td>
                        <td>{{ $post->category->name ?? '—' }}</td>
                        <td class="small">{{ $post->user->name ?? 'Hệ thống' }}</td>
                        <td class="text-center">
                            @if ($post->status === 'published')
                                <span class="badge bg-success">Đã duyệt</span>
                            @elseif ($post->status === 'pending')
                                <span class="badge bg-warning text-dark">Chờ duyệt</span>
                            @else
                                <span class="badge bg-danger" title="{{ $post->rejected_reason }}">Từ chối</span>
                            @endif

                            @if($post->status !=='rejected')
                            <div class="mt-1">
                                <form action="{{ route('admin.posts.badge', $post) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="type" value="featured">
                                    <button type="submit"
                                            class="btn btn-sm py-0 px-1 {{ $post->is_featured ? 'btn-warning' : 'btn-outline-secondary' }}"
                                            title="Tin nổi bật">
                                        <i class="fa-solid fa-star"></i>
                                    </button>
                                </form>

                                <form action="{{ route('admin.posts.badge', $post) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="type" value="breaking">
                                    <button type="submit"
                                            class="btn btn-sm py-0 px-1 {{ $post->is_breaking ? 'btn-danger' : 'btn-outline-secondary' }}"
                                            title="Tin nóng">
                                        <i class="fa-solid fa-fire"></i>
                                    </button>
                                </form>
                            </div>
                            @endif
                            
                        </td>
                        <td class="text-center">{{ number_format($post->views_count, 0, ',', '.') }}</td>
                        <td class="text-end">
                            @if ($post->status === 'pending')
                                <form action="{{ route('admin.posts.approve', $post) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-success" title="Duyệt đăng bài">
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                </form>

                                <form action="{{ route('admin.posts.reject', $post) }}" method="POST" class="d-inline"
                                onsubmit="return confirm('Bạn chắc chắn muốn từ chối bài viết này?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-danger" title="Từ chối bài">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </form>
                                
                            @endif

                            @if ($post->status === 'rejected')
                                <form action="{{ route('admin.posts.restore', $post) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-primary" title="Khôi phục">
                                        Khôi phục
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('admin.posts.edit', $post) }}" class="btn btn-sm btn-outline-primary">
                                    Sửa
                                </a>
                                
                            @endif
                            

                            <form action="{{ route('admin.posts.destroy', $post) }}"
                                  method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Xóa bài viết này?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Chưa có bài viết nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($posts->hasPages())
    <div class="mt-3">
        {{ $posts->links() }}
    </div>
@endif
@endsection