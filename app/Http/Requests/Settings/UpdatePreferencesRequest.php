<?php

namespace App\Http\Requests\Settings;

use App\UnitPreference;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePreferencesRequest extends FormRequest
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
        return [
            'unit_preference' => ['required', Rule::enum(UnitPreference::class)],
            'timezone' => ['required', 'string', 'timezone'],
        ];
    }
}
