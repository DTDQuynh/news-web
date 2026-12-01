@extends('layouts.admin')

@section('title', 'Quản lý nguồn tin RSS')
@section('heading', 'Quản lý nguồn tin RSS')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">Quản lý danh sách các nguồn báo tự động cào dữ liệu.</p>
    <a href="{{ route('admin.rss-sources.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus me-1"></i> Thêm Nguồn tin mới
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 60px;">STT</th>
                    <th>Tên nguồn báo</th>
                    <th>Chuyên mục</th>
                    <th>URL Feed</th>
                    <th class="text-center">Chế độ đăng</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-end" style="width: 140px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sources as $source)
                    <tr>
                        <td>{{ $sources->total() - ($sources->currentPage() - 1) * $sources->perPage() - $loop->index }}</td>
                        <td class="fw-semibold">{{ $source->name }}</td>
                        <td>{{ $source->category->name ?? '—' }}</td>
                        <td>
                            <a href="{{ $source->url }}" target="_blank" class="small text-truncate d-inline-block" style="max-width: 250px;">
                                {{ $source->url }}
                            </a>
                        </td>
                        <td class="text-center">
                            @if ($source->publish_mode === 'auto')
                                <span class="badge bg-success">Tự động đăng</span>
                            @else
                                <span class="badge bg-warning text-dark">Chờ kiểm duyệt</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($source->is_active)
                                <span class="badge bg-info">Đang bật</span>
                            @else
                                <span class="badge bg-secondary">Đã tắt</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.rss-sources.edit', $source) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                            <form action="{{ route('admin.rss-sources.destroy', $source) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa nguồn tin này?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Chưa có nguồn tin nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($sources->hasPages())
    <div class="mt-3">{{ $sources->links() }}</div>
@endif
@endsection
