<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BillingStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\DashboardStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardStats $stats): View
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role === Role::Trainer) {
            $trainer = $user->trainer;
            if (! $trainer) {
                return view('trainer.unlinked');
            }

            return view('admin.dashboard-trainer', [
                'trainer' => $trainer,
                'dates' => $trainer->courseDates()->with(['course', 'location'])->whereDate('starts_on', '>=', today())
                    ->orderBy('starts_on')->orderBy('time_from')->limit(5)->get(),
                'balance' => $trainer->balanceCents(),
                'drafts' => $trainer->billings()->where('status', BillingStatus::Draft->value)->count(),
            ]);
        }

        return view('admin.dashboard', ['user' => $user, 'stats' => $stats]);
    }
}
