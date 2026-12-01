@extends('layouts.admin')

@section('title', 'Chỉnh sửa nguồn tin RSS: ' . $rssSource->name)
@section('heading', 'Chỉnh sửa nguồn tin RSS')

@section('content')
<div class="row">
    <div class="col-lg-10 col-xl-8 mx-auto">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-0">
                <div class="d-flex align-items-center justify-content-between">
                    <h5 class="card-title fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-pen-to-square me-2 text-primary"></i>Thông tin cấu hình nguồn tin
                    </h5>
                    <a href="{{ route('admin.rss-sources.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Quay lại danh sách
                    </a>
                </div>
            </div>

            <div class="card-body p-4 border-top">
                <form action="{{ route('admin.rss-sources.update', $rssSource) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tên nguồn báo <span class="text-danger">*</span></label>
                            <input type="text"
                                   name="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name', $rssSource->name) }}"
                                   placeholder="VnExpress, Tuổi Trẻ..."
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Slug nguồn tin</label>
                            <input type="text"
                                   name="slug"
                                   class="form-control @error('slug') is-invalid @enderror"
                                   value="{{ old('slug', $rssSource->slug) }}"
                                   placeholder="vnexpress-thoi-su (Để trống tự sinh)">
                            @error('slug')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">URL RSS Feed <span class="text-danger">*</span></label>
                        <input type="url"
                               name="url"
                               class="form-control @error('url') is-invalid @enderror"
                               value="{{ old('url', $rssSource->url) }}"
                               placeholder="https://vnexpress.net/rss/thoi-su.rss"
                               required>
                        @error('url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Logo URL</label>
                        <input type="url"
                               name="logo_url"
                               class="form-control @error('logo_url') is-invalid @enderror"
                               value="{{ old('logo_url', $rssSource->logo_url) }}"
                               placeholder="https://example.com/logo.png">
                        @error('logo_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Chuyên mục mặc định <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                                <option value="">-- Chọn danh mục --</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('category_id', $rssSource->category_id) == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Chế độ xuất bản <span class="text-danger">*</span></label>
                            <select name="publish_mode" class="form-select @error('publish_mode') is-invalid @enderror" required>
                                <option value="auto" {{ old('publish_mode', $rssSource->publish_mode) === 'auto' ? 'selected' : '' }}>
                                    Tự động đăng bài
                                </option>
                                <option value="pending" {{ old('publish_mode', $rssSource->publish_mode) === 'pending' ? 'selected' : '' }}>
                                    Chờ kiểm duyệt
                                </option>
                            </select>
                            @error('publish_mode')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <h6 class="fw-bold mt-4 mb-3 text-primary border-bottom pb-2">
                        <i class="fa-solid fa-code me-1"></i> Cấu hình CSS Selectors
                    </h6>

                    <div class="row mb-2">
                        <div class="col-md-6 mb-2">
                            <label class="form-label small font-monospace">Title Selector</label>
                            <input type="text"
                                   name="title_selector"
                                   class="form-control form-control-sm"
                                   value="{{ old('title_selector', $rssSource->title_selector) }}"
                                   placeholder="h1.title-detail">
                        </div>

                        <div class="col-md-6 mb-2">
                            <label class="form-label small font-monospace">Summary Selector</label>
                            <input type="text"
                                   name="summary_selector"
                                   class="form-control form-control-sm"
                                   value="{{ old('summary_selector', $rssSource->summary_selector) }}"
                                   placeholder="p.description, .sapo">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-6 mb-2">
                            <label class="form-label small font-monospace">Content Selector</label>
                            <input type="text"
                                   name="content_selector"
                                   class="form-control form-control-sm"
                                   value="{{ old('content_selector', $rssSource->content_selector) }}"
                                   placeholder="article.fck_detail">
                        </div>

                        <div class="col-md-6 mb-2">
                            <label class="form-label small font-monospace">Image Selector</label>
                            <input type="text"
                                   name="image_selector"
                                   class="form-control form-control-sm"
                                   value="{{ old('image_selector', $rssSource->image_selector) }}"
                                   placeholder="img.thumb">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small font-monospace">Strip Selectors</label>
                        <input type="text"
                               name="strip_selectors"
                               class="form-control form-control-sm"
                               value="{{ old('strip_selectors', $rssSource->strip_selectors) }}"
                               placeholder="Phân cách bằng dấu phẩy: .banner, .box-relative, .social-share">
                    </div>

                    <div class="form-check my-4">
                        <input class="form-check-input"
                               type="checkbox"
                               name="is_active"
                               value="1"
                               id="activeCheck"
                               {{ old('is_active', $rssSource->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="activeCheck">Kích hoạt nguồn tin này</label>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                        <a href="{{ route('admin.rss-sources.index') }}" class="btn btn-outline-secondary px-4">Hủy bỏ</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Cập nhật nguồn tin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection