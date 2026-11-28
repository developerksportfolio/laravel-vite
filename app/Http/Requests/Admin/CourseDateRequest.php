<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Rules\EuroAmount;
use App\Support\Money;
use App\Support\TranslatedRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class CourseDateRequest extends FormRequest
{
    use NormalizesTranslations;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'cancel_until' => ['nullable', 'date', 'before_or_equal:starts_on'],
            'time_from' => ['nullable', 'date_format:H:i'],
            'time_to' => ['nullable', 'date_format:H:i', 'after:time_from'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'trainer_id' => ['nullable', 'exists:trainers,id'],
            'price' => ['nullable', new EuroAmount],
            'capacity' => ['required', 'integer', 'min:0', 'max:999'],
            'extra_capacity' => ['nullable', 'integer', 'min:0', 'lte:capacity'],
            'waitlist_capacity' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_bookable_online' => ['boolean'],
            'auto_advance_waitlist' => ['boolean'],
            'units' => ['nullable', 'integer', 'min:0', 'max:999'],
            ...TranslatedRules::for('info', ['nullable', 'string', 'max:2000']),
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $fields = ['starts_on', 'ends_on', 'cancel_until', 'time_from', 'time_to', 'price', 'capacity', 'extra_capacity', 'waitlist_capacity', 'units'];

        return collect($fields)->mapWithKeys(fn (string $f) => [$f => (string) __('admin.dates.attributes.'.$f)])->all();
    }

    /**
     * Validierte Daten im Format des Models (Preis in Cent, Wochentag aus dem Beginn).
     *
     * @return array<string, mixed>
     */
    public function toModel(): array
    {
        $data = $this->safe()->except('price');
        $data['price_cents'] = Money::parse($this->input('price'));
        $data['weekday'] = Carbon::parse($this->input('starts_on'))->isoWeekday();
        $data['extra_capacity'] = (int) ($data['extra_capacity'] ?? 0);
        $data['waitlist_capacity'] = (int) ($data['waitlist_capacity'] ?? 0);

        return $data;
    }

    /** @return list<string> */
    protected function translatedFields(): array
    {
        return ['info'];
    }
}
