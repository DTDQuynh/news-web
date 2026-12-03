@extends('layouts.admin')

@section('title', 'Chỉnh sửa bài viết')
@section('heading', 'Chỉnh sửa bài viết')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0 text-gray-800">
            Chỉnh sửa bài viết: <span class="text-primary">{{ Str::limit($post->title, 50) }}</span>
        </h4>
        <a href="{{ route('admin.posts.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <div class="fw-bold mb-1">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> Vui lòng kiểm tra lại dữ liệu nhập vào:
            </div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form action="{{ route('admin.posts.update', $post) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h6 class="m-0 fw-bold text-primary">Nội dung bài viết</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="title" class="form-label fw-bold">Tiêu đề bài viết <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $post->title) }}" required placeholder="Nhập tiêu đề bài viết...">
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="slug" class="form-label fw-bold">Đường dẫn-Slug</label>
                            <input type="text" class="form-control @error('slug') is-invalid @enderror" id="slug" name="slug" value="{{ old('slug', $post->slug) }}" placeholder="Tự động tạo từ tiêu đề nếu để trống">
                            @error('slug')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="summary" class="form-label fw-bold">Tóm tắt ngắn</label>
                            <textarea class="form-control @error('summary') is-invalid @enderror" id="summary" name="summary" rows="3" placeholder="Mô tả ngắn gọn nội dung bài viết...">{{ old('summary', $post->summary) }}</textarea>
                            @error('summary')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="content" class="form-label fw-bold">Nội dung chi tiết <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('content') is-invalid @enderror" id="content" name="content" rows="12" required>{{ old('content', $post->content) }}</textarea>
                            @error('content')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h6 class="m-0 fw-bold text-primary">Trạng thái & Kiểm duyệt</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="status" class="form-label fw-bold">Trạng thái bài viết</label>
                            <select class="form-select @error('status') is-invalid @enderror" id="status" name="status">
                                <option value="pending" {{ old('status', $post->status) === 'pending' ? 'selected' : '' }}>
                                    Chờ duyệt 
                                </option>
                                <option value="published" {{ old('status', $post->status) === 'published' ? 'selected' : '' }}>
                                    Xuất bản 
                                </option>
                                <option value="rejected" {{ old('status', $post->status) === 'rejected' ? 'selected' : '' }}>
                                    Từ chối 
                                </option>
                            </select>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="rejected_reason" class="form-label fw-bold text-danger">Lý do từ chối (nếu có)</label>
                            <textarea class="form-control" id="rejected_reason" name="rejected_reason" rows="2" placeholder="Nhập lý do không duyệt bài...">{{ old('rejected_reason', $post->rejected_reason) }}</textarea>
                        </div>

                        <hr>

                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1" {{ old('is_featured', $post->is_featured) ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold" for="is_featured">
                                 Tin nổi bật
                            </label>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="is_breaking" name="is_breaking" value="1" {{ old('is_breaking', $post->is_breaking) ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold" for="is_breaking">
                               Tin nóng 
                            </label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Cập nhật bài viết
                            </button>
                            <a href="{{ route('admin.posts.index') }}" class="btn btn-outline-secondary">
                                Hủy bỏ
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h6 class="m-0 fw-bold text-primary">Phân loại & Ảnh đại diện</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="category_id" class="form-label fw-bold">Danh mục <span class="text-danger">*</span></label>
                            <select class="form-select @error('category_id') is-invalid @enderror" id="category_id" name="category_id" required>
                                <option value="">-- Chọn danh mục --</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id', $post->category_id) == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="thumbnail" class="form-label fw-bold">Ảnh đại diện (Thumbnail)</label>
                            @if ($post->image_url)
                                <div class="mb-2">
                                    <img src="{{ Str::startsWith($post->image_url, 'http') ? $post->image_url : asset($post->image_url) }}" alt="Thumbnail" class="img-thumbnail w-100" style="max-height: 180px; object-fit: cover;">
                                </div>
                            @endif
                            <input class="form-control @error('thumbnail') is-invalid @enderror" type="file" id="thumbnail" name="thumbnail" accept="image/*">
                            <small class="text-muted d-block mt-1">Để trống nếu không muốn thay đổi ảnh.</small>
                            @error('thumbnail')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if ($post->rss_source || $post->original_link)
                            <hr>
                            <div class="small text-muted">
                                @if ($post->rss_source)
                                    <div class="mb-1"><strong>Nguồn tin:</strong> {{ $post->rss_source }}</div>
                                @endif
                                @if ($post->original_link)
                                    <div class="text-truncate">
                                        <strong>Link bài gốc:</strong>
                                        <a href="{{ $post->original_link }}" target="_blank" rel="noopener noreferrer">
                                            Mở link gốc <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
<script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const contentEditor = document.querySelector('#content');
        if (contentEditor) {
            ClassicEditor
                .create(contentEditor, {
                    toolbar: [
                        'heading', '|',
                        'bold', 'italic', 'link',
                        'bulletedList', 'numberedList', 'blockQuote', '|',
                        'undo', 'redo'
                    ]
                })
                .catch(error => {
                    console.error(error);
                });
        }
    });
</script>
@endsection