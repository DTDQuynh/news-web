@props(['post', 'featured' => false, 'primary' => false])

@if ($featured)
    <article @class([
        'news-home__featured',
        'news-home__featured--primary' => $primary,
    ])>
        <div class="news-home__media">
            <a
                href="{{ route('posts.show', ['post' => $post->slug]) }}"
                class="news-home__feature-link"
                aria-label="Đọc bài: {{ $post->title }}"
            >
                @if ($post->image_url)
                    <img
                        src="{{ $post->image_url }}"
                        alt="{{ $post->title }}"
                        class="news-home__image"
                        @if ($primary) fetchpriority="high" @endif
                    >
                @else
                    <div class="news-home__placeholder">
                        <span class="news-home__placeholder-label">
                            {{ $post->category->name }}
                        </span>
                    </div>
                @endif
            </a>
        </div>

        <div class="news-home__feature-copy">
            <span class="news-home__category">
                {{ $post->category->name }}
            </span>

            <div class="news-home__badges my-1 ">
                @if (!empty($post->is_breaking))
                    <span class="news-home__badge news-home__badge--breaking">
                        <i class="fa-solid fa-fire me-1"></i> Tin nóng
                     </span>
                @endif

                @if (!empty($post->is_featured))
                    <span class="news-home__badge news-home__badge--featured">
                        <i class="fa-solid fa-star me-1"></i> Tin nổi bật
                    </span>
                @endif
            </div>
            <h2 class="news-home__feature-title">
                <a
                    href="{{ route('posts.show', ['post' => $post->slug]) }}"
                    class="news-home__article-link"
                >
                    {{ $post->title }}
                </a>
            </h2>

            @if ($post->summary)
                <p class="news-home__feature-summary">
                    {{ $post->summary }}
                </p>
            @endif

            @if ($post->published_at)
                <time class="news-home__feature-date">
                    {{ $post->published_at->format('d/m/Y') }}
                </time>
            @endif
        </div>
    </article>
@else
    <article class="news-home__story">
        <span class="news-home__category">
            {{ $post->category->name }}
        </span>

        <div class="news-home__badges my-1">
            @if ($post->is_breaking)
                <span class="badge bg-danger text-white me-1">
                    <i class="fa-solid fa-fire me-1"></i> Tin nóng
                </span>
            @endif

            @if ($post->is_featured)
                <span class="badge bg-warning text-dark me-1">
                    <i class="fa-solid fa-star me-1"></i> Tin nổi bật
                </span>
            @endif
        </div>
        <h3 class="news-home__story-title">
            <a
                href="{{ route('posts.show', ['post' => $post->slug]) }}"
                class="news-home__article-link"
            >
                {{ $post->title }}
            </a>
        </h3>

        @if ($post->summary)
            <p class="news-home__story-summary">
                {{ $post->summary }}
            </p>
        @endif

        @if ($post->published_at)
            <time class="news-home__story-date">
                {{ $post->published_at->format('d/m/Y') }}
            </time>
        @endif
    </article>
@endif
<style>
    /* Cấu hình khung chứa nhãn */
    .news-home__badges {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 8px;
    }

    /* Kiểu dáng chung của nhãn nổi bật */
    .news-home__badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        font-size: 0.75rem;
        font-weight: 700;
        line-height: 1;
        border-radius: 4px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    /* 🔥 Tin nóng: Nền đỏ cam tươi, chữ trắng */
    .news-home__badge--breaking {
        background-color: #d90429;
        color: #ffffff !important;
    }

    /* ⭐ Tin nổi bật: Nền đỏ đậm nổi bật, chữ trắng */
    .news-home__badge--featured {
        background-color: #e63946;
        color: #ffffff !important;
    }
</style>