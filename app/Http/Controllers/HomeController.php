<?php

namespace App\Http\Controllers;

use App\Enums\PostType;
use App\Models\Course;
use App\Models\Post;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'courses' => Course::listable()
                ->with(['category.parent', 'nextDate' => fn ($q) => $q->withBookingCounts()->with('location')])
                ->orderByNextDate()
                ->limit(6)
                ->get(),
            'news' => Post::ofType(PostType::News)->visible()->visibleIn()->latestFirst()->limit(3)->get(),
            'events' => Post::ofType(PostType::Event)->visible()->visibleIn()
                ->whereDate('published_on', '>=', today())
                ->orderBy('published_on')
                ->limit(3)
                ->get(),
        ]);
    }
}
