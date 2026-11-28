@php
    $titles = [
        'news' => [__('public.nav.news'), __('public.posts.news_subtitle'), __('public.posts.news_none'), __('public.posts.news_heading')],
        'job' => [__('public.footer.jobs'), __('public.posts.jobs_subtitle'), __('public.posts.jobs_none'), __('public.posts.jobs_heading')],
    ][$type->value];
@endphp
<x-layouts.public :title="$titles[0]">
    <x-page-header :title="$titles[0]" :subtitle="$titles[1]" />
    <div class="container py-4">
        @if ($posts->isEmpty())
            <x-empty-state icon="newspaper" :text="$titles[2]" />
        @else
            <h2 class="h4 mb-3">{{ $titles[3] }}</h2>
            <div class="row g-4">
                @foreach ($posts as $post)
                    <div class="col-sm-6 col-lg-4"><x-post-card :post="$post" /></div>
                @endforeach
            </div>
            @if ($posts instanceof \Illuminate\Contracts\Pagination\Paginator)
                <div class="mt-4">{{ $posts->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.public>
