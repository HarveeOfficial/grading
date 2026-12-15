<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportStudentsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-students') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:5120', 'extensions:csv,xlsx', 'mimes:csv,txt,xlsx'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('department_id', $this->user()->isDepartmentAdmin() ? $this->user()->department_id : $this->input('department_id'))],
        ];
    }
}
