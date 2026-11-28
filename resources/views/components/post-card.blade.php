@props(['post'])
@php
    $route = match ($post->type) {
        \App\Enums\PostType::News => 'news.show',
        \App\Enums\PostType::Event => 'events.show',
        \App\Enums\PostType::Job => 'jobs.show',
    };
    $url = \App\Routing\LocalizedRoutes::has($route) ? route($route, $post->slug) : null;
    $excerpt = \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags((string) $post->body))), 140);
@endphp
<article class="card h-100 border-0 shadow-sm overflow-hidden">
    <x-image :path="$post->image_path" :alt="$post->title" class="card-img-top" />
    <div class="card-body">
        <div class="small text-body-secondary mb-1">
            <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>{{ $post->published_on->isoFormat(__('formats.date')) }}
        </div>
        <h3 class="h5 card-title">
            @if ($url)
                <a href="{{ $url }}" class="stretched-link text-body">{{ $post->title }}</a>
            @else
                {{ $post->title }}
            @endif
        </h3>
        @if ($excerpt)
            <p class="card-text small text-body-secondary mb-0">{{ $excerpt }}</p>
        @endif
    </div>
</article>
