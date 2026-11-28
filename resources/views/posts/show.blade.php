@php
    $index = ['news' => 'news.index', 'event' => 'events.index', 'job' => 'jobs.index'][$type->value];
    $label = ['news' => __('public.nav.news'), 'event' => __('public.nav.events'), 'job' => __('public.footer.jobs')][$type->value];
@endphp
<x-layouts.public :title="$post->title" :description="\Illuminate\Support\Str::limit(trim(strip_tags((string) $post->body)), 155)">
    <x-admin.draft-banner :published="$post->is_published" :publish-at="$post->publish_at" />
    <x-page-header :title="$post->title" :trail="[[$label, route($index)]]">
        <div class="small hero-lead mb-2"><i class="bi bi-calendar3 me-1"></i>{{ $post->published_on->isoFormat(__('formats.date')) }}</div>
    </x-page-header>
    {{-- Wie Kurs- und Gutscheinseite: Bild links, Text rechts; ohne Bild eine schmale Textspalte. --}}
    <div class="container py-4" @unless ($post->image_path) style="max-width: 48rem;" @endunless>
        <div class="row g-5">
            @if ($post->image_path)
                <div class="col-lg-6">
                    <x-image :path="$post->image_path" :alt="$post->title" class="rounded-3" />
                </div>
            @endif
            <div @class(['col-lg-6' => $post->image_path, 'col-12' => ! $post->image_path])>
                <div class="content mb-4">{!! $post->body !!}</div>
                <a href="{{ route($index) }}" class="btn btn-outline-primary">← {{ __('public.posts.back_to', ['label' => $label]) }}</a>
            </div>
        </div>
    </div>
</x-layouts.public>
