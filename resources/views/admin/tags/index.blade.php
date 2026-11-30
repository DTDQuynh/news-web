@extends('layouts.admin')

@section('title', 'Quản lý thẻ')

@section('content')
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card shadow border-0 p-3">
                <h5 class="fw-bold mb-3">Thêm thẻ mới</h5>

                <form action="{{ route('admin.tags.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Tên thẻ</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            class="form-control @error('name') is-invalid @enderror"
                            placeholder="Ví dụ: Công nghệ, Tài chính"
                            required
                        >
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Lưu thẻ</button>
                </form>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow border-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Tên thẻ</th>
                            <th>Slug</th>
                            <th>Số bài viết</th>
                            <th class="text-center">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tags as $tag)
                            <tr>
                                <td class="fw-bold">{{ $tag->name }}</td>
                                <td><code>{{ $tag->slug }}</code></td>
                                <td>
                                    <span class="badge bg-info text-dark">{{ $tag->posts_count }} bài</span>
                                </td>
                                <td class="text-center">
                                    <form
                                        action="{{ route('admin.tags.destroy', $tag) }}"
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Xóa thẻ này?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Xóa">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-3 text-muted">Chưa có thẻ nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($tags->hasPages())
                <div class="mt-3">
                    {{ $tags->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection