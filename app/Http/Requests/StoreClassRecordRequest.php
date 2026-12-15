<?php

namespace App\Http\Requests;

use App\Models\ClassRecord;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassRecordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->department_id !== null && ($this->user()?->can('create', ClassRecord::class) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('department_id', $this->user()->department_id)],
            'section_id' => ['required', 'integer', Rule::exists('sections', 'id')->where('department_id', $this->user()->department_id)],
            'teacher_id' => $this->user()->isDepartmentAdmin()
                ? ['required', 'integer', Rule::exists('users', 'id')->where('department_id', $this->user()->department_id)->where('role', User::ROLE_TEACHER)]
                : ['nullable'],
        ];
    }
}
