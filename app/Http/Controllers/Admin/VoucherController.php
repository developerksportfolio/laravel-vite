<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Vouchers\ActivateVoucher;
use App\Actions\Vouchers\IssueVoucher;
use App\Enums\VoucherStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;
use App\Rules\EuroAmount;
use App\Support\Like;
use App\Support\Money;
use App\Support\Settings;
use App\Support\TranslatedQuery;
use App\Support\VoucherCode;
use App\Support\VoucherPdf;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim($request->string('q')->toString());
        $status = VoucherStatus::tryFrom($request->string('status')->toString());

        $vouchers = Voucher::query()->with('template')
            ->when($status, fn (Builder $query) => $query->where('status', $status?->value))
            ->when($q !== '', function (Builder $query) use ($q) {
                $like = Like::contains($q);
                $query->where(function (Builder $w) use ($q, $like) {
                    $w->where('code', VoucherCode::normalize($q))
                        ->orWhere('buyer_name', 'like', $like)->orWhere('buyer_email', 'like', $like)->orWhere('recipient_name', 'like', $like);
                    if (preg_match('/^G-(\d+)$/i', $q, $m)) {
                        $w->orWhere('id', (int) $m[1]);
                    }
                });
            })
            ->latest()->latest('id')->paginate(20)->withQueryString();

        return view('admin.vouchers.index', ['vouchers' => $vouchers, 'q' => $q, 'status' => $status, 'statuses' => VoucherStatus::cases()]);
    }

    public function show(Voucher $voucher, Settings $settings): View
    {
        $voucher->load(['template', 'buyer', 'redemptions.booking.participant', 'redemptions.booking.courseDate.course']);

        return view('admin.vouchers.show', ['voucher' => $voucher, 'methods' => $settings->paymentMethods()]);
    }

    public function create(Settings $settings): View
    {
        return view('admin.vouchers.form', [
            'templates' => VoucherTemplate::query()->tap(fn ($q) => TranslatedQuery::orderBy($q, 'title'))->pluck('title', 'id')->all(),
            'methods' => $settings->paymentMethods(),
        ]);
    }

    public function store(Request $request, Settings $settings, IssueVoucher $issue): RedirectResponse
    {
        $data = $request->validate([
            'voucher_template_id' => ['nullable', 'integer', 'exists:voucher_templates,id'],
            'value' => ['required', new EuroAmount, function (string $attribute, mixed $value, Closure $fail) {
                if (Money::parse(is_scalar($value) ? (string) $value : null) === 0) {
                    $fail(__('admin.vouchers.value_positive'));
                }
            }],
            'buyer_name' => ['required', 'string', 'max:255'],
            'buyer_email' => ['nullable', 'email', 'max:255'],
            'recipient_name' => ['nullable', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', 'string', Rule::in($settings->paymentMethods())],
        ], [], [
            'value' => __('admin.vouchers.value'), 'buyer_name' => __('admin.vouchers.buyer'), 'buyer_email' => __('admin.vouchers.attributes.email'),
            'recipient_name' => __('admin.vouchers.recipient'), 'payment_method' => __('admin.vouchers.attributes.payment_method'),
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $voucher = $issue->handle([
            'voucher_template_id' => isset($data['voucher_template_id']) ? (int) $data['voucher_template_id'] : null,
            'value_cents' => (int) Money::parse((string) $data['value']),
            'buyer_name' => $data['buyer_name'],
            'buyer_email' => $data['buyer_email'] ?? null,
            'recipient_name' => $data['recipient_name'] ?? null,
            'message' => $data['message'] ?? null,
            'payment_method' => $data['payment_method'] ?? null,
        ], $admin);

        return redirect()->route('admin.vouchers.show', $voucher)->with('status', __('admin.vouchers.issued', ['code' => $voucher->code]));
    }

    public function activate(Request $request, Voucher $voucher, Settings $settings, ActivateVoucher $activate): RedirectResponse
    {
        $data = $request->validate(['payment_method' => ['required', 'string', Rule::in($settings->paymentMethods())]], [], ['payment_method' => __('admin.vouchers.attributes.payment_method')]);

        /** @var User $admin */
        $admin = $request->user();
        $voucher = $activate->handle($voucher, $data['payment_method'], $admin);

        return redirect()->route('admin.vouchers.show', $voucher)->with('status', __('admin.vouchers.activated_sent', ['code' => $voucher->code]));
    }

    public function cancel(Voucher $voucher): RedirectResponse
    {
        DB::transaction(function () use ($voucher) {
            $locked = Voucher::lockForUpdate()->findOrFail($voucher->id);
            if ($locked->redemptions()->exists()) {
                throw ValidationException::withMessages(['status' => __('admin.vouchers.already_redeemed')]);
            }
            if (! in_array($locked->status, [VoucherStatus::Requested, VoucherStatus::Active], true)) {
                throw ValidationException::withMessages(['status' => __('admin.vouchers.cannot_cancel')]);
            }
            $locked->status = VoucherStatus::Cancelled;
            $locked->cancelled_at = now();
            $locked->save();
        });

        return redirect()->route('admin.vouchers.show', $voucher)->with('status', __('admin.vouchers.cancelled'));
    }

    public function pdf(Voucher $voucher): Response
    {
        abort_unless($voucher->code !== null, 404);

        return response(VoucherPdf::render($voucher), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.VoucherPdf::filename($voucher).'"',
        ]);
    }
}
