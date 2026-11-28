<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrainerRequest;
use App\Models\Trainer;
use App\Models\User;
use App\Support\Like;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrainerController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        return view('admin.trainers.index', [
            'items' => Trainer::query()->with('user')->withCount('courseDates')
                ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('first_name', 'like', Like::contains($q))->orWhere('last_name', 'like', Like::contains($q))))
                ->orderBy('last_name')->orderBy('first_name')->paginate(20)->withQueryString(),
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.trainers.form', $this->formData(new Trainer));
    }

    public function store(TrainerRequest $request): RedirectResponse
    {
        $trainer = new Trainer($request->masterData());
        $request->applyPayroll($trainer);
        $trainer->save();

        return redirect()->route('admin.trainers.index')->with('status', __('common.saved'));
    }

    public function edit(Trainer $trainer): View
    {
        return view('admin.trainers.form', $this->formData($trainer));
    }

    public function update(TrainerRequest $request, Trainer $trainer): RedirectResponse
    {
        $trainer->fill($request->masterData());
        $request->applyPayroll($trainer);
        $trainer->save();

        return redirect()->route('admin.trainers.index')->with('status', __('common.saved'));
    }

    public function destroy(Trainer $trainer): RedirectResponse
    {
        if ($trainer->billings()->exists() || $trainer->payouts()->exists()) {
            return back()->withErrors(['trainer' => __('admin.trainers.error_has_billing')]);
        }
        if ($trainer->courseDates()->exists()) {
            return back()->withErrors(['trainer' => __('admin.trainers.error_in_use')]);
        }
        $trainer->delete();

        return redirect()->route('admin.trainers.index')->with('status', __('common.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Trainer $trainer): array
    {
        return [
            'trainer' => $trainer,
            'accounts' => User::query()->where('role', Role::Trainer->value)->orderBy('name')
                ->get()->mapWithKeys(fn (User $u) => [$u->id => "{$u->name} ({$u->email})"])->all(),
        ];
    }
}
