@extends('layouts.admin')

@section('title', 'Thêm Nguồn tin mới')
@section('heading', 'Thêm Nguồn tin mới')

@section('content')
<div class="row">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ route('admin.rss-sources.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên nguồn báo <span class="text-danger">*</span></label>
                        <input type="text"
                               name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               placeholder="VnExpress, Tuổi Trẻ..."
                               required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">URL RSS Feed <span class="text-danger">*</span></label>
                        <input type="url"
                               name="url"
                               class="form-control @error('url') is-invalid @enderror"
                               value="{{ old('url') }}"
                               placeholder="https://vnexpress.net/rss/thoi-su.rss"
                               required>
                        @error('url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Chuyên mục mặc định <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>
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
                                <option value="auto" @selected(old('publish_mode', 'auto') === 'auto')>Tự động đăng bài</option>
                                <option value="pending" @selected(old('publish_mode') === 'pending')>Chờ kiểm duyệt</option>
                            </select>
                            @error('publish_mode')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <h6 class="fw-bold mt-4 mb-3 text-primary">Cấu hình Bộ chọn dữ liệu (CSS Selectors)</h6>

                    <div class="mb-2">
                        <label class="form-label small">Selector Tiêu đề</label>
                        <input type="text"
                               name="title_selector"
                               class="form-control form-control-sm"
                               value="{{ old('title_selector') }}"
                               placeholder="h1.title-detail">
                    </div>

                    <div class="mb-2">
                        <label class="form-label small">Selector Mô tả ngắn (Sapo)</label>
                        <input type="text"
                               name="summary_selector"
                               class="form-control form-control-sm"
                               value="{{ old('summary_selector') }}"
                               placeholder="p.description">
                    </div>

                    <div class="mb-2">
                        <label class="form-label small">Selector Nội dung bài viết</label>
                        <input type="text"
                               name="content_selector"
                               class="form-control form-control-sm"
                               value="{{ old('content_selector') }}"
                               placeholder="article.fck_detail">
                    </div>

                    <div class="mb-2">
                        <label class="form-label small">Danh sách các khối rác cần loại bỏ (cách nhau dấu phẩy)</label>
                        <input type="text"
                               name="strip_selectors"
                               class="form-control form-control-sm"
                               value="{{ old('strip_selectors') }}"
                               placeholder=".banner, .box-relative, .social-share">
                    </div>

                    <div class="form-check my-3">
                        <input class="form-check-input"
                               type="checkbox"
                               name="is_active"
                               value="1"
                               id="activeCheck"
                               @checked(old('is_active', true))>
                        <label class="form-check-label" for="activeCheck">Kích hoạt nguồn tin này ngay</label>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Lưu nguồn tin
                    </button>
                    <a href="{{ route('admin.rss-sources.index') }}" class="btn btn-outline-secondary">Hủy</a>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm bg-white">
            <div class="card-body p-4">
                <h6 class="fw-bold text-success mb-3">
                    <i class="fa-solid fa-vial me-1"></i> Chạy thử (Test Crawl) bài viết
                </h6>
                <div class="mb-3">
                    <label class="form-label small">Nhập URL bài viết mẫu</label>
                    <input type="url"
                           id="test_url"
                           class="form-control form-control-sm"
                           placeholder="https://vnexpress.net/...">
                </div>
                <button type="button" id="btn_test_crawl" class="btn btn-sm btn-outline-success w-100 mb-3" onclick="runTestCrawl()">
                    <i class="fa-solid fa-play me-1"></i> Bóc tách thử
                </button>
                <div id="test_result" class="border rounded p-3 bg-light d-none">
                    <h6 class="fw-bold text-dark small" id="res_title"></h6>
                    <p class="text-muted small mb-2" id="res_summary"></p>
                    <div class="small text-secondary border-top pt-2" id="res_content"></div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function runTestCrawl() {
    const url = document.getElementById('test_url').value.trim();
    if (!url) {
        alert('Vui lòng nhập URL bài viết mẫu.');
        return;
    }

    const btn = document.getElementById('btn_test_crawl');
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Đang bóc tách...';

    fetch("{{ route('admin.rss-sources.test-crawl') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            test_url: url,
            title_selector: document.querySelector('[name="title_selector"]').value,
            summary_selector: document.querySelector('[name="summary_selector"]').value,
            content_selector: document.querySelector('[name="content_selector"]').value,
            strip_selectors: document.querySelector('[name="strip_selectors"]').value
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            document.getElementById('test_result').classList.remove('d-none');
            document.getElementById('res_title').innerText = data.data.title;
            document.getElementById('res_summary').innerText = data.data.summary;
            document.getElementById('res_content').innerText = data.data.content_preview;
        } else {
            alert('Lỗi: ' + data.message);
        }
    })
    .catch(() => alert('Đã có lỗi xảy ra khi kết nối máy chủ.'))
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    });
}
</script>
@endpush
@endsection