<?php

namespace App\Http\Requests;

use App\UnitPreference;
use Illuminate\Foundation\Http\FormRequest;

class StoreMeasurementEntryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $unitPreference = $user->unit_preference ?? UnitPreference::Metric;
        $today = now($user->timezone ?? config('app.timezone'))->toDateString();

        return [
            'measurement_date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.$today,
            ],
            'version' => ['required', 'integer', 'min:0'],
            'weight' => [
                'nullable',
                'numeric',
                'gt:0',
                'decimal:0,1',
                'max:'.$unitPreference->maximumWeightInput(),
            ],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $unitPreference = $this->user()->unit_preference ?? UnitPreference::Metric;

        return [
            'measurement_date.before_or_equal' => __('Measurement date cannot be in the future.'),
            'measurement_date.date_format' => __('Enter a valid measurement date.'),
            'weight.decimal' => __('Enter weight with at most one decimal place.'),
            'weight.gt' => __('Weight must be greater than zero.'),
            'weight.max' => __('Weight must be :maximum :unit or less.', [
                'maximum' => $unitPreference->maximumWeightInput(),
                'unit' => $unitPreference->weightSymbol(),
            ]),
            'weight.numeric' => __('Enter weight as a number.'),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'measurement_date' => 'measurement date',
        ];
    }
}
