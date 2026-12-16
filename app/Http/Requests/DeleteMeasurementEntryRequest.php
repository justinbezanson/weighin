<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeleteMeasurementEntryRequest extends FormRequest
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
        $today = now($user->timezone ?? config('app.timezone'))->toDateString();

        return [
            'measurement_date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.$today,
            ],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'measurement_date.before_or_equal' => __('Measurement date cannot be in the future.'),
            'measurement_date.date_format' => __('Enter a valid measurement date.'),
            'version.min' => __('This measurement entry could not be found.'),
        ];
    }
}
