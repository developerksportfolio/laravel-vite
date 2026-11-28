<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VoucherTemplateRequest;
use App\Models\Course;
use App\Models\VoucherTemplate;
use App\Support\ImageUpload;
use App\Support\TranslatedQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VoucherTemplateController extends Controller
{
    public function index(): View
    {
        return view('admin.voucher-templates.index', [
            'templates' => VoucherTemplate::query()->withCount('vouchers')->orderBy('sort_order')->tap(fn ($q) => TranslatedQuery::orderBy($q, 'title'))->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.voucher-templates.form', $this->formData(new VoucherTemplate(['values' => [2500, 5000, 10000]])));
    }

    public function store(VoucherTemplateRequest $request): RedirectResponse
    {
        $template = new VoucherTemplate($request->toModel());
        $template->image_path = ImageUpload::replace(null, $request->file('image'), false, 'gutscheine');
        $template->save();

        return redirect()->route('admin.voucher-templates.index')->with('status', __('common.saved'));
    }

    public function edit(VoucherTemplate $voucherTemplate): View
    {
        return view('admin.voucher-templates.form', $this->formData($voucherTemplate));
    }

    public function update(VoucherTemplateRequest $request, VoucherTemplate $voucherTemplate): RedirectResponse
    {
        $voucherTemplate->fill($request->toModel());
        $voucherTemplate->image_path = ImageUpload::replace($voucherTemplate->image_path, $request->file('image'), $request->boolean('image_remove'), 'gutscheine');
        $voucherTemplate->save();

        return redirect()->route('admin.voucher-templates.index')->with('status', __('common.saved'));
    }

    public function destroy(VoucherTemplate $voucherTemplate): RedirectResponse
    {
        if ($voucherTemplate->vouchers()->exists()) {
            return back()->withErrors(['template' => __('admin.voucher_templates.error_used')]);
        }
        ImageUpload::delete($voucherTemplate->image_path);
        $voucherTemplate->delete();

        return redirect()->route('admin.voucher-templates.index')->with('status', __('common.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(VoucherTemplate $template): array
    {
        return [
            'template' => $template,
            'courses' => Course::query()->tap(fn ($q) => TranslatedQuery::orderBy($q, 'title'))->pluck('title', 'id')->all(),
            'valuesText' => collect($template->values ?? [])->map(fn (int $c) => number_format($c / 100, 2, ',', '.'))->join('; '),
        ];
    }
}
