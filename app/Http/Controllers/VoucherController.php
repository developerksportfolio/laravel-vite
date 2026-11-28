<?php

namespace App\Http\Controllers;

use App\Actions\Vouchers\OrderVoucher;
use App\Models\User;
use App\Models\VoucherTemplate;
use App\Routing\LocalizedRoutes;
use App\Support\TranslatedQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(): View
    {
        return view('vouchers.index', [
            'templates' => VoucherTemplate::published()->visibleIn()->orderBy('sort_order')->tap(fn ($q) => TranslatedQuery::orderBy($q, 'title'))->get(),
        ]);
    }

    public function show(VoucherTemplate $template): View
    {
        $this->ensureVisible($template);

        return view('vouchers.show', ['template' => $template]);
    }

    public function store(Request $request, VoucherTemplate $template, OrderVoucher $order): RedirectResponse
    {
        abort_unless($template->is_published && $template->isVisibleIn(app()->getLocale()), 404);

        $data = $request->validate([
            'value_cents' => ['required', 'integer', Rule::in($template->values)],
            'recipient_name' => ['nullable', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:500'],
            'terms' => ['accepted'],
        ], ['terms.accepted' => __('messages.voucher_terms')], ['value_cents' => __('messages.attributes.value_cents'), 'recipient_name' => __('messages.attributes.name'), 'message' => __('messages.attributes.message')]);

        /** @var User $user */
        $user = $request->user();
        $voucher = $order->handle($template, $user, [
            'value_cents' => (int) $data['value_cents'],
            'recipient_name' => $data['recipient_name'] ?? null,
            'message' => $data['message'] ?? null,
        ]);

        return redirect()->route('account.vouchers.index')
            ->with('status', __('messages.voucher_requested', ['reference' => $voucher->reference()]));
    }

    private function ensureVisible(VoucherTemplate $template): void
    {
        abort_unless($template->is_published || Gate::allows('manage-content'), 404);
        // Ausgeblendet heißt nur: in dieser Sprache nicht anzeigen/kaufen – gekaufte Gutscheine bleiben unberührt.
        abort_unless($template->isVisibleIn(app()->getLocale()), 404);
        LocalizedRoutes::restrictTo($template->visibleLocales());
    }
}
