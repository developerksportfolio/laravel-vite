<x-layouts.public :title="$page->title" :description="\Illuminate\Support\Str::limit(trim(strip_tags((string) $page->body)), 155)">
    <x-admin.draft-banner :published="$page->is_published" />
    <x-page-header :title="$page->title" />
    {{-- Wie die anderen Detailseiten: Bild links, Text rechts; ohne Bild eine schmale Textspalte. --}}
    @if ($page->image_path)
        <div class="container py-4">
            <div class="row g-5">
                <div class="col-lg-6"><x-image :path="$page->image_path" :alt="$page->title" class="rounded-3" /></div>
                <div class="col-lg-6"><div class="content">{!! $page->body !!}</div></div>
            </div>
        </div>
    @else
        <div class="container py-4" style="max-width: 48rem;">
            <div class="content">{!! $page->body !!}</div>
        </div>
    @endif
</x-layouts.public>
