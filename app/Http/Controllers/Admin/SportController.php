<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SportRequest;
use App\Models\Sport;
use App\Support\Like;
use App\Support\TranslatedQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SportController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        return view('admin.sports.index', [
            'items' => Sport::query()->when($q !== '', fn ($query) => TranslatedQuery::whereLike($query, 'name', Like::contains($q), 'and'))
                ->orderBy('sort_order')->tap(fn ($q) => TranslatedQuery::orderBy($q, 'name'))->paginate(20)->withQueryString(),
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.sports.form', ['sport' => new Sport]);
    }

    public function store(SportRequest $request): RedirectResponse
    {
        Sport::create(['sort_order' => 0, ...array_filter($request->validated(), fn ($v) => $v !== null)]);

        return redirect()->route('admin.sports.index')->with('status', __('common.saved'));
    }

    public function edit(Sport $sport): View
    {
        return view('admin.sports.form', ['sport' => $sport]);
    }

    public function update(SportRequest $request, Sport $sport): RedirectResponse
    {
        $sport->update(['sort_order' => (int) $request->input('sort_order'), 'name' => $request->validated('name')]);

        return redirect()->route('admin.sports.index')->with('status', __('common.saved'));
    }

    public function destroy(Sport $sport): RedirectResponse
    {
        $sport->delete();

        return redirect()->route('admin.sports.index')->with('status', __('common.deleted'));
    }
}
