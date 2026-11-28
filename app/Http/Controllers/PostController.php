<?php

namespace App\Http\Controllers;

use App\Enums\PostType;
use App\Models\Post;
use App\Routing\LocalizedRoutes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * News, Events und Jobs – der Typ kommt über Route-Defaults.
 */
class PostController extends Controller
{
    public function index(Request $request): View
    {
        $type = PostType::from((string) $request->route('type'));

        if ($type === PostType::Event) {
            return view('posts.events', [
                'type' => $type,
                'upcoming' => Post::ofType($type)->visible()->visibleIn()->whereDate('published_on', '>=', today())->orderBy('published_on')->orderBy('id')->get(),
                'past' => Post::ofType($type)->visible()->visibleIn()->whereDate('published_on', '<', today())->latestFirst()->limit(6)->get(),
            ]);
        }

        $query = Post::ofType($type)->visible()->visibleIn()->latestFirst();

        return view('posts.index', [
            'type' => $type,
            'posts' => $type === PostType::News ? $query->paginate(9) : $query->get(),
        ]);
    }

    public function show(Request $request): View
    {
        $type = PostType::from((string) $request->route('type'));

        $post = Post::ofType($type)->where('slug', (string) $request->route('slug'))->firstOrFail();
        abort_unless($post->isVisible() || Gate::allows('manage-content'), 404);
        abort_unless($post->isVisibleIn(app()->getLocale()), 404);
        LocalizedRoutes::restrictTo($post->visibleLocales());

        return view('posts.show', ['type' => $type, 'post' => $post]);
    }
}
