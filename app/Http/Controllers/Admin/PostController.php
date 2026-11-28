<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PostRequest;
use App\Models\Post;
use App\Support\ImageUpload;
use App\Support\Like;
use App\Support\TranslatedQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(Request $request): View
    {
        $type = PostType::tryFrom((string) $request->query('typ'));
        $q = trim((string) $request->query('q'));

        $posts = Post::query()
            ->when($type, fn ($query) => $query->ofType($type))
            ->when($q !== '', fn ($query) => TranslatedQuery::whereLike($query, 'title', Like::contains($q), 'and'))
            ->latestFirst()
            ->paginate(20)
            ->withQueryString();

        return view('admin.posts.index', ['posts' => $posts, 'type' => $type, 'q' => $q]);
    }

    public function create(Request $request): View
    {
        $post = new Post(['type' => PostType::tryFrom((string) $request->query('typ')) ?? PostType::News, 'published_on' => today(), 'is_published' => true]);

        return view('admin.posts.form', ['post' => $post]);
    }

    public function store(PostRequest $request): RedirectResponse
    {
        $post = new Post;
        $this->fill($post, $request);
        $post->save();

        return redirect()->route('admin.posts.index')->with('status', __('common.saved'));
    }

    public function edit(Post $post): View
    {
        return view('admin.posts.form', ['post' => $post]);
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        $this->fill($post, $request);
        $post->save();

        return redirect()->route('admin.posts.index')->with('status', __('common.saved'));
    }

    public function destroy(Post $post): RedirectResponse
    {
        ImageUpload::delete($post->image_path);
        $post->delete();

        return redirect()->route('admin.posts.index')->with('status', __('common.deleted'));
    }

    private function fill(Post $post, PostRequest $request): void
    {
        $post->fill($request->safe()->except(['image', 'image_remove']));

        $post->image_path = ImageUpload::replace($post->image_path, $request->file('image'), $request->boolean('image_remove'), 'beitraege');
    }
}
