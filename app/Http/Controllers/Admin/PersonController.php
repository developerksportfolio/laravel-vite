<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Account\DeleteAccount;
use App\Actions\Admin\CreateCustomer;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PersonRequest;
use App\Models\Booking;
use App\Models\User;
use App\Support\Like;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PersonController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim($request->string('q')->toString());
        $role = Role::tryFrom($request->string('rolle')->toString());

        $users = User::query()
            ->when($q !== '', fn (Builder $query) => $query->where(fn (Builder $w) => $w
                ->where('name', 'like', Like::contains($q))->orWhere('email', 'like', Like::contains($q))))
            ->when($role, fn (Builder $query) => $query->where('role', $role?->value))
            ->withCount(['participants', 'bookings'])
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('admin.persons.index', ['users' => $users, 'q' => $q, 'role' => $role, 'roles' => Role::cases()]);
    }

    public function show(User $user): View
    {
        $user->load('participants');
        $bookings = Booking::query()
            ->whereIn('participant_id', $user->participants->pluck('id'))
            ->with(['participant', 'courseDate.course', 'payments'])
            ->latest()->get();

        return view('admin.persons.show', ['user' => $user, 'bookings' => $bookings, 'roles' => Role::cases()]);
    }

    public function create(Request $request): View
    {
        return view('admin.persons.form', ['user' => new User(['email' => $request->string('email')->toString()])]);
    }

    public function store(PersonRequest $request, CreateCustomer $create): RedirectResponse
    {
        /** @var array{name: string, email: string, phone?: ?string, street?: ?string, zip_code?: ?string, city?: ?string} $data */
        $data = $request->validated();
        $user = $create->handle($data);

        return redirect()->route('admin.persons.show', $user)
            ->with('status', __('admin.persons.created'));
    }

    public function edit(User $user): View
    {
        $this->authorizeContactEdit($user);

        return view('admin.persons.form', ['user' => $user]);
    }

    public function update(PersonRequest $request, User $user): RedirectResponse
    {
        $this->authorizeContactEdit($user);

        $user->update($request->validated());

        return redirect()->route('admin.persons.show', $user)->with('status', __('common.saved'));
    }

    public function anonymize(Request $request, User $user, DeleteAccount $delete): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => __('admin.persons.cannot_anonymize_self')]);
        }
        if (! $user->hasRole(Role::Kunde, Role::Trainer)) {
            return back()->withErrors(['user' => __('admin.persons.change_role_first')]);
        }

        $result = $delete->handle($user, $request->user());

        return $result === 'deleted'
            ? redirect()->route('admin.persons.index')->with('status', __('admin.persons.deleted_no_bookings'))
            : redirect()->route('admin.persons.show', $user)->with('status', __('admin.persons.anonymized_done'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::enum(Role::class)]]);

        if ($user->is($request->user())) {
            return back()->withErrors(['role' => __('admin.persons.cannot_change_own_role')]);
        }

        $user->role = Role::from($data['role']);
        $user->save();

        return redirect()->route('admin.persons.show', $user)->with('status', __('admin.persons.role_changed', ['role' => $user->role->label()]));
    }

    /**
     * Team-Konten (Admin, Mitarbeiter, Trainer) dürfen nur Admins bearbeiten –
     * sonst könnte die E-Mail eines Admins umgebogen und das Konto übernommen werden.
     */
    private function authorizeContactEdit(User $user): void
    {
        abort_unless($user->role === Role::Kunde || Gate::allows('manage-system'), 403);
    }
}
