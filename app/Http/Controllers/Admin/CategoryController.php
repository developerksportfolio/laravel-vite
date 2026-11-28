<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Models\Sport;
use App\Support\ImageUpload;
use App\Support\TranslatedQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'roots' => Category::roots()->withCount('courses')
                ->with(['sport', 'children' => fn ($q) => $q->withCount('courses')])->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', $this->formData(new Category));
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = new Category;
        $this->fill($category, $request);
        $category->save();

        return redirect()->route('admin.categories.index')->with('status', __('common.saved'));
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', $this->formData($category));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        if ($request->filled('parent_id') && $category->children()->exists()) {
            return back()->withInput()->withErrors(['parent_id' => __('admin.categories.error_has_children')]);
        }
        $this->fill($category, $request);
        $category->save();

        return redirect()->route('admin.categories.index')->with('status', __('common.saved'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->children()->exists()) {
            return back()->withErrors(['category' => __('admin.categories.error_move_children')]);
        }
        ImageUpload::delete($category->image_path);
        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', __('common.deleted'));
    }

    private function fill(Category $category, CategoryRequest $request): void
    {
        $category->fill(['sort_order' => (int) $request->input('sort_order'), ...$request->safe()->except(['image', 'image_remove', 'sort_order'])]);
        $category->image_path = ImageUpload::replace($category->image_path, $request->file('image'), $request->boolean('image_remove'), 'kategorien');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Category $category): array
    {
        return [
            'category' => $category,
            'parents' => Category::roots()->whereKeyNot($category->id ?? 0)->pluck('name', 'id')->all(),
            'sports' => Sport::query()->orderBy('sort_order')->tap(fn ($q) => TranslatedQuery::orderBy($q, 'name'))->pluck('name', 'id')->all(),
        ];
    }
}
