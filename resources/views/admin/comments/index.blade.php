@extends('layouts.admin')

@section('title', 'Quản lý bình luận')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Quản lý bình luận</h1>
</div>

@if (session('status'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('status') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Người bình luận</th>
                        <th>Bài viết</th>
                        <th>Nội dung</th>
                        <th>Ngày gửi</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($comments as $comment)
                        <tr>
                            <td>{{ $comment->id }}</td>
                            <td>{{ $comment->user->name ?? 'Người dùng đã xóa' }}</td>
                            <td>
                                @if ($comment->post)
                                    <a href="{{ route('posts.show', $comment->post->slug) }}" target="_blank">
                                        {{ \Illuminate\Support\Str::limit($comment->post->title, 45) }}
                                    </a>
                                @else
                                    <span class="text-muted">Bài viết đã xóa</span>
                                @endif
                            </td>
                            <td>{{ \Illuminate\Support\Str::limit($comment->content, 80) }}</td>
                            <td>{{ $comment->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="text-end">
                                <form action="{{ route('admin.comments.destroy', $comment) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Bạn có chắc muốn xóa bình luận này không?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Chưa có bình luận nào trong hệ thống.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if ($comments->hasPages())
    <div class="mt-3">
        {{ $comments->links() }}
    </div>
@endif
@endsection