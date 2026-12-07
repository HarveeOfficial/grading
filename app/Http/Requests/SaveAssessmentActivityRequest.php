<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SaveAssessmentActivityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $classRecord = $this->route('classRecord');

        Gate::authorize('update', $classRecord);

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->routeIs('scores.activities.store')) {
            return [
                'name' => ['required', 'string', 'max:100'],
                'maximum' => ['required', 'numeric', 'decimal:0,6', 'gt:0', 'max:9999999999.999999'],
            ];
        }

        return [
            'name' => ['required', 'string', 'max:100'],
            'maximum' => ['required', 'numeric', 'decimal:0,6', 'gt:0', 'max:9999999999.999999'],
            'allow_negative' => ['required', 'boolean'],
            'include_in_raw' => ['required', 'boolean'],
            'include_in_maximum' => ['required', 'boolean'],
            'grading_component_id' => ['sometimes', 'required', 'integer'],
        ];
    }
}
