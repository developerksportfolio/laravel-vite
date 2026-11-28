<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LocationRequest;
use App\Models\Location;
use App\Support\Like;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        return view('admin.locations.index', [
            'items' => Location::query()
                ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', Like::contains($q))->orWhere('city', 'like', Like::contains($q))))
                ->withCount('courseDates')->orderBy('name')->paginate(20)->withQueryString(),
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.locations.form', ['location' => new Location]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        Location::create($request->validated());

        return redirect()->route('admin.locations.index')->with('status', __('common.saved'));
    }

    public function edit(Location $location): View
    {
        return view('admin.locations.form', ['location' => $location]);
    }

    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->validated());

        return redirect()->route('admin.locations.index')->with('status', __('common.saved'));
    }

    public function destroy(Location $location): RedirectResponse
    {
        if ($location->courseDates()->exists()) {
            return back()->withErrors(['location' => __('admin.locations.error_in_use')]);
        }
        $location->delete();

        return redirect()->route('admin.locations.index')->with('status', __('common.deleted'));
    }
}
