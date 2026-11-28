<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Support\ImageUpload;
use App\Support\Money;
use App\Support\TranslatedRules;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class VoucherTemplateRequest extends FormRequest
{
    use NormalizesTranslations;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...TranslatedRules::locales(),
            ...TranslatedRules::for('title', ['required', 'string', 'max:150']),
            'values' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) {
                if (self::parseValues(is_string($value) ? $value : '') === null) {
                    $fail((string) __('admin.voucher_templates.values_invalid'));
                }
            }],
            ...TranslatedRules::for('description', ['nullable', 'string']),
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'is_published' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => ImageUpload::rules(),
            'image_remove' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...TranslatedRules::attributes('title', (string) __('admin.voucher_templates.title_label')), 'values' => (string) __('admin.voucher_templates.values'), ...TranslatedRules::attributes('description', (string) __('admin.voucher_templates.description')), 'course_id' => (string) __('admin.voucher_templates.course'), 'image' => (string) __('admin.voucher_templates.image')];
    }

    /**
     * „100, 25,50 ; 50“ → [2500, 5000, 10000]. Trennzeichen: Semikolon, Zeilenumbruch oder Komma+Leerzeichen.
     *
     * @return list<int>|null
     */
    public static function parseValues(string $input): ?array
    {
        $parts = preg_split('/\s*;\s*|\R|,\s+|\s{2,}/', trim($input)) ?: [];
        $cents = [];
        foreach ($parts as $part) {
            if (trim($part) === '') {
                continue;
            }
            $value = Money::parse($part);
            if ($value === null || $value <= 0) {
                return null;
            }
            $cents[] = $value;
        }
        $cents = array_values(array_unique($cents));
        sort($cents);

        return $cents === [] ? null : $cents;
    }

    /**
     * @return array<string, mixed>
     */
    public function toModel(): array
    {
        return [
            'title' => $this->input('title'),
            'values' => self::parseValues($this->string('values')->toString()),
            'description' => $this->input('description'),
            'course_id' => $this->filled('course_id') ? $this->integer('course_id') : null,
            'is_published' => $this->boolean('is_published'),
            'sort_order' => $this->integer('sort_order'),
        ];
    }

    /** @return list<string> */
    protected function translatedFields(): array
    {
        return ['title', 'description'];
    }
}
